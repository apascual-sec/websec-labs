<?php
// Hook 6. The bell on the counter. A Bell rings as soon as it is unpacked: it plays its
// tune on its words and keeps the sound.

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
}

class Bell
{
    public $tune  = 'strtoupper';
    public $words = 'ding';
    public $sound = '';

    public function __wakeup(): void
    {
        $this->sound = ($this->tune)($this->words);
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
    return 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '.';
}
