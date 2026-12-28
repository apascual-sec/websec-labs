#!/usr/bin/env python3
"""Talks to a WebSocket from the terminal. Standard library only.

    python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws '{"type":"help"}'
    python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws -H 'Cookie: pd_session=...' '{"type":"inbox"}'
    python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws/phone -H 'Origin: http://example.org'
    python3 labs/websockets/scripts/ws.py ws://127.0.0.1:8440/ws           # then type: one line, one message

It prints the answer to the handshake (101 is in; anything else comes with its reason), sends
each message and prints what comes back. With no messages it reads them from the keyboard.
The opening request is an ordinary HTTP request and every header of it is yours to choose:
no browser is here to add an Origin or to keep a cookie at home.

For anything longer, import it:   from ws import Line
"""
import argparse
import base64
import json
import os
import select
import socket
import struct
import sys
import urllib.parse


class Line:
    """One WebSocket connection: Line(url, {header: value}).status, .send(), .recv(), .ask()."""

    def __init__(self, url, headers=None, timeout=8):
        target = urllib.parse.urlsplit(url)
        self.sock = socket.create_connection((target.hostname, target.port or 80), timeout=timeout)
        key = base64.b64encode(os.urandom(16)).decode()
        request = ["GET %s HTTP/1.1" % ((target.path or "/") + ("?" + target.query if target.query else "")), "Host: " + target.netloc,
                   "Upgrade: websocket", "Connection: Upgrade", "Sec-WebSocket-Key: " + key, "Sec-WebSocket-Version: 13"]
        request += ["%s: %s" % pair for pair in (headers or {}).items()]
        self.sock.sendall(("\r\n".join(request) + "\r\n\r\n").encode())
        self.buffer = b""
        while b"\r\n\r\n" not in self.buffer:
            chunk = self.sock.recv(4096)
            if not chunk:
                break
            self.buffer += chunk
        head, _, self.buffer = self.buffer.partition(b"\r\n\r\n")
        self.status = int(head.split(b" ", 2)[1]) if head.startswith(b"HTTP/") else 0
        self.refusal = self.buffer.decode(errors="replace").strip() if self.status != 101 else ""

    def send(self, message):
        """Sends one text message: a string as it is, anything else as JSON."""
        data = (message if isinstance(message, str) else json.dumps(message)).encode()
        mask = os.urandom(4)                      # a client always masks what it sends
        head = bytes([0x81])
        if len(data) < 126:
            head += bytes([0x80 | len(data)])
        elif len(data) < 65536:
            head += bytes([0x80 | 126]) + struct.pack(">H", len(data))
        else:
            head += bytes([0x80 | 127]) + struct.pack(">Q", len(data))
        self.sock.sendall(head + mask + bytes(byte ^ mask[index % 4] for index, byte in enumerate(data)))

    def _need(self, count):
        while len(self.buffer) < count:
            chunk = self.sock.recv(65536)
            if not chunk:
                raise ConnectionError("the line closed")
            self.buffer += chunk

    def waiting(self, seconds):
        """True when something arrives within that many seconds."""
        return bool(self.buffer) or bool(select.select([self.sock], [], [], seconds)[0])

    def recv(self):
        """The next text message, parsed when it is JSON. None when the server says goodbye."""
        while True:
            self._need(2)
            opcode, length, start = self.buffer[0] & 0x0F, self.buffer[1] & 0x7F, 2
            if length == 126:
                self._need(4)
                length, start = struct.unpack(">H", self.buffer[2:4])[0], 4
            elif length == 127:
                self._need(10)
                length, start = struct.unpack(">Q", self.buffer[2:10])[0], 10
            self._need(start + length)
            payload, self.buffer = self.buffer[start:start + length], self.buffer[start + length:]
            if opcode == 8:
                return None
            if opcode in (9, 10):                 # a ping or a pong: nothing to show
                continue
            text = payload.decode(errors="replace")
            try:
                return json.loads(text)
            except ValueError:
                return text

    def ask(self, message):
        """Sends a message and returns the next one that arrives."""
        self.send(message)
        return self.recv()

    def close(self):
        try:
            self.sock.close()
        except OSError:
            pass


def show(line, wait):
    """Prints everything that arrives until the line has been quiet for `wait` seconds."""
    try:
        while line.waiting(wait):
            message = line.recv()
            if message is None:
                print("< (the server closed the line)")
                return False
            print("<", message if isinstance(message, str) else json.dumps(message, ensure_ascii=False))
    except ConnectionError:
        print("< (the line dropped)")
        return False
    return True


def main():
    parser = argparse.ArgumentParser(description="Talk to a WebSocket from the terminal.")
    parser.add_argument("url", help="ws://host:port/path")
    parser.add_argument("messages", nargs="*", help="messages to send, in order. None: read them from the keyboard")
    parser.add_argument("-H", "--header", action="append", default=[], metavar="'Name: value'", help="a header for the opening request (repeat it for more)")
    parser.add_argument("-w", "--wait", type=float, default=1.0, help="seconds of silence after which an answer is taken to be over (1)")
    args = parser.parse_args()

    headers = dict(header.split(":", 1) for header in args.header if ":" in header)
    line = Line(args.url, {name.strip(): value.strip() for name, value in headers.items()})
    print(line.status, "Switching Protocols" if line.status == 101 else line.refusal)
    if line.status != 101:
        return 1
    show(line, 0.3)
    for message in args.messages or iter(sys.stdin.readline, ""):
        message = message.strip()
        if not message:
            continue
        if args.messages:
            print(">", message)
        line.send(message)
        if not show(line, args.wait):
            break
    line.close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
