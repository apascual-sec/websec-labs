#!/usr/bin/env python3
"""The counter of Poste Restante: the front door of the old website.

    python3 counter.py /etc/websec/poste.json

Written in 2011 and not much since. It takes a customer's request, decides whether it may go
through, and passes it to the department it is for. Three things about it matter:

  * It keeps ONE connection to each department and sends everybody's requests down it, one
    after another. What a department has not finished reading when a request ends is still
    there when the next customer's request arrives.
  * It decides where a request ends by a rule that depends on the department (RULES below),
    and it passes the headers on exactly as they were written.
  * The back offices (/<department>/admin) are not served at the counter: 403.
"""
import json
import os
import socket
import sys
import threading

import pages
from wire import Wire, read_body, read_chunked, read_request

HERE = os.path.dirname(os.path.abspath(__file__))
REASONS = {200: "OK", 400: "Bad Request", 403: "Forbidden", 404: "Not Found", 502: "Bad Gateway", 504: "Gateway Timeout"}

# How the counter reads the body of a request, department by department.
#   cl      Content-Length. The counter was written before it had heard of chunks.
#   te      Chunked if the first Transfer-Encoding mentions chunked, otherwise Content-Length.
#           Added when the stamp catalogue started uploading in chunks.
#   tunnel  The first request of a connection is read and checked. After that the counter joins
#           the customer to the department and stands aside: telegrams are taken down live. The
#           department says Connection: close after every answer, so a browser never sends a
#           second request down the same connection.
RULES = {"letters": "cl", "parcels": "cl", "pensions": "cl", "stamps": "te", "savings": "te", "telegrams": "tunnel"}
ONE_EACH = {"pensions"}                    # departments that close after every answer
NEVER_FROM_A_CUSTOMER = {"x-remote-user", "connection", "keep-alive", "proxy-connection",
                         "x-forwarded-for", "x-forwarded-proto", "x-request-id", "x-counter", "via"}
TYPES = {".css": "text/css; charset=utf-8", ".svg": "image/svg+xml", ".woff2": "font/woff2", ".txt": "text/plain; charset=utf-8", ".js": "text/javascript; charset=utf-8"}


class Line:
    """The one connection the counter keeps to a department."""

    def __init__(self, port):
        self.port = port
        self.lock = threading.Lock()
        self.wire = None

    def open(self):
        self.wire = Wire(socket.create_connection(("127.0.0.1", self.port), 5), 6)

    def drop(self):
        if self.wire:
            self.wire.close()
        self.wire = None

    def ask(self, data, fresh=False):
        """Sends a request down the line and returns the answer (status line and headers, body), or None."""
        with self.lock:
            for attempt in (1, 2):
                # a line with something on it that nobody asked for is hung up and dialled again
                if fresh or self.wire is None or self.wire.waiting():
                    self.drop()
                    try:
                        self.open()
                    except OSError:
                        return None
                answer = self.exchange(data)
                if answer is not None or attempt == 2:
                    if not answer or fresh:                 # nobody there, or it never finished answering
                        self.drop()
                    return answer
                self.drop()                       # the department had hung up on an idle line: once more
            return None

    def exchange(self, data):
        if not self.wire.send(data):
            return None
        head = self.wire.until(b"\r\n\r\n")
        if head is None:
            # hung up before saying a word: the line was dead. Anything else: it never finished answering
            return b"" if self.wire.quiet or self.wire.buffer else None
        length = None
        for line in head.split(b"\r\n")[1:]:
            name, _, value = line.partition(b":")
            if name.strip().lower() == b"content-length":
                length = int(value.strip() or b"0")
        if length is None:                        # no length: the answer ends when the line does
            body = b""
            while self.wire.fill():
                pass
            body, self.wire.buffer = self.wire.buffer, b""
        else:
            body = self.wire.exactly(length)
            if body is None:
                return b""
        return head, body


def answer(wire, status, body, kind="text/html; charset=utf-8", close=False):
    head = "HTTP/1.1 %d %s\r\nContent-Type: %s\r\nContent-Length: %d\r\nConnection: %s\r\n\r\n" % (
        status, REASONS.get(status, "OK"), kind, len(body), "close" if close else "keep-alive")
    return wire.send(head.encode("latin1") + body)


def notice(status, title, text):
    return pages.frame(title, pages.sheet(str(status), title, '<p class="lead">%s</p>' % text))


def home():
    tiles = "".join('<a class="tile" href="/%s/"><h2>%s</h2><p>%s</p></a>' % (folder, pages.e(name), pages.e(what)) for folder, name, what in pages.DEPARTMENTS)
    return pages.frame("The counter", """<section class="hero">
  <p class="kicker">Combe Hollow sub-post office</p>
  <h1>Next, please.</h1>
  <p class="lead">Six departments behind one counter. Say what you came for and the clerk passes it through the hatch.</p>
</section>
<section class="tiles">%s</section>
<p class="note">Customs, the archive and the queue display have moved to <a href="%s/">the new counter</a>.</p>""" % (tiles, pages.e(SETTINGS["urls"]["new"])))


def about():
    return pages.frame("How this counter works", pages.sheet("About", "How this counter works", """
<div class="body">
<p>The website has a counter and, behind it, departments. A customer only ever talks to the counter. The counter reads the request, decides whether it may go through, and passes it to the department it is for.</p>
<p>The counter keeps one line open to each department and uses it for everybody, one request after another. It adds a few headers of its own at the end of each request, and removes from a customer's request the ones only staff equipment is supposed to send.</p>
<p>The back office of a department, <code>/letters/admin</code> and the like, is not served at the counter. The departments do not check again: whatever reaches them came through the counter.</p>
<p>The counter and the departments were written at different times by different people. Each has its own idea of where a request ends: by its <code>Content-Length</code>, or by its chunks when it says <code>Transfer-Encoding: chunked</code>. Most days they agree.</p>
<p>Telegrams are different. A telegram is taken down live, so after the first request of a connection the counter joins you to the telegraph room and stands aside. The telegraph room ends every answer with <code>Connection: close</code>, and a browser that reads that hangs up.</p>
<p>The new counter, on another port, is an nginx. Customs, the archive and the queue display have moved there.</p>
</div>"""))


def serve(connection, address):
    wire = Wire(connection, 15)
    try:
        while True:
            request = read_request(wire)
            if request is None:
                return
            if not request.well_formed:
                answer(wire, 400, notice(400, "Pardon?", "The counter could not read that."), close=True)
                return
            closing = (request.header("connection") or "").lower() == "close" or request.version == "HTTP/1.0"
            department = request.path.split("/")[1] if request.path.count("/") >= 2 else ""
            rule = RULES.get(department, "cl")

            # where does this request end? The counter's answer, by the department's rule
            travelled = read_body(wire, request, "te-loose" if rule == "te" else "cl")
            if travelled is None:
                return
            if travelled is False:
                answer(wire, 400, notice(400, "Pardon?", "The counter could not tell how long that was."), close=True)
                return

            if department not in RULES:
                if not local(wire, request, closing) or closing:
                    return
                continue
            if request.path == "/%s/admin" % department or request.path.startswith("/%s/admin/" % department):
                if not answer(wire, 403, notice(403, "Staff only", "The back office is not served at the counter."), close=closing) or closing:
                    return
                continue

            # what goes through the hatch: the request line and the customer's headers as written,
            # then the counter's own, then the body as the counter read it
            named = lambda line: line.partition(b":")[0].decode("latin1").strip().lower()
            kept = [line for line in request.lines if named(line) not in NEVER_FROM_A_CUSTOMER and named(line) != SETTINGS["stamp"].lower()]
            ours = [b"X-Forwarded-For: " + address[0].encode(), b"X-Forwarded-Proto: http",
                    b"X-Request-Id: " + os.urandom(16).hex().encode(), b"X-Counter: Combe Hollow, front hatch", b"Via: 1.1 counter"]
            if department == "parcels":
                ours.append(SETTINGS["stamp"].encode() + b": customer")       # who is asking, for the parcels cage
            ours.append(b"Connection: close" if department in ONE_EACH else b"Connection: keep-alive")
            passed = b"\r\n".join([request.line] + kept + ours) + b"\r\n\r\n" + travelled

            if rule == "tunnel":
                tunnel(wire, passed, SETTINGS["ports"][department])
                return
            reply = LINES[department].ask(passed, fresh=department in ONE_EACH)
            if reply is None:
                answer(wire, 502, notice(502, "Nobody there", "The department did not pick up."), close=True)
                return
            if reply == b"":
                answer(wire, 504, notice(504, "Still waiting", "The department started listening and never answered. The counter has hung up on it."), close=True)
                return
            head, body = reply
            lines = [line for line in head[:-4].split(b"\r\n") if line.partition(b":")[0].strip().lower() != b"connection"]
            lines.append(b"Connection: close" if closing else b"Connection: keep-alive")
            if not any(line.lower().startswith(b"content-length:") for line in lines):
                lines.append(b"Content-Length: %d" % len(body))
            if not wire.send(b"\r\n".join(lines) + b"\r\n\r\n" + body) or closing:
                return
    finally:
        wire.close()


def local(wire, request, closing):
    """The pages the counter serves itself: the front page, how it works, and the files."""
    if request.path == "/":
        return answer(wire, 200, home(), close=closing)
    if request.path == "/about":
        return answer(wire, 200, about(), close=closing)
    if request.path == "/favicon.ico":
        request.path = "/assets/favicon.svg"
    if request.path.startswith("/assets/"):
        name = os.path.normpath(request.path[8:])
        full = os.path.join(HERE, "public", "assets", name)
        if not name.startswith("..") and not os.path.isabs(name) and os.path.isfile(full):
            with open(full, "rb") as source:
                return answer(wire, 200, source.read(), TYPES.get(os.path.splitext(name)[1], "application/octet-stream"), close=closing)
    return answer(wire, 404, notice(404, "Not at this counter", "There is no such page here."), close=closing)


def tunnel(wire, first, port):
    """Joins a customer to a department: the first request goes through, and from then on whatever
    either side says is passed to the other untouched."""
    try:
        department = socket.create_connection(("127.0.0.1", port), 5)
    except OSError:
        answer(wire, 502, notice(502, "Nobody there", "The department did not pick up."), close=True)
        return
    department.settimeout(20)
    wire.sock.settimeout(20)

    def pump(source, sink):
        try:
            while True:
                data = source.recv(65536)
                if not data:
                    break
                sink.sendall(data)
        except OSError:
            pass
        for end in (source, sink):
            try:
                end.shutdown(socket.SHUT_RDWR)
            except OSError:
                pass

    try:
        department.sendall(first + wire.buffer)           # with anything the customer had already sent after it
        wire.buffer = b""
        back = threading.Thread(target=pump, args=(department, wire.sock), daemon=True)
        back.start()
        pump(wire.sock, department)
        back.join(5)
    except OSError:
        pass
    finally:
        department.close()


def main():
    global SETTINGS, LINES
    with open(sys.argv[1], encoding="utf-8") as source:
        SETTINGS = json.load(source)
    LINES = {department: Line(SETTINGS["ports"][department]) for department in RULES}
    listener = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    listener.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    listener.bind(("0.0.0.0", SETTINGS["ports"]["counter"]))
    listener.listen(128)
    print("[poste] the counter is open on %d" % SETTINGS["ports"]["counter"], flush=True)
    while True:
        connection, address = listener.accept()
        threading.Thread(target=serve, args=(connection, address), daemon=True).start()


if __name__ == "__main__":
    main()
