<?php
/**
 * Paperjam's back-end services. One small process per service, each on its own loopback port and
 * under its own system user, so a service can only read its own files. PAPERJAM_SERVICE says
 * which one this process is. The web front end forwards requests here; it never parses XML itself.
 */
declare(strict_types=1);

$service = (string) getenv('PAPERJAM_SERVICE');
$body    = (string) file_get_contents('php://input');
$type    = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

function reply(string $text, int $status = 200, string $type = 'text/plain; charset=utf-8'): never
{
    http_response_code($status);
    header('Content-Type: ' . $type);
    echo $text;
    exit;
}

/** @return array{0: ?DOMDocument, 1: string, 2: string[]} the document (or null), the parser's first complaint, and all of them */
function parse_xml(string $xml, int $flags): array
{
    libxml_use_internal_errors(true);
    libxml_clear_errors();
    $document = new DOMDocument();
    $loaded   = $xml !== '' && $document->loadXML($xml, $flags);
    $said     = array_map(fn(LibXMLError $error): string => trim($error->message), libxml_get_errors());
    return [$loaded ? $document : null, $said[0] ?? 'empty document', $said];
}

function text_of(DOMDocument $document, string $tag): string
{
    $node = $document->getElementsByTagName($tag)->item(0);
    return $node === null ? '' : trim($node->textContent);
}

/** Enough of the ZIP format to pull one member out of an Office file: stored or deflated, no encryption. */
function zip_member(string $zip, string $wanted): ?string
{
    $end = strrpos($zip, "PK\x05\x06");
    if ($end === false) {
        return null;
    }
    $directory = unpack('vdisk/vstart/vhere/vtotal/Vsize/Voffset', substr($zip, $end + 4, 16));
    $at        = $directory['offset'];
    for ($i = 0; $i < $directory['total'] && substr($zip, $at, 4) === "PK\x01\x02"; $i++) {
        $entry = unpack('vmethod', substr($zip, $at + 10, 2)) + unpack('Vpacked/Vsize/vname/vextra/vcomment', substr($zip, $at + 20, 14))
               + unpack('Vlocal', substr($zip, $at + 42, 4));
        $name  = substr($zip, $at + 46, $entry['name']);
        if ($name === $wanted && $entry['size'] <= 2 * 1024 * 1024) {
            $local = unpack('vname/vextra', substr($zip, $entry['local'] + 26, 4));
            $data  = substr($zip, $entry['local'] + 30 + $local['name'] + $local['extra'], $entry['packed']);
            return $entry['method'] === 8 ? (@gzinflate($data) ?: null) : ($entry['method'] === 0 ? $data : null);
        }
        $at += 46 + $entry['name'] + $entry['extra'] + $entry['comment'];
    }
    return null;
}

switch ($service) {
    // 1 · Invoice check: the customer's name comes back in the answer
    case 'invoice':
        [$invoice, $problem] = parse_xml($body, LIBXML_NOENT);
        if ($invoice === null || $invoice->documentElement->nodeName !== 'invoice') {
            reply("Not an invoice: $problem\n", 422);
        }
        reply(sprintf("Invoice %s for %s: total %s. Signature ok.\n", text_of($invoice, 'number') ?: '(no number)',
                      text_of($invoice, 'customer') ?: '(no customer)', text_of($invoice, 'total') ?: '0.00'));

    // 2 · Printer status: the printer's name comes back in the answer
    case 'status':
        [$ask, $problem] = parse_xml($body, LIBXML_NOENT);
        if ($ask === null) {
            reply("Bad request: $problem\n", 422);
        }
        $printer = text_of($ask, 'printer') ?: 'front desk';
        reply("Printer \"$printer\": ready. 3 jobs in the queue, toner at 62%.\n");

    // 3 · Template preview: the title comes back
    case 'template':
        [$template, $problem] = parse_xml($body, LIBXML_NOENT);
        if ($template === null) {
            reply("Template rejected: $problem\n", 422);
        }
        reply(sprintf("Preview ready: \"%s\", %d characters of body text.\n", text_of($template, 'title') ?: 'untitled',
                      mb_strlen(text_of($template, 'body'))));

    // 4 · Stamp: only a note is yours, the document around it is ours
    case 'stamp':
        parse_str($body, $form);
        $note = is_string($form['note'] ?? null) ? $form['note'] : '';
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>'
              . '<document xmlns:xi="http://www.w3.org/2001/XInclude"><stamp by="Paperjam" on="' . date('Y-m-d') . '"/>'
              . '<note>' . $note . '</note></document>';
        [$document, $problem] = parse_xml($xml, 0);
        if ($document === null) {
            reply("That note breaks the document: $problem\n", 422);
        }
        $document->xinclude();
        reply("Stamped on " . date('j F Y') . ". The note reads: " . text_of($document, 'note') . "\n");

    // 5 · Logo: an SVG is XML with a picture in it
    case 'logo':
        [$logo, $problem] = parse_xml($body, LIBXML_NOENT);
        if ($logo === null || $logo->documentElement->localName !== 'svg') {
            reply("That is not an SVG: $problem\n", 422);
        }
        $root = $logo->documentElement;
        reply(sprintf("Logo \"%s\" accepted (%s by %s).\n", text_of($logo, 'title') ?: 'untitled',
                      $root->getAttribute('width') ?: '?', $root->getAttribute('height') ?: '?'));

    // 6 · Quote: a JSON API... that still understands the format it had before
    case 'quote':
        if (str_contains($type, 'xml')) {
            [$ask, $problem] = parse_xml($body, LIBXML_NOENT);
            if ($ask === null) {
                reply(json_encode(['error' => "bad XML: $problem"]) . "\n", 422, 'application/json');
            }
            $quote = ['client' => text_of($ask, 'client'), 'pages' => (int) text_of($ask, 'pages'), 'paper' => text_of($ask, 'paper')];
        } else {
            $quote = json_decode($body, true);
            if (!is_array($quote)) {
                reply(json_encode(['error' => 'send JSON: {"client": "...", "pages": 10, "paper": "A4"}']) . "\n", 422, 'application/json');
            }
        }
        $pages = max(1, min(5000, (int) ($quote['pages'] ?? 1)));
        reply(json_encode(['client' => (string) ($quote['client'] ?? ''), 'pages' => $pages, 'paper' => (string) ($quote['paper'] ?? 'A4'),
                           'price_eur' => round(4 + $pages * 0.08, 2)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", 200, 'application/json');

    // 7 · Contacts: a spreadsheet is a ZIP full of XML
    case 'contacts':
        $strings = zip_member($body, 'xl/sharedStrings.xml');
        if ($strings === null) {
            reply("That is not an .xlsx workbook.\n", 422);
        }
        [$sheet, $problem] = parse_xml($strings, LIBXML_NOENT);
        if ($sheet === null) {
            reply("The workbook is damaged: $problem\n", 422);
        }
        $cells = [];
        foreach ($sheet->getElementsByTagName('t') as $cell) {
            $cells[] = trim($cell->textContent);
        }
        reply(sprintf("Imported %d cells. First ones: %s\n", count($cells), implode(' | ', array_slice($cells, 0, 8))));

    // 8 · Bulk import: queued, and that is all you will ever hear
    case 'bulk':
        parse_xml($body, LIBXML_NOENT | LIBXML_DTDLOAD);
        reply("Queued. You will get an email when the job is done.\n", 202);

    // 9 · Archive: validated against our own DTD, no network, and only the parser's complaint comes back
    case 'archive':
        [$document, , $complaints] = parse_xml($body, LIBXML_NOENT | LIBXML_DTDLOAD);
        if ($document === null || $complaints) {
            // An archive keeps documents for ten years, so anything the parser grumbles about is refused.
            reply("Rejected by the archive: " . implode(' / ', array_slice($complaints ?: ['empty document'], 0, 3)) . "\n", 422);
        }
        reply("Archived.\n");

    // The print spooler's admin page: office network only, and only the status service talks to it
    case 'spool':
        if (($_SERVER['HTTP_USER_AGENT'] ?? '') !== 'Paperjam-status') {
            reply("403 the spooler only talks to the status service\n", 403);
        }
        reply("Print spooler admin\nqueues: front-desk (3), plotter (0)\nadmin PIN: " . trim((string) file_get_contents('/etc/paperjam/spool/admin.pin')) . "\n");

    default:
        reply("unknown service\n", 500);
}
