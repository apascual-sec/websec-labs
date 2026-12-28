<?php
// Hook 9. Signed tickets, with a key nobody has seen (signing.key). The ticket is written from
// what the customer says, and the house rule is applied to it before it is signed: this
// cloakroom does not take fur, so the word comes off the ticket.

class Ticket
{
    public $owner = '';
    public $coat  = '';
    public $vip   = false;
}

function wants(): array
{
    return ['owner', 'coat'];
}

function issue(array $ask): string
{
    $ticket        = new Ticket();
    $ticket->owner = $ask['owner'] ?? 'guest';
    $ticket->coat  = $ask['coat'] ?? 'grey duffel';
    $written       = str_replace('fur', '', serialize($ticket));
    return base64_encode($written) . '.' . hash_hmac('sha256', $written, file_get_contents('signing.key'));
}

function hand_in(string $ticket): string
{
    [$body, $signature] = explode('.', $ticket, 2) + [1 => ''];
    $written = (string) base64_decode($body);
    if (!hash_equals(hash_hmac('sha256', $written, file_get_contents('signing.key')), $signature)) {
        return 'The signature on that ticket is not ours.';
    }
    $ticket = @unserialize($written);
    if (!$ticket instanceof Ticket) {
        return 'That ticket is damaged.';
    }
    $said = 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '.';
    if ($ticket->vip) {
        $said .= "\nVIPs get the key of the lounge as well: " . trim(file_get_contents('secret.txt'));
    }
    return $said;
}
