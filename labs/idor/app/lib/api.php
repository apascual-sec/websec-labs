<?php
/** Pawprint API v2: JSON for the clinic's own pages and for the mobile app. */
declare(strict_types=1);

function api_need(): array
{
    return me() ?? json_out(['error' => 'Sign in first.'], 401);
}

function api_me(): void
{
    $me = api_need();
    json_out(['client' => (int) $me['id'], 'username' => $me['username'], 'name' => $me['name'], 'card' => $me['card'],
              'billing_profile' => (int) $me['billing_profile_id']]);
}

/** Pet of the month, for the front page. Public. */
function api_spotlight(): void
{
    $winner = row('SELECT p.name, p.species, p.born, c.name AS owner, c.card, k.tier FROM spotlight s
                   JOIN pets p ON p.id = s.pet_id JOIN clients c ON c.id = p.client_id JOIN cards k ON k.card = c.card');
    if ($winner === null) {
        json_out(['error' => 'No winner this month.'], 404);
    }
    json_out([
        'month' => date('F'),
        'pet'   => ['name' => $winner['name'], 'species' => $winner['species'], 'born' => $winner['born']],
        'owner' => ['first_name' => explode(' ', $winner['owner'])[0], 'tier' => $winner['tier'], 'card' => $winner['card']],
        'why'   => 'Older than most of the staff, never once in a hurry, and the calmest patient the clinic has ever weighed.',
        'prize' => 'A hamper is waiting at the desk. The pickup code is on the owner\'s card.',
    ]);
}

/**
 * The gateway in front of the statement service. It reads the request line the way it arrives
 * and lets a request through only when the client number in it is the caller's own.
 */
function gateway_allows_statement(array $me): bool
{
    foreach (explode('&', (string) ($_SERVER['QUERY_STRING'] ?? '')) as $pair) {
        [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
        if (urldecode($name) === 'client') {
            return ctype_digit($value) && (int) $value === (int) $me['id'];
        }
    }
    return false;
}

function api_statement(): void
{
    $me = api_need();
    if (!gateway_allows_statement($me)) {
        json_out(['error' => 'The gateway refused this request: you can only ask for your own statement.'], 403);
    }
    // Behind the gateway, the statement service reads the parameter the usual way.
    $client = is_string($_GET['client'] ?? null) ? (int) $_GET['client'] : 0;
    $who    = row('SELECT c.id, c.name, s.memo FROM clients c JOIN statements s ON s.client_id = c.id WHERE c.id = ?', [$client])
        ?? json_out(['error' => 'No statement for that client.'], 404);
    $lines  = rows('SELECT id AS invoice, issued AS date, label, cents FROM invoices WHERE client_id = ? ORDER BY id', [$client]);
    json_out(['client' => (int) $who['id'], 'name' => $who['name'], 'lines' => $lines,
              'total_cents' => array_sum(array_column($lines, 'cents')), 'memo' => $who['memo']]);
}

function api_visits(): void
{
    $me = api_need();
    json_out(['visits' => rows('SELECT v.id, v.day, v.reason, p.name AS pet FROM visits v JOIN pets p ON p.id = v.pet_id WHERE v.client_id = ? ORDER BY v.id DESC', [$me['id']])]);
}

function api_visit(string $ref): void
{
    $me = api_need();
    // Whose visit is it? A reference that matches no visit has no owner, and nothing to protect.
    $owner = row('SELECT client_id FROM visits WHERE id = ?', [$ref]);
    if ($owner !== null && (int) $owner['client_id'] !== (int) $me['id']) {
        json_out(['error' => 'That visit belongs to another client.'], 403);
    }
    $visit = row('SELECT v.id, v.day, v.vet, v.reason, v.notes, p.name AS pet FROM visits v JOIN pets p ON p.id = v.pet_id WHERE v.id = ?', [(int) $ref])
        ?? json_out(['error' => 'No such visit.'], 404);
    json_out($visit);
}

/** Cards are addressed by a random identifier that only the holder's own pages know. */
function api_card(string $id): void
{
    api_need();
    $card = row('SELECT k.card, c.name AS holder, k.tier, k.points, k.pickup_code FROM cards k JOIN clients c ON c.card = k.card WHERE k.card = ?', [strtolower($id)])
        ?? json_out(['error' => 'No such card.'], 404);
    $card['points'] = (int) $card['points'];
    json_out($card);
}
