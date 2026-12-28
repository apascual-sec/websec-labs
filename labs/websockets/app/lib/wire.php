<?php
/**
 * The WebSocket wire (RFC 6455), by hand: the opening handshake, frames in and frames out.
 * No library, so that everything the socket does is in the lab's own code.
 */
declare(strict_types=1);

/** One connection. */
final class Peer
{
    public string $in = '';
    public string $out = '';
    public bool $open = false;          // the handshake is done
    public bool $leaving = false;       // close once what is waiting has been written
    public string $path = '';
    public array $query = [];
    public array $headers = [];
    public array $cookies = [];
    public string $partial = '';        // a message that is arriving in pieces
    public float $heard;
    public array $state = [];           // whatever the handlers keep about this connection

    public function __construct(public $stream, public int $id)
    {
        $this->heard = microtime(true);
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }
}

/** A text frame from the server: never masked. */
function ws_frame(string $payload, int $opcode = 1): string
{
    $length = strlen($payload);
    $head   = chr(0x80 | $opcode);
    if ($length < 126) {
        return $head . chr($length) . $payload;
    }
    if ($length < 65536) {
        return $head . chr(126) . pack('n', $length) . $payload;
    }
    return $head . chr(127) . pack('J', $length) . $payload;
}

/** A close frame with a status code and a reason. */
function ws_close(int $code, string $reason = ''): string
{
    return ws_frame(pack('n', $code) . substr($reason, 0, 100), 8);
}

/**
 * Takes whole frames off the front of a buffer. Returns [[opcode, payload, fin], ...], or
 * null when the bytes are not a WebSocket conversation.
 */
function ws_frames(string &$buffer, int $limit = 262144): ?array
{
    $frames = [];
    while (strlen($buffer) >= 2) {
        $first  = ord($buffer[0]);
        $second = ord($buffer[1]);
        $length = $second & 0x7F;
        $at     = 2;
        if ($length === 126) {
            if (strlen($buffer) < 4) {
                break;
            }
            $length = unpack('n', substr($buffer, 2, 2))[1];
            $at     = 4;
        } elseif ($length === 127) {
            if (strlen($buffer) < 10) {
                break;
            }
            $length = unpack('J', substr($buffer, 2, 8))[1];
            $at     = 10;
        }
        if (!($second & 0x80) || ($first & 0x70) || $length < 0 || $length > $limit) {
            return null;        // clients always mask, nothing here uses extensions, and nobody sends that much
        }
        if (strlen($buffer) < $at + 4 + $length) {
            break;
        }
        $mask    = substr($buffer, $at, 4);
        $payload = substr($buffer, $at + 4, $length);
        $buffer  = substr($buffer, $at + 4 + $length);
        if ($length > 0) {
            $payload ^= str_pad('', $length, $mask);
        }
        $frames[] = [$first & 0x0F, $payload, (bool) ($first & 0x80)];
    }
    return $frames;
}

/**
 * Reads the opening request off the buffer. Returns true when it is all there and looks like
 * a WebSocket handshake, false when it is something else, null when more bytes are needed.
 */
function ws_request(Peer $peer): ?bool
{
    $end = strpos($peer->in, "\r\n\r\n");
    if ($end === false) {
        return strlen($peer->in) > 16384 ? false : null;
    }
    $lines    = explode("\r\n", substr($peer->in, 0, $end));
    $peer->in = substr($peer->in, $end + 4);
    if (!preg_match('#^GET (\S+) HTTP/1\.1$#', (string) array_shift($lines), $found)) {
        return false;
    }
    $peer->path = (string) parse_url($found[1], PHP_URL_PATH);
    parse_str((string) parse_url($found[1], PHP_URL_QUERY), $peer->query);
    foreach ($lines as $line) {
        [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
        $peer->headers[strtolower(trim($name))] = trim($value);
    }
    foreach (explode(';', $peer->header('Cookie')) as $pair) {
        [$name, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
        if ($name !== '') {
            $peer->cookies[$name] = urldecode($value);
        }
    }
    return strtolower($peer->header('Upgrade')) === 'websocket' && strlen((string) base64_decode($peer->header('Sec-WebSocket-Key'), true)) === 16;
}

/** The answer that opens the socket. */
function ws_accept(Peer $peer): string
{
    $proof = base64_encode(sha1($peer->header('Sec-WebSocket-Key') . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
    return "HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: $proof\r\n\r\n";
}

/** An ordinary HTTP answer, for a request that is not let in. */
function ws_refuse(int $status, string $text): string
{
    $names = [400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found', 426 => 'Upgrade Required', 429 => 'Too Many Requests'];
    $extra = $status === 426 ? "Upgrade: websocket\r\n" : '';
    return "HTTP/1.1 $status {$names[$status]}\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Length: " . strlen($text) . "\r\n{$extra}Connection: close\r\n\r\n$text";
}

/**
 * Runs the server until the process is stopped.
 *   $gate(Peer): ?array      null lets the connection in; [status, text] turns it away
 *   $hear(Peer, string)      a whole text message has arrived
 *   $gone(Peer)              the connection is over
 *   $tick()                  about four times a second
 */
function ws_serve(string $address, callable $gate, callable $hear, callable $gone, callable $tick, array &$peers): never
{
    $server = stream_socket_server('tcp://' . $address, $number, $message);
    if ($server === false) {
        fwrite(STDERR, "socket: cannot listen on $address: $message\n");
        exit(1);
    }
    stream_set_blocking($server, false);
    $next = 0;
    $drop = function (Peer $peer) use (&$peers, $gone): void {
        if (isset($peers[$peer->id])) {
            unset($peers[$peer->id]);
            if ($peer->open) {
                $gone($peer);
            }
            @fclose($peer->stream);
        }
    };
    while (true) {
        $read  = [$server];
        $write = [];
        foreach ($peers as $peer) {
            $read[] = $peer->stream;
            if ($peer->out !== '') {
                $write[] = $peer->stream;
            }
        }
        $except = null;
        if (@stream_select($read, $write, $except, 0, 250000) === false) {
            continue;
        }
        foreach ($read as $stream) {
            if ($stream === $server) {
                $client = @stream_socket_accept($server, 0);
                if ($client !== false && count($peers) < 400) {
                    stream_set_blocking($client, false);
                    $peers[++$next] = new Peer($client, $next);
                } elseif ($client !== false) {
                    fclose($client);
                }
                continue;
            }
            $peer = null;
            foreach ($peers as $candidate) {
                if ($candidate->stream === $stream) {
                    $peer = $candidate;
                    break;
                }
            }
            if ($peer === null) {
                continue;
            }
            $bytes = @fread($stream, 65536);
            if ($bytes === '' || $bytes === false) {
                if (feof($stream)) {
                    $drop($peer);
                }
                continue;
            }
            $peer->in   .= $bytes;
            $peer->heard = microtime(true);
            if (!$peer->open) {
                $asked = ws_request($peer);
                if ($asked === null) {
                    continue;
                }
                if ($asked === false) {
                    $peer->out    .= ws_refuse(426, "This is a WebSocket. Open it with one.\n");
                    $peer->leaving = true;
                    continue;
                }
                $refusal = $gate($peer);
                if ($refusal !== null) {
                    $peer->out    .= ws_refuse($refusal[0], $refusal[1] . "\n");
                    $peer->leaving = true;
                    continue;
                }
                $peer->out .= ws_accept($peer);
                $peer->open = true;
            }
            $frames = ws_frames($peer->in);
            if ($frames === null) {
                $peer->out    .= ws_close(1002, 'That is not a WebSocket frame');
                $peer->leaving = true;
                continue;
            }
            foreach ($frames as [$opcode, $payload, $fin]) {
                if ($peer->leaving) {
                    break;
                }
                if ($opcode === 8) {
                    $peer->out    .= ws_frame(substr($payload, 0, 2), 8);
                    $peer->leaving = true;
                } elseif ($opcode === 9) {
                    $peer->out .= ws_frame($payload, 10);
                } elseif ($opcode === 1 || $opcode === 0) {
                    $peer->partial .= $payload;
                    if ($fin) {
                        $whole         = $peer->partial;
                        $peer->partial = '';
                        try {
                            $hear($peer, $whole);
                        } catch (Throwable $problem) {
                            // a handler that falls over takes its connection with it, not the server
                            error_log('socket: ' . $problem->getMessage());
                            $peer->out    .= ws_close(1011, 'Internal error');
                            $peer->leaving = true;
                        }
                    } elseif (strlen($peer->partial) > 262144) {
                        $peer->out    .= ws_close(1009, 'Too long');
                        $peer->leaving = true;
                    }
                } elseif ($opcode === 2) {
                    $peer->out    .= ws_close(1003, 'Text only');
                    $peer->leaving = true;
                }
            }
        }
        foreach ($peers as $peer) {
            if ($peer->out !== '') {
                $sent = @fwrite($peer->stream, $peer->out);
                if ($sent === false) {
                    $drop($peer);
                    continue;
                }
                $peer->out = (string) substr($peer->out, $sent);
            }
            if (($peer->leaving && $peer->out === '') || (!$peer->open && microtime(true) - $peer->heard > 10)) {
                $drop($peer);
            }
        }
        $tick();
    }
}
