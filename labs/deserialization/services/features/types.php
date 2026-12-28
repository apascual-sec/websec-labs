<?php
// Hook 2. A deposit box. The PIN is six digits, it is different in every cloakroom, and it is
// never written on a ticket we give out. The customer writes it in.

class Ticket
{
    public $owner = 'guest';
    public $box   = 7;
    public $pin   = '';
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
    $pin = trim(file_get_contents('pin.txt'));
    if ($ticket->pin == $pin) {
        return 'Box ' . $ticket->box . ' opens. Inside: ' . trim(file_get_contents('secret.txt'));
    }
    return 'Wrong PIN for box ' . $ticket->box . '.';
}
