<?php
/**
 * The few pieces of JOSE both sides need: base64url, an RSA public key as JWK and as PEM,
 * and RS256 signatures. Aviary ID signs with them; Fieldbook verifies.
 */
declare(strict_types=1);

function b64u(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function b64u_decode(string $text): string|false
{
    return base64_decode(strtr($text, '-_', '+/') . str_repeat('=', (4 - strlen($text) % 4) % 4), true);
}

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

/** An RSA public key given as a JWK (n and e), as the PEM that OpenSSL reads. '' if it is not one. */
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

/** A JWT signed with RS256. */
function jwt_sign(array $claims, string $privatePem, string $kid): string
{
    $signed = b64u((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid])) . '.' . b64u((string) json_encode($claims, JSON_UNESCAPED_SLASHES));
    openssl_sign($signed, $signature, $privatePem, OPENSSL_ALGO_SHA256);
    return $signed . '.' . b64u($signature);
}

/**
 * The claims of a JWT whose RS256 signature was made by one of the keys in $jwks and which
 * has not expired. null otherwise. Who it was issued by and for is the caller's business.
 */
function jwt_verified(string $token, array $jwks): ?array
{
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) {
        return null;
    }
    $header    = json_decode((string) b64u_decode($parts[0]), true);
    $claims    = json_decode((string) b64u_decode($parts[1]), true);
    $signature = b64u_decode($parts[2]);
    if (!is_array($header) || !is_array($claims) || $signature === false || ($header['alg'] ?? '') !== 'RS256') {
        return null;
    }
    foreach ($jwks['keys'] ?? [] as $key) {
        $pem = jwk_to_pem($key);
        if ($pem !== '' && (!isset($header['kid']) || ($key['kid'] ?? null) === $header['kid'])
            && openssl_verify($parts[0] . '.' . $parts[1], $signature, $pem, OPENSSL_ALGO_SHA256) === 1) {
            return (int) ($claims['exp'] ?? 0) > time() ? $claims : null;
        }
    }
    return null;
}
