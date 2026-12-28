<?php
/**
 * Confetti: the studio's website. It shows the tools and passes what the customer typed to the
 * rendering service of each tool. It never renders a template itself: that happens in the
 * services (services/render.py), each one a separate process with its own user and its own key.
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

// slug => [title, port, what it is, label of the field, sample text, where its key is, accent colour]
const TOOLS = [
    'greeting'   => ['Invitation', 8202, 'Type the guest\'s name and see the card they will get.', 'Guest\'s name', 'Odette',
                     'Every invitation template is handed the shop\'s settings, the key of the print service among them.', 'pink'],
    'thanks'     => ['Thank-you note', 8203, 'A note for after the party, with a line of your own in the middle.', 'Your line', 'The cake was a triumph.',
                     'The note printer keeps its key in /srv/confetti/thanks/secret.txt.', 'yellow'],
    'rsvp'       => ['RSVP card', 8204, 'The studio\'s oldest tool. Dollar signs do odd things in it and nobody remembers why.', 'Extra line', 'Tell us about allergies.',
                     'Its key is in /srv/confetti/rsvp/secret.txt.', 'blue'],
    'countdown'  => ['Countdown banner', 8205, 'A live banner for the party page, drawn by the widget server.', 'Banner text', 'Bring a jumper, the boathouse is draughty.',
                     'Its key is in /srv/confetti/countdown/secret.txt.', 'green'],
    'seating'    => ['Seating card', 8206, 'Folded cards for the tables, straight from the print pipeline.', 'Line under the table number', 'Vegetarian',
                     'Its key is in /srv/confetti/seating/secret.txt.', 'purple'],
    'partypage'  => ['Party page', 8207, 'A small web page for your party, made by the site builder.', 'Welcome text', 'Parking behind the boathouse.',
                     'Its key is in /srv/confetti/partypage/secret.txt.', 'pink'],
    'labels'     => ['Gift labels', 8208, 'Sticky labels for the party bags. The label printer has its own way of doing things.', 'Message', 'Thank you for coming!',
                     'Its key is in /srv/confetti/labels/secret.txt.', 'yellow'],
    'signature'  => ['Signature', 8209, 'Sign your cards. After an incident with the thank-you notes, signatures are checked for suspicious characters.', 'Signature', 'Milo and family',
                     'Its key is in /srv/confetti/signature/secret.txt.', 'blue'],
    'reminder'   => ['Reminder email', 8210, 'Written now, sent the evening before. You never see the email itself here.', 'Reminder text', 'Doors open at three.',
                     'Its key is in /srv/confetti/reminder/secret.txt. The exploit server on localhost:8201 logs every request it receives.', 'green'],
    'newsletter' => ['Newsletter', 8211, 'Design the shop newsletter. Templates run in a sandbox, with the variables shop, guest, party and fmt. fmt.partial(\'footer.txt\') includes a snippet from the partials folder.', 'Template', 'Spring cards are in: {{ fmt.money(4.5) }} each.',
                     'Its key is in /srv/confetti/newsletter/secret.txt, one folder above the partials.', 'purple'],
];

/** Asks a tool's rendering service to render the text. Returns ['ok' => bool, 'output' | 'error' => string]. */
function render_with(string $slug, string $text): array
{
    $context = stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => json_encode(['text' => $text]),
        'timeout' => 12,
        'ignore_errors' => true,
    ]]);
    $answer = @file_get_contents('http://127.0.0.1:' . TOOLS[$slug][1] . '/render', false, $context);
    $data   = json_decode((string) $answer, true);
    return is_array($data) ? $data : ['ok' => false, 'error' => 'The rendering service for this tool is not answering. Give it a few seconds, or restart the lab.'];
}

function page(string $title, callable $body, int $status = 200): never
{
    http_response_code($status);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Confetti</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="logo" href="/">Confetti<span aria-hidden="true"></span></a>
  <nav><a href="/">Studio</a><a href="/about">How it is made</a></nav>
</header>
<main>
<?php $body(); ?>
</main>
<footer class="foot">
  <span>Confetti · invitations and paper goods · 5 Chandlers Yard, Port Marlow</span>
  <span>Printed with love, rendered with templates</span>
</footer>
</body>
</html>
<?php
    exit;
}

function not_found(): never
{
    page('Not found', function () { ?>
<section class="sheet narrow"><p class="tag">404</p><h1>No such page</h1><p><a class="button" href="/">Back to the studio</a></p></section>
<?php }, 404);
}
