<?php
// Hook 1. The ticket says who you are, what you left and whether you are a VIP.

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
    public $vip   = false;
}

function issue(array $ask): string
{
    return base64_encode(serialize(new Ticket()));
}

function hand_in(string $ticket): string
{
    $ticket = @unserialize((string) base64_decode($ticket));
    if (!$ticket instanceof Ticket) {
        return 'That is not one of our tickets.';
    }
    $said = 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '.';
    if ($ticket->vip) {
        $said .= "\nVIPs get the key of the lounge as well: " . trim(file_get_contents('secret.txt'));
    }
    return $said;
}
