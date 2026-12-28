<?php
// Hook 4. Every coat gets a printed label. A Label knows how to turn itself into text: it
// reads its template.

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
}

class Label
{
    public $template = 'labels/standard.txt';

    public function __toString(): string
    {
        return trim((string) @file_get_contents($this->template));
    }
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
    return 'Ticket of ' . $ticket->owner . ', for a ' . $ticket->coat . ".\nLabel on the coat: " . new Label();
}
