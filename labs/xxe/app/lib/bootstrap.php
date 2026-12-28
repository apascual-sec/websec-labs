<?php
/**
 * Paperjam: the web front end. It shows the tools and forwards what you send to the back-end
 * service that does the work. It never parses a document itself.
 */
declare(strict_types=1);

function cfg(string $key): string
{
    static $config = null;
    $config ??= require '/etc/websec/lab.php';
    return (string) ($config[$key] ?? '');
}

function h(null|string|int $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * The tools: id => [service port, title, what it does, kind of input, content type, sample].
 * Kinds: xml (a text box), form (one text field), file (a file picker), json (a text box).
 */
const TOOLS = [
    'invoice'  => [9162, 'Invoice check', 'Paste an invoice and Paperjam checks its signature against the key in /etc/paperjam/invoice/signing.key before you send it to print.', 'xml', 'application/xml',
                   "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<invoice>\n  <number>2026-0412</number>\n  <customer>Fennel &amp; Rye</customer>\n  <total>184.50</total>\n</invoice>"],
    'status'   => [9163, 'Printer status', 'Ask a printer how it is doing. The same message the print drivers send.', 'xml', 'application/xml',
                   "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<status>\n  <printer>front desk</printer>\n</status>"],
    'template' => [9164, 'Template preview', 'Check a mail-merge template before a run. Templates are mailed with the settings in /srv/paperjam/template/mail.php.', 'xml', 'application/xml',
                   "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<template>\n  <title>Your order is ready</title>\n  <body>Dear customer, your prints can be collected from Monday.</body>\n</template>"],
    'stamp'    => [9165, 'Stamp a document', 'Adds today\'s date and a note of yours to a document. The seal comes from /etc/paperjam/stamp/seal.txt.', 'form', 'application/x-www-form-urlencoded', 'Checked by the front desk'],
    'logo'     => [9166, 'Upload a logo', 'Logos go on letterheads and are watermarked with /etc/paperjam/logo/watermark.key. SVG only, so they stay sharp at any size.', 'file', 'image/svg+xml', '.svg'],
    'quote'    => [9167, 'Get a quote', 'A small JSON API for shops that want prices on their own site. The price list key is in /etc/paperjam/quote/pricing.key.', 'json', 'application/json',
                   "{\n  \"client\": \"Kestrel Books\",\n  \"pages\": 120,\n  \"paper\": \"A5\"\n}"],
    'contacts' => [9168, 'Import contacts', 'Upload the spreadsheet with your customers. New rows are synchronised with the CRM using /etc/paperjam/contacts/crm.token.', 'file',
                   'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', '.xlsx'],
    'bulk'     => [9169, 'Bulk import', 'For big jobs. Send the whole batch as XML; it is queued and processed overnight with /etc/paperjam/bulk/queue.secret.', 'xml', 'application/xml',
                   "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<batch>\n  <job copies=\"200\">menu-winter.pdf</job>\n  <job copies=\"50\">poster-a2.pdf</job>\n</batch>"],
    'archive'  => [9170, 'Archive', 'Invoices are kept for ten years. Each one is validated against /usr/share/paperjam/dtd/invoice.dtd and sealed with /etc/paperjam/archive/vault.key. The archive has no network access.', 'xml', 'application/xml',
                   "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<!DOCTYPE invoice SYSTEM \"file:///usr/share/paperjam/dtd/invoice.dtd\">\n<invoice>\n  <number>2026-0412</number>\n  <customer>Fennel &amp; Rye</customer>\n  <total>184.50 &eur;</total>\n</invoice>"],
];

function view(string $__view, array $__data = []): string
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $__view . '.php';
    return (string) ob_get_clean();
}

function render(string $name, array $data = [], string $title = 'Paperjam'): never
{
    echo view('layout', ['body' => view($name, $data), 'title' => $title]);
    exit;
}

/** Hands the request to a back-end service as it came, and the answer back as it comes. */
function forward(int $port): never
{
    $curl = curl_init('http://127.0.0.1:' . $port . '/');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => (string) file_get_contents('php://input'),
        CURLOPT_HTTPHEADER => ['Content-Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'application/octet-stream'), 'Expect:'],
    ]);
    $answer = curl_exec($curl);
    if ($answer === false) {
        http_response_code(502);
        header('Content-Type: text/plain; charset=utf-8');
        exit("The service is not answering. Try again in a moment.\n");
    }
    http_response_code((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
    header('Content-Type: ' . (curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?: 'text/plain; charset=utf-8'));
    echo $answer;
    exit;
}
