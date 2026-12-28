#!/usr/bin/env python3
"""Sends bytes to a web server exactly as they are written, and shows what comes back.

    python3 raw.py HOST:PORT 'REQUEST' ['REQUEST' ...]
    python3 raw.py -c 'TEXT' ['TEXT' ...]

Each REQUEST goes out on a connection of its own, one after another. Inside it, \\r\\n is a line
break, \\t a tab, \\x0b and the like single bytes and \\\\ a backslash. Nothing else is touched:
no header is added and nothing is counted for you. Two requests written one after the other in
the same REQUEST travel on the same connection.

After each answer it says how the exchange ended: the connection was closed, it is still open,
or NO ANSWER, which is what a server looks like while it waits for the rest of a request.

    python3 raw.py 127.0.0.1:8540 'GET / HTTP/1.1\\r\\nHost: 127.0.0.1:8540\\r\\n\\r\\n'

Options:  -c           do not send anything: say how many bytes each TEXT is, in decimal and in
                       hexadecimal. That is what Content-Length and a chunk's size are made of.
          -w SECONDS   how long to wait for the first byte of an answer (default 10)
          -b           print only the body of each answer
"""
import re
import socket
import sys
import time

ESCAPES = {"r": b"\r", "n": b"\n", "t": b"\t", "\\": b"\\"}


def written(text):
    """The bytes a REQUEST stands for."""
    out, at = b"", 0
    for found in re.finditer(r"\\(r|n|t|\\|x[0-9a-fA-F]{2})", text):
        out += text[at:found.start()].encode("utf-8")
        code = found.group(1)
        out += ESCAPES[code] if code in ESCAPES else bytes([int(code[1:], 16)])
        at = found.end()
    return out + text[at:].encode("utf-8")


def complete(got):
    """Has at least one whole answer arrived, with nothing unfinished after it?"""
    while got:
        head, blank, rest = got.partition(b"\r\n\r\n")
        if not blank:
            return False
        length = re.search(rb"(?im)^content-length:\s*(\d+)", head)
        if length is None or len(rest) < int(length.group(1)):
            return False
        got = rest[int(length.group(1)):]
    return True


def main():
    arguments = sys.argv[1:]
    wait, body_only, count = 10.0, False, False
    while arguments and arguments[0] in ("-w", "-b", "-c"):
        if arguments[0] == "-w":
            wait = float(arguments[1])
            arguments = arguments[2:]
        else:
            body_only, count = body_only or arguments[0] == "-b", count or arguments[0] == "-c"
            arguments = arguments[1:]
    if count and arguments:
        for text in arguments:
            print("%d bytes, %x in hexadecimal" % (len(written(text)), len(written(text))))
        return
    if len(arguments) < 2:
        sys.exit(__doc__)
    host, _, port = arguments[0].rpartition(":")
    for text in arguments[1:]:
        connection = socket.create_connection((host, int(port)), 10)
        connection.sendall(written(text))
        started, got, end = time.time(), b"", "still open"
        while True:
            # a whole answer is in: a moment more, in case another follows or the server hangs up
            connection.settimeout(wait if not got else 0.4 if complete(got) else 3)
            try:
                more = connection.recv(65536)
            except socket.timeout:
                break
            except OSError:
                more = b""
            if not more:
                end = "closed"
                break
            got += more
        connection.close()
        shown = got.decode("utf-8", "replace").replace("\r", "")
        if body_only and "\n\n" in shown:
            shown = shown.split("\n\n", 1)[1]
        if shown:
            print(shown)
        print("[%s, %.1f s]" % (end if got or end == "closed" else "NO ANSWER", time.time() - started))


if __name__ == "__main__":
    main()
