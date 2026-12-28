<?php
/**
 * Gatefold's rooms. The club grew one room at a time, each written by whoever was around, and
 * each with its own idea of how to check a pass. A pass is a JWT:
 *
 *     {"iss": "gatefold/<room>", "sub": "<username>", "role": "member", "iat": ..., "exp": ...}
 *
 * Every room has a staff door that opens for a pass whose role is "staff".
 */
declare(strict_types=1);

const ROOMS = [
    'listening' => ['Listening room', '2015', 'Two turntables and a sofa. The first thing the club ever put online: it only ever needed to know your name.'],
    'swap'      => ['Swap shelf', '2016', 'Leave a record, take a record. Built on a token library that was still "for testing".'],
    'mailing'   => ['Mailing list', '2017', 'The monthly sleeve notes. Somebody read about unsigned tokens and added a line to refuse them.'],
    'shop'      => ['Shop', '2018', 'New pressings and second-hand crates. Signed with the first password that came to mind.'],
    'archive'   => ['Archive', '2019', 'Every sleeve the club has scanned. It rotates its signing keys, so each pass says which key file signed it.'],
    'pressing'  => ['Pressing plant', '2020', 'Order a run of 300. Its keys live in a database table, looked up by the key id in the pass.'],
    'boxoffice' => ['Box office', '2021', 'Tickets for the in-store gigs. The first room to sign with RSA, with its public key there for anyone to check a ticket.'],
    'radio'     => ['Radio', '2022', 'The Sunday show. Every pass carries the public key that checks it, so the listening app works offline.'],
    'tourbus'   => ['Tour bus', '2023', 'The club on the road. Passes say where to download the key set that checks them.'],
    'backstage' => ['Backstage', '2024', 'Done properly at last: RSA, one pinned key, one algorithm. The club key signs its passes.'],
];

function room_claims(string $room, array $member, array $extra = []): array
{
    return ['iss' => 'gatefold/' . $room, 'sub' => $member['username'], 'role' => 'member', 'iat' => time(), 'exp' => time() + 7200] + $extra;
}

// ---- writing passes -----------------------------------------------------------------------
function issue_pass(string $room, array $member): string
{
    $claims = room_claims($room, $member);
    $hmac   = fn(string $secret): callable => fn(string $input): string => hs256($input, $secret);
    $rsa    = fn(string $pem): callable => fn(string $input): string => rs256_sign($input, $pem);
    return match ($room) {
        'listening', 'swap', 'mailing' => jwt_build(['alg' => 'HS256', 'typ' => 'JWT'], $claims, $hmac(key_file("hs/$room.key"))),
        'shop'      => jwt_build(['alg' => 'HS256', 'typ' => 'JWT'], $claims, $hmac(key_file('hs/shop.key'))),
        'archive'   => jwt_build(['alg' => 'HS256', 'typ' => 'JWT', 'kid' => '2024-a.key'], $claims, $hmac(key_file('archive/2024-a.key'))),
        'pressing'  => jwt_build(['alg' => 'HS256', 'typ' => 'JWT', 'kid' => 'plant-2'], $claims,
                                 $hmac((string) plant_db()->query("SELECT secret FROM signing_keys WHERE kid = 'plant-2'")->fetch()['secret'])),
        'boxoffice' => jwt_build(['alg' => 'RS256', 'typ' => 'JWT'], $claims, $rsa(key_file('boxoffice/private.pem'))),
        'radio'     => jwt_build(['alg' => 'RS256', 'typ' => 'JWT', 'jwk' => pem_to_jwk(key_file('radio/public.pem'), 'radio-1')], $claims, $rsa(key_file('radio/private.pem'))),
        'tourbus'   => jwt_build(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'bus-1', 'jku' => cfg('app_url') . '/room/tourbus/jwks.json'], $claims, $rsa(key_file('tourbus/private.pem'))),
        'backstage' => jwt_build(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'club-1'], $claims + ['aud' => 'backstage'], $rsa(key_file('club/private.pem'))),
    };
}

/** The fan club is not a room: it hands out badges with whatever title you play in it. */
function issue_badge(array $member, string $title): string
{
    $claims = ['iss' => 'gatefold/fanclub', 'aud' => 'fanclub', 'sub' => $member['username'], 'role' => $title, 'iat' => time(), 'exp' => time() + 7200];
    return jwt_build(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'club-1'], $claims, fn(string $input): string => rs256_sign($input, key_file('club/private.pem')));
}

// ---- checking passes ----------------------------------------------------------------------
/** Returns the claims of a pass this room accepts, or throws a JwtError that says why not. */
function check_pass(string $room, string $token): array
{
    [$header, $claims, $input, $signature] = jwt_split($token);
    $alg = $header['alg'] ?? null;

    switch ($room) {
        case 'listening':
            // The listening room only wants your name for the sign-up sheet. It reads the pass.
            break;

        case 'swap':
            // The library the swap shelf was built on supports unsecured tokens, "for testing".
            if ($alg === 'none') {
                if ($signature !== '') {
                    throw new JwtError('Unsecured tokens must not carry a signature');
                }
                break;
            }
            hmac_only($alg, $input, $signature, key_file('hs/swap.key'));
            break;

        case 'mailing':
            // Somebody read about alg:none and added this line in front of the same library.
            if ($alg === 'none') {
                throw new JwtError('Unsecured tokens are not accepted');
            }
            if (is_string($alg) && strtolower($alg) === 'none') {
                if ($signature !== '') {
                    throw new JwtError('Unsecured tokens must not carry a signature');
                }
                break;
            }
            hmac_only($alg, $input, $signature, key_file('hs/mailing.key'));
            break;

        case 'shop':
            hmac_only($alg, $input, $signature, key_file('hs/shop.key'));
            break;

        case 'archive':
            // Keys rotate. The pass says which key file signed it.
            $kid = $header['kid'] ?? null;
            if (!is_string($kid) || $kid === '') {
                throw new JwtError('"kid" empty, unable to lookup correct key');
            }
            $path = KEYS . '/archive/' . $kid;
            if (!is_readable($path) || is_dir($path)) {
                throw new JwtError('"kid" invalid, unable to lookup correct key');
            }
            hmac_only($alg, $input, $signature, (string) file_get_contents($path, false, null, 0, 65536));
            break;

        case 'pressing':
            // Keys live in the plant's own database, in a table that has the key id and the secret.
            $kid = $header['kid'] ?? null;
            if (!is_string($kid) || $kid === '') {
                throw new JwtError('"kid" empty, unable to lookup correct key');
            }
            try {
                $key = plant_db()->query("SELECT secret FROM signing_keys WHERE kid = '$kid'")->fetch();
            } catch (PDOException $problem) {
                throw new JwtError('Key lookup failed: ' . $problem->getMessage());
            }
            if (!$key) {
                throw new JwtError('"kid" invalid, unable to lookup correct key');
            }
            hmac_only($alg, $input, $signature, (string) $key['secret']);
            break;

        case 'boxoffice':
            // One function checks every pass: verify(token, key). The key is the box office's
            // public key, and the pass says which algorithm to check it with.
            $key = key_file('boxoffice/public.pem');
            $ok  = match ($alg) {
                'RS256' => rs256_ok($input, $signature, $key),
                'HS256' => hash_equals(hs256($input, $key), $signature),
                default => throw new JwtError('Algorithm not allowed'),
            };
            if (!$ok) {
                throw new JwtError('Signature verification failed');
            }
            break;

        case 'radio':
            // The pass brings its own public key, so the app can check passes without a network.
            rsa_only($alg, $input, $signature, jwk_to_pem($header['jwk'] ?? null), 'The pass carries no usable "jwk"');
            break;

        case 'tourbus':
            // The pass says where its key set is. The bus downloads it and picks the key by id.
            rsa_only($alg, $input, $signature, jwk_to_pem(fetch_jwk($header['jku'] ?? null, $header['kid'] ?? null)), 'No usable key in that key set');
            break;

        case 'backstage':
            // One algorithm, one pinned key. Nothing in the header is believed.
            rsa_only($alg, $input, $signature, key_file('club/public.pem'), 'No key');
            break;

        default:
            throw new JwtError('No such room');
    }
    jwt_not_expired($claims);
    return $claims;
}

/** The pressing plant's database: one table, signing_keys (kid, secret). Nothing else is in it. */
function plant_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:/var/lib/labapp/plant.db');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
    return $db;
}

function hmac_only(mixed $alg, string $input, string $signature, string $secret): void
{
    if ($alg !== 'HS256') {
        throw new JwtError('Algorithm not allowed');
    }
    if (!hash_equals(hs256($input, $secret), $signature)) {
        throw new JwtError('Signature verification failed');
    }
}

function rsa_only(mixed $alg, string $input, string $signature, string $publicPem, string $noKey): void
{
    if ($alg !== 'RS256') {
        throw new JwtError('Algorithm not allowed');
    }
    if ($publicPem === '') {
        throw new JwtError($noKey);
    }
    if (!rs256_ok($input, $signature, $publicPem)) {
        throw new JwtError('Signature verification failed');
    }
}

/** Downloads a key set and returns the key with that id (or the first one). */
function fetch_jwk(mixed $url, mixed $kid): ?array
{
    if (!is_string($url) || !preg_match('#^https?://[^\s]{1,300}$#', $url)) {
        throw new JwtError('The pass has no "jku" to download keys from');
    }
    $context = stream_context_create(['http' => ['timeout' => 4, 'follow_location' => 0, 'ignore_errors' => true, 'header' => "User-Agent: Gatefold-tourbus/1.0\r\n"]]);
    $body    = @file_get_contents($url, false, $context, 0, 65536);
    $set     = json_decode((string) $body, true);
    if (!is_array($set) || !is_array($set['keys'] ?? null)) {
        throw new JwtError('Could not read a key set at ' . $url);
    }
    foreach ($set['keys'] as $key) {
        if (is_array($key) && (!is_string($kid) || ($key['kid'] ?? null) === $kid)) {
            return $key;
        }
    }
    return null;
}
