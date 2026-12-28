<?php
// Hook 7. Hangers and brushes. A Hanger says what hangs on it when it is put away. A Coat
// describes itself. A Brush describes itself too: by doing its stroke on its cloth.

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
}

class Hanger
{
    public $holds = null;

    public function __destruct()
    {
        if (is_object($this->holds)) {
            echo $this->holds->describe(), "\n";
        }
    }
}

class Coat
{
    public $colour = 'grey';

    public function describe(): string
    {
        return 'A ' . $this->colour . ' coat goes back on the rail.';
    }
}

class Brush
{
    public $stroke = 'trim';
    public $cloth  = '';

    public function describe(): string
    {
        return (string) ($this->stroke)($this->cloth);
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
