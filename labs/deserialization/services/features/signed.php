<?php
// Hook 8. Signed tickets: base64(ticket) . '.' . HMAC-SHA256(ticket, key). The key is in
// config.php, set up as the installation notes say: /signed/public/INSTALL.txt

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
}

class Stamp
{
    public $ink  = 'strrev';
    public $text = '';
    public $mark = '';

    public function __wakeup(): void
    {
        $this->mark = ($this->ink)($this->text);
    }
}

function ticket_key(): string
{
    return (require 'config.php')['ticket_key'];
}

function issue(array $ask): string
{
    $written = serialize(new Ticket());
    return base64_encode($written) . '.' . hash_hmac('sha256', $written, ticket_key());
}

function hand_in(string $ticket): string
{
    [$body, $signature] = explode('.', $ticket, 2) + [1 => ''];
    $written = (string) base64_decode($body);
    if (!hash_equals(hash_hmac('sha256', $written, ticket_key()), $signature)) {
        return 'The signature on that ticket is not ours.';
    }
    $ticket = @unserialize($written);
    if (!$ticket instanceof Ticket) {
        return 'That is not one of our tickets.';
    }
    return 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '.';
}
