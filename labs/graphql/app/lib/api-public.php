<?php
/**
 * The site's own API, at /graphql. Everything the pages show comes from here, and so do a
 * few things no page asks for. Introspection is on.
 */
declare(strict_types=1);

const PUBLIC_API = <<<'GRAPHQL'
"Anything with an id can be fetched with node(id:)."
interface Node { id: ID! }

type Query {
  "The show that is on air now."
  onAir: Show
  shows: [Show!]!
  show(id: ID!): Show
  "An episode, by its catalogue number."
  episode(number: Int!): Episode
  presenters: [Presenter!]!
  "The dedications wall: the latest thirty."
  dedications: [Dedication!]!
  "The listener who is signed in."
  me: Listener
  "A listener's card. Listeners can only look up their own."
  listener(id: ID!): Listener
  node(id: ID!): Node
  "Messages from the station to the listener who is signed in."
  inbox: [Message!]!
  "Tomorrow's running order. Producers only."
  runningOrder: String
  "Notices for presenters and guests."
  greenRoom: GreenRoom
}

type Show implements Node {
  id: ID!
  title: String!
  slot: String!
  blurb: String
  presenter: Presenter
  "Episodes that have gone out."
  episodes: [Episode!]!
}

type Episode implements Node {
  id: ID!
  number: Int!
  title: String!
  aired: String
  published: Boolean!
  notes: String
  show: Show
}

type Presenter implements Node {
  id: ID!
  name: String!
  bio: String
  show: Show
  mobile: String
  "What is written on the presenter's key fob for the building."
  keyFob: String
}

type Listener implements Node {
  id: ID!
  username: String!
  email: String
  role: Role!
  memberSince: String
  "What the club wrote on the back of the membership card."
  cardNote: String
  dedications: [Dedication!]!
}

type Dedication implements Node {
  id: ID!
  message: String!
  sentAt: String
  from: Listener
  show: Show
}

type Message {
  subject: String!
  body: String!
  sentAt: String
}

type GreenRoom {
  notice: String!
  updated: String
}

enum Role { LISTENER PATRON PRODUCER }

type Mutation {
  register(input: RegisterInput!): AuthPayload!
  login(username: String!, password: String!): AuthPayload!
  logout: Boolean!
  sendDedication(showId: ID!, message: String!): Dedication!
  "Change a listener's email address or password."
  updateListener(id: ID!, input: ListenerInput!): Listener!
  "Change the password of the listener who is signed in."
  changePassword(newPassword: String!): Boolean!
}

input RegisterInput {
  username: String!
  password: String!
  email: String
  role: Role
}

input ListenerInput {
  email: String
  password: String
}

type AuthPayload {
  token: String!
  listener: Listener!
}
GRAPHQL;

/** The listener who is signed in, or a refusal. */
function listener_needed(): array
{
    return session_subject('listener') ?? refuse('Sign in to the listeners\' club first.');
}

function public_resolvers(): array
{
    $typed = fn (string $type, ?array $found): ?array => $found ? $found + ['__typename' => $type] : null;

    return [
        'Query' => [
            'onAir' => function () {
                $shows = rows('SELECT * FROM shows ORDER BY id');
                return $shows[intdiv((int) date('G'), 4) % count($shows)];
            },
            'shows'      => fn () => rows('SELECT * FROM shows ORDER BY id'),
            'show'       => function ($root, array $args) {
                $id = from_gid($args['id']);
                return $id && $id[0] === 'Show' ? row('SELECT * FROM shows WHERE id = ?', [$id[1]]) : null;
            },
            // an episode by its number: whether it has gone out is not asked
            'episode'    => fn ($root, array $args) => row('SELECT * FROM episodes WHERE number = ?', [$args['number']]),
            'presenters' => fn () => rows('SELECT * FROM presenters ORDER BY id'),
            'dedications' => fn () => rows('SELECT * FROM dedications ORDER BY id DESC LIMIT 30'),
            'me'         => fn () => session_subject('listener'),
            // the guarded door to a listener's card
            'listener'   => function ($root, array $args) {
                $me = listener_needed();
                $id = from_gid($args['id']);
                if (!$id || $id[0] !== 'Listener' || $id[1] !== (int) $me['id']) {
                    refuse('Not authorized: listeners can only look up their own card.');
                }
                return $me;
            },
            // the other door: any object, by its global id
            'node'       => function ($root, array $args) use ($typed) {
                $id = from_gid($args['id']);
                return match ($id[0] ?? '') {
                    'Show'       => $typed('Show', row('SELECT * FROM shows WHERE id = ?', [$id[1]])),
                    'Episode'    => $typed('Episode', row('SELECT * FROM episodes WHERE id = ? AND published = 1', [$id[1]])),
                    'Presenter'  => $typed('Presenter', row('SELECT * FROM presenters WHERE id = ?', [$id[1]])),
                    'Listener'   => $typed('Listener', row('SELECT * FROM listeners WHERE id = ?', [$id[1]])),
                    'Dedication' => $typed('Dedication', row('SELECT * FROM dedications WHERE id = ?', [$id[1]])),
                    default      => null,
                };
            },
            'inbox'      => function () {
                $me = listener_needed();
                return rows('SELECT subject, body, sentAt FROM messages WHERE listener = ? ORDER BY id DESC', [$me['id']]);
            },
            'runningOrder' => function () {
                $me = listener_needed();
                if ($me['role'] !== 'PRODUCER') {
                    refuse('Producers only.');
                }
                return "06:00 Shipping lanes · 07:00 Breakfast on the Slipway · 10:00 The Mending Hour · 13:00 Tide Tables · news at five past every hour.\n"
                     . 'Password for the newsroom printer, which changes with the rota: ' . app('flags', 'register');
            },
            'greenRoom'  => fn () => [
                'notice'  => 'Guests wait here until the red light goes off. Tea is in the cupboard on the left. This week\'s code for the green room door: ' . app('flags', 'schema'),
                'updated' => date('Y-m-d'),
            ],
        ],

        'Show' => [
            'id'        => fn (array $show) => gid('Show', $show['id']),
            'presenter' => fn (array $show) => row('SELECT * FROM presenters WHERE id = ?', [$show['presenter']]),
            'episodes'  => fn (array $show) => rows('SELECT * FROM episodes WHERE show = ? AND published = 1 ORDER BY number DESC', [$show['id']]),
        ],
        'Episode' => [
            'id'        => fn (array $episode) => gid('Episode', $episode['id']),
            'published' => fn (array $episode) => (bool) $episode['published'],
            'show'      => fn (array $episode) => row('SELECT * FROM shows WHERE id = ?', [$episode['show']]),
        ],
        'Presenter' => [
            'id'   => fn (array $presenter) => gid('Presenter', $presenter['id']),
            'show' => fn (array $presenter) => row('SELECT * FROM shows WHERE presenter = ? ORDER BY id LIMIT 1', [$presenter['id']]),
        ],
        'Listener' => [
            'id'          => fn (array $listener) => gid('Listener', $listener['id']),
            'dedications' => fn (array $listener) => rows('SELECT * FROM dedications WHERE listener = ? ORDER BY id DESC LIMIT 30', [$listener['id']]),
        ],
        'Dedication' => [
            'id'   => fn (array $dedication) => gid('Dedication', $dedication['id']),
            'from' => fn (array $dedication) => row('SELECT * FROM listeners WHERE id = ?', [$dedication['listener']]),
            'show' => fn (array $dedication) => row('SELECT * FROM shows WHERE id = ?', [$dedication['show']]),
        ],

        'Mutation' => [
            'register' => function ($root, array $args) {
                $input    = $args['input'];
                $username = strtolower(trim($input['username']));
                if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) {
                    refuse('A username is 3 to 20 small letters, digits or underscores.');
                }
                if (strlen($input['password']) < 8) {
                    refuse('A password needs at least 8 characters.');
                }
                if (row('SELECT id FROM listeners WHERE username = ?', [$username])) {
                    refuse('That username is taken.');
                }
                // whatever the input object carries is what gets stored
                q('INSERT INTO listeners (username, password, email, role, memberSince, cardNote) VALUES (?, ?, ?, ?, ?, ?)', [
                    $username, password_hash($input['password'], PASSWORD_BCRYPT, ['cost' => 6]),
                    mb_substr((string) ($input['email'] ?? $username . '@listeners.test'), 0, 120), $input['role'] ?? 'LISTENER',
                    date('Y-m-d'), 'Welcome to the club.',
                ]);
                $id = (int) db()->lastInsertId();
                q('INSERT INTO messages (listener, subject, body, sentAt) VALUES (?, ?, ?, ?)', [$id, 'Welcome aboard', 'Thank you for joining. Dedications are read out on the hour.', date('Y-m-d H:i')]);
                return ['token' => session_open('listener', $id), 'listener' => row('SELECT * FROM listeners WHERE id = ?', [$id])];
            },
            'login' => function ($root, array $args) {
                $listener = row('SELECT * FROM listeners WHERE username = ?', [strtolower(trim($args['username']))]);
                if (!$listener || !password_verify($args['password'], $listener['password'])) {
                    refuse('Wrong username or password.');
                }
                return ['token' => session_open('listener', (int) $listener['id']), 'listener' => $listener];
            },
            'logout' => function () {
                session_close('listener');
                return true;
            },
            'sendDedication' => function ($root, array $args) {
                $me      = listener_needed();
                $show    = from_gid($args['showId']);
                $message = trim($args['message']);
                if (!$show || $show[0] !== 'Show' || !row('SELECT id FROM shows WHERE id = ?', [$show[1]])) {
                    refuse('There is no such show.');
                }
                if ($message === '' || mb_strlen($message) > 240) {
                    refuse('A dedication is between 1 and 240 characters.');
                }
                q('INSERT INTO dedications (listener, show, message, sentAt) VALUES (?, ?, ?, ?)', [$me['id'], $show[1], $message, date('Y-m-d H:i')]);
                return row('SELECT * FROM dedications WHERE id = ?', [db()->lastInsertId()]);
            },
            // signed in is enough: whose card it is, is not asked. Producers were fixed after a complaint.
            'updateListener' => function ($root, array $args) {
                $me     = listener_needed();
                $id     = from_gid($args['id']);
                $target = $id && $id[0] === 'Listener' ? row('SELECT * FROM listeners WHERE id = ?', [$id[1]]) : null;
                if (!$target) {
                    refuse('There is no such listener.');
                }
                if ($target['role'] === 'PRODUCER' && (int) $target['id'] !== (int) $me['id']) {
                    refuse('Producers\' accounts can only be changed from their own session.');
                }
                $input = $args['input'];
                if (isset($input['email'])) {
                    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                        refuse('That is not an email address.');
                    }
                    q('UPDATE listeners SET email = ? WHERE id = ?', [$input['email'], $target['id']]);
                }
                if (isset($input['password'])) {
                    if (strlen($input['password']) < 8) {
                        refuse('A password needs at least 8 characters.');
                    }
                    q('UPDATE listeners SET password = ? WHERE id = ?', [password_hash($input['password'], PASSWORD_BCRYPT, ['cost' => 6]), $target['id']]);
                }
                return row('SELECT * FROM listeners WHERE id = ?', [$target['id']]);
            },
            // the old password is not asked for
            'changePassword' => function ($root, array $args) {
                $me = listener_needed();
                if (strlen($args['newPassword']) < 8) {
                    refuse('A password needs at least 8 characters.');
                }
                q('UPDATE listeners SET password = ? WHERE id = ?', [password_hash($args['newPassword'], PASSWORD_BCRYPT, ['cost' => 6]), $me['id']]);
                return true;
            },
        ],
    ];
}

/** /graphql. Queries may also come in the address, and nobody checked what "queries" covers. */
function serve_public(): never
{
    [$operations, $list] = gql_operations(true);
    gql_serve(gql_schema(PUBLIC_API), public_resolvers(), null, $operations, $list);
}
