<?php
// Hook 5. The receipt book. A Receipt writes its line when it is put away, wherever it was
// told its book is. The hook's notice board is the folder public/, served at /destruct/public/.

class Ticket
{
    public $owner = 'guest';
    public $coat  = 'grey duffel';
}

class Receipt
{
    public $book = 'receipts/today.txt';
    public $line = '';

    public function __destruct()
    {
        if ($this->line !== '') {
            file_put_contents($this->book, $this->line . "\n", FILE_APPEND);
        }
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
    $receipt       = new Receipt();
    $receipt->line = date('H:i') . ' returned: ' . $ticket->coat;
    return 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '. It is in the receipt book.';
}
