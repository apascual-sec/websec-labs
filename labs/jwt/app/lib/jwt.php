<?php
/**
 * The pieces every room builds its passes from: base64url, HMAC and RSA signatures, and the
 * conversion between PEM and JWK. What each room does with them is in rooms.php.
 */
declare(strict_types=1);

final class JwtError extends RuntimeException
{
}

function b64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function b64u_decode(string $text): string|false
{
    return base64_decode(strtr($text, '-_', '+/') . str_repeat('=', (4 - strlen($text) % 4) % 4), true);
}

/** Splits a token into [header, claims, the text that was signed, the signature]. Checks nothing else. */
function jwt_split(string $token): array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) {
        throw new JwtError('Wrong number of segments');
    }
    $header = json_decode((string) b64u_decode($parts[0]), true);
    $claims = json_decode((string) b64u_decode($parts[1]), true);
    if (!is_array($header)) {
        throw new JwtError('Invalid header encoding');
    }
    if (!is_array($claims)) {
        throw new JwtError('Invalid claims encoding');
    }
    $signature = b64u_decode($parts[2]);
    if ($signature === false) {
        throw new JwtError('Invalid signature encoding');
    }
    return [$header, $claims, $parts[0] . '.' . $parts[1], $signature];
}

function jwt_build(array $header, array $claims, callable $sign): string
{
    $input = b64u((string) json_encode($header, JSON_UNESCAPED_SLASHES)) . '.' . b64u((string) json_encode($claims, JSON_UNESCAPED_SLASHES));
    return $input . '.' . b64u($sign($input));
}

function hs256(string $input, string $key): string
{
    return hash_hmac('sha256', $input, $key, true);
}

function rs256_sign(string $input, string $privatePem): string
{
    openssl_sign($input, $signature, $privatePem, OPENSSL_ALGO_SHA256);
    return (string) $signature;
}

function rs256_ok(string $input, string $signature, string $publicPem): bool
{
    return $publicPem !== '' && @openssl_verify($input, $signature, $publicPem, OPENSSL_ALGO_SHA256) === 1;
}

function jwt_not_expired(array $claims): void
{
    if (isset($claims['exp']) && is_numeric($claims['exp']) && (int) $claims['exp'] < time()) {
        throw new JwtError('Expired token');
    }
}

// ---- keys ---------------------------------------------------------------------------------
function der(int $tag, string $body): string
{
    $length = strlen($body);
    $prefix = $length < 128 ? chr($length) : chr(0x80 | strlen(ltrim(pack('N', $length), "\0"))) . ltrim(pack('N', $length), "\0");
    return chr($tag) . $prefix . $body;
}

function der_uint(string $bytes): string
{
    $bytes = ltrim($bytes, "\0");
    if ($bytes === '' || ord($bytes[0]) & 0x80) {
        $bytes = "\0" . $bytes;
    }
    return der(0x02, $bytes);
}

/** An RSA public key given as a JWK (n and e), as the PEM that OpenSSL reads. */
function jwk_to_pem(mixed $jwk): string
{
    if (!is_array($jwk) || ($jwk['kty'] ?? '') !== 'RSA' || !is_string($jwk['n'] ?? null) || !is_string($jwk['e'] ?? null)) {
        return '';
    }
    $n = b64u_decode($jwk['n']);
    $e = b64u_decode($jwk['e']);
    if ($n === false || $e === false || strlen($n) < 64 || strlen($n) > 1024) {
        return '';
    }
    $rsa  = der(0x30, der_uint($n) . der_uint($e));
    $spki = der(0x30, der(0x30, der(0x06, "\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01") . "\x05\x00") . der(0x03, "\0" . $rsa));
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function pem_to_jwk(string $publicPem, string $kid): array
{
    $details = openssl_pkey_get_details(openssl_pkey_get_public($publicPem));
    return ['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => $kid, 'n' => b64u($details['rsa']['n']), 'e' => b64u($details['rsa']['e'])];
}

const KEYS = '/var/lib/labapp/keys';

function key_file(string $name): string
{
    return (string) @file_get_contents(KEYS . '/' . $name);
}
