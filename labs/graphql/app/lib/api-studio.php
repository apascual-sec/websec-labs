<?php
/**
 * The studio's API, at /studio/graphql, for staff. Introspection is really off here: the
 * engine refuses __schema and __type itself. Its error messages are as helpful as ever.
 */
declare(strict_types=1);

const STUDIO_API = <<<'GRAPHQL'
type Query {
  station: Station!
  onAir: Slot
  rota: [Slot!]!
  "The member of staff who is signed in."
  me: Staff
  staff: [Staff!]!
  "The transmitter, for the engineer."
  transmitter: Transmitter
  secrets: [Secret!]!
}

type Station {
  name: String!
  frequency: String!
  transmitter: Transmitter
}

type Slot {
  day: String!
  time: String!
  show: String!
  desk: String
}

type Staff {
  id: ID!
  username: String!
  name: String!
  role: StaffRole!
}

enum StaffRole { VOLUNTEER MANAGER ENGINEER }

type Transmitter {
  site: String!
  key: String!
  lastService: String
}

type Secret {
  name: String!
  value: String!
}

type Mutation {
  login(username: String!, password: String!): StaffSession!
  logout: Boolean!
  "The keypad on the studio door."
  openDoor(pin: String!): Door!
  "Texts a four-digit code to the phone of a member of staff."
  forgotPassword(username: String!): Boolean!
  resetPassword(username: String!, code: String!, newPassword: String!): Reset!
}

type StaffSession {
  token: String!
  staff: Staff!
}

type Door {
  open: Boolean!
  note: String
}

type Reset {
  ok: Boolean!
  message: String
}
GRAPHQL;

const ROTA = [
    ['day' => 'Monday',    'time' => '07:00', 'show' => 'Breakfast on the Slipway', 'desk' => 'Bea'],
    ['day' => 'Monday',    'time' => '10:00', 'show' => 'The Mending Hour',         'desk' => 'Ines'],
    ['day' => 'Tuesday',   'time' => '07:00', 'show' => 'Breakfast on the Slipway', 'desk' => 'Bea'],
    ['day' => 'Wednesday', 'time' => '13:00', 'show' => 'Tide Tables',              'desk' => 'Tomas'],
    ['day' => 'Friday',    'time' => '21:00', 'show' => 'Night Ferry',              'desk' => 'Ines'],
];

function studio_resolvers(): array
{
    $transmitter = fn (): array => ['site' => 'Gull Head, the hut behind the lamp room', 'key' => app('flags', 'transmitter'), 'lastService' => date('Y-m-d', time() - 40 * 86400)];
    $public      = fn (array $staff): array => ['id' => gid('Staff', $staff['id'])] + $staff;

    return [
        'Query' => [
            'station' => fn () => ['name' => 'Longwave', 'frequency' => '104.2 FM'],
            'onAir'   => fn () => ROTA[(int) date('N') % count(ROTA)],
            'rota'    => fn () => ROTA,
            'me'      => fn () => ($me = session_subject('staff')) ? $public($me) : null,
            'staff'   => function () use ($public) {
                session_subject('staff') ?? refuse('Sign in to the studio first.');
                return array_map($public, rows('SELECT * FROM staff ORDER BY id'));
            },
            // the guarded door to the transmitter
            'transmitter' => function () use ($transmitter) {
                $me = session_subject('staff') ?? refuse('Sign in to the studio first.');
                if ($me['role'] !== 'ENGINEER') {
                    refuse('Engineers only.');
                }
                return $transmitter();
            },
            // left over from the day the stream was set up
            'secrets' => fn () => [
                ['name' => 'Stream ingest key', 'value' => app('flags', 'suggest')],
                ['name' => 'Jingle library licence', 'value' => 'JL-2291-0447'],
                ['name' => 'Weather feed', 'value' => 'met-' . substr(app('secrets', 'visit_key'), 0, 10)],
            ],
        ],

        // the same transmitter, reached through the station: any member of staff will do here
        'Station' => [
            'transmitter' => function () use ($transmitter) {
                session_subject('staff') ?? refuse('Sign in to the studio first.');
                return $transmitter();
            },
        ],

        'Mutation' => [
            'login' => function ($root, array $args) use ($public) {
                $staff = row('SELECT * FROM staff WHERE username = ?', [strtolower(trim($args['username']))]);
                if (!$staff || !password_verify($args['password'], $staff['password'])) {
                    refuse('Wrong username or password.');
                }
                return ['token' => session_open('staff', (int) $staff['id']), 'staff' => $public($staff)];
            },
            'logout' => function () {
                session_close('staff');
                return true;
            },
            // five tries a minute. A try is a request, however many keypads it presses.
            'openDoor' => function ($root, array $args) {
                static $wait = null;
                $wait ??= limit_hit('door', 5, 60);
                if ($wait > 0) {
                    refuse("Too many attempts. Try again in $wait seconds.");
                }
                $open = hash_equals(app('secrets', 'door_pin'), $args['pin']);
                return ['open' => $open, 'note' => $open ? 'Come in. The log-in for the playout desk is taped under the keyboard: ' . app('flags', 'door') : null];
            },
            'forgotPassword' => function ($root, array $args) {
                $staff = row('SELECT * FROM staff WHERE username = ?', [strtolower(trim($args['username']))]);
                if ($staff && $staff['role'] === 'ENGINEER') {
                    refuse('Engineers change their password at the transmitter site, not by text message.');
                }
                if ($staff) {
                    q('UPDATE staff SET resetCode = ?, resetTries = 0, resetAt = ? WHERE id = ?', [sprintf('%04d', random_int(0, 9999)), time(), $staff['id']]);
                }
                return true;
            },
            // three tries per code. A try is a request here too.
            'resetPassword' => function ($root, array $args) {
                static $burned = [];
                $staff = row('SELECT * FROM staff WHERE username = ?', [strtolower(trim($args['username']))]);
                if (!$staff || $staff['resetCode'] === null || $staff['resetAt'] < time() - 900) {
                    return ['ok' => false, 'message' => 'No code is pending for that account. Ask for one first.'];
                }
                if (!array_key_exists($staff['id'], $burned)) {
                    $burned[$staff['id']] = $staff['resetTries'] >= 3;
                    if ($burned[$staff['id']]) {
                        q('UPDATE staff SET resetCode = NULL WHERE id = ?', [$staff['id']]);
                    } else {
                        q('UPDATE staff SET resetTries = resetTries + 1 WHERE id = ?', [$staff['id']]);
                    }
                }
                if ($burned[$staff['id']]) {
                    return ['ok' => false, 'message' => 'Too many attempts. Ask for a new code.'];
                }
                if (!hash_equals($staff['resetCode'], $args['code'])) {
                    return ['ok' => false, 'message' => 'Wrong code.'];
                }
                if (strlen($args['newPassword']) < 8) {
                    return ['ok' => false, 'message' => 'A password needs at least 8 characters.'];
                }
                q('UPDATE staff SET password = ?, resetCode = NULL WHERE id = ?', [password_hash($args['newPassword'], PASSWORD_BCRYPT, ['cost' => 6]), $staff['id']]);
                return ['ok' => true, 'message' => 'Password changed.'];
            },
        ],
    ];
}

function serve_studio(): never
{
    [$operations, $list] = gql_operations(false);
    gql_serve(gql_schema(STUDIO_API), studio_resolvers(), null, $operations, $list, false);
}
