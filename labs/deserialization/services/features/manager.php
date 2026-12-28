<?php
// Hook 10. Signed tickets, a key nobody has seen, and the house rule about fur, as in hook 9.
// And a night porter: a Porter does his one job when he is put away.

class Ticket
{
    public $owner = '';
    public $coat  = '';
}

class Porter
{
    public $does = 'trim';
    public $with = '';

    public function __destruct()
    {
        echo ($this->does)($this->with);
    }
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
    return 'Here is the ' . $ticket->coat . ' of ' . $ticket->owner . '.';
}
