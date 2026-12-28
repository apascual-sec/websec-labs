<?php
// Hook 3. A ticket has two halves. When it is handed in, the attendant writes a fresh number
// on her half, the counterfoil. The customer's half, the stub, has to carry the same number.

class Ticket
{
    public $owner       = 'guest';
    public $stub        = null;
    public $counterfoil = null;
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
    $ticket->counterfoil = bin2hex(random_bytes(8));
    if ($ticket->stub === $ticket->counterfoil) {
        return 'The two halves match. Here is what was left: ' . trim(file_get_contents('secret.txt'));
    }
    return 'Your half does not carry the number I have just written on mine.';
}
