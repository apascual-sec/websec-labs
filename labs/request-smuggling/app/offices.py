#!/usr/bin/env python3
"""The departments of Poste Restante: everything that stands behind a counter.

    python3 offices.py /etc/websec/poste.json

Each department is a small HTTP server on a loopback port, written by hand, and each reads a
request by a rule of its own (wire.read_body). Customers never talk to a department: the old
counter (counter.py) or the new one (nginx) passes their requests on, over connections it
keeps open and uses again for the next customer.
"""
import http.server
import json
import socket
import sys
import threading
import wsgiref.simple_server

import pages
from wire import Wire, read_body, read_request

REASONS = {200: "OK", 303: "See Other", 400: "Bad Request", 401: "Unauthorized", 403: "Forbidden", 404: "Not Found", 405: "Method Not Allowed"}
METHODS = ("GET", "POST", "HEAD", "PUT", "DELETE", "OPTIONS", "PATCH")


def respond(wire, status, headers, body, close=False):
    head = ["HTTP/1.1 %d %s" % (status, REASONS.get(status, "OK"))]
    head += ["%s: %s" % pair for pair in headers]
    head += ["Content-Length: %d" % len(body), "Connection: %s" % ("close" if close else "keep-alive")]
    return wire.send(("\r\n".join(head) + "\r\n\r\n").encode("latin1") + body)


def plain(status, text):
    return status, [("Content-Type", "text/plain; charset=utf-8")], (text + "\n").encode()


def serve(connection, department, rule, parting=False):
    """One connection from a counter: request after request, for as long as it stays open.
    A department with `parting` says goodbye after every answer (Connection: close), which makes
    a browser hang up, and then goes on taking down whatever is still on the wire."""
    wire = Wire(connection, 60)
    try:
        while True:
            request = read_request(wire)
            if request is None:
                return
            if not request.well_formed:
                respond(wire, *plain(400, "That is not a request this office can read."), close=True)
                return
            if request.method not in METHODS:
                respond(wire, *plain(405, "Unrecognized method " + request.method), close=True)
                return
            travelled = read_body(wire, request, rule)
            if travelled is None:                       # the rest never came
                return
            if travelled is False:
                respond(wire, *plain(400, "That request says two things about its length."), close=True)
                return
            reply = department.answer(request) or pages.not_found()
            closing = (request.header("connection") or "").lower() == "close"
            if not respond(wire, *reply, close=closing or parting) or closing:
                return
    finally:
        wire.close()


def office(port, department, rule, parting=False):
    listener = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    listener.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    listener.bind(("127.0.0.1", port))
    listener.listen(64)

    def accept():
        while True:
            connection, _ = listener.accept()
            threading.Thread(target=serve, args=(connection, department, rule, parting), daemon=True).start()

    threading.Thread(target=accept, daemon=True).start()


def pensions(settings):
    """The pensions ledger is a WSGI application, served by the server that comes with Python.
    It knows who is asking from what the staff terminal's sign-on puts in front of a request."""

    def ledger(environ, start_response):
        path = environ.get("PATH_INFO", "")
        who = environ.get("HTTP_X_REMOTE_USER", "")
        if path == "/pensions/":
            status, headers, body = pages.html_reply("Pensions", pages.sheet("Pensions", "Paid on the first Tuesday", """
<p class="lead">Bring your book. If you cannot come, the person you send needs your signature on the back of it.</p>
<p class="small">The <a href="/pensions/ledger">ledger</a> is kept by the postmaster, who signs on at the staff terminal. The terminal tells the ledger who is sitting at it.</p>"""), "pensions")
        elif path == "/pensions/ledger":
            if who != "postmaster":
                status, headers, body = pages.html_reply("Pensions", pages.sheet("Pensions · ledger", "For the postmaster", '<p class="lead">The ledger opens for the postmaster. The staff terminal puts the name of whoever is signed on in <code>X-Remote-User</code>, and on this request it says: <b>%s</b></p>' % pages.e(who or "nobody")), "pensions", 403)
            else:
                status, headers, body = pages.html_reply("Pensions", pages.sheet("Pensions · ledger", "First Tuesday", '<p class="note">Forty-one books to pay. The cash is drawn against voucher <code>%s</code></p>' % pages.e(settings["flags"]["underscore"])), "pensions")
        else:
            status, headers, body = pages.not_found("pensions")
        start_response("%d %s" % (status, REASONS.get(status, "OK")), headers + [("Content-Length", str(len(body)))])
        return [body]

    class Quiet(wsgiref.simple_server.WSGIRequestHandler):
        def log_message(self, *args):
            pass

    server = wsgiref.simple_server.make_server("127.0.0.1", settings["ports"]["pensions"], ledger, handler_class=Quiet)
    threading.Thread(target=server.serve_forever, daemon=True).start()


def archive(settings):
    """The archive behind the new counter: old circulars, served by Python's own http.server
    with keep-alive switched on. It hands out files, so it never looks at what a request carries."""
    circulars = {
        "circular-1987.txt": "CIRCULAR 14/87. Sub-postmasters are reminded that the scales are for letters.\n",
        "circular-1994.txt": "CIRCULAR 3/94. The new counter clerks' stools are not to be taken home.\n",
        "circular-2011.txt": "CIRCULAR 9/11. The counter now has a website. Enquiries about it to the postmaster's nephew.\n",
        "circular-2019.txt": "CIRCULAR 2/19. CUSTOMS AT THE NEW COUNTER. A held parcel is released at the officer's desk terminal:\n"
                             "POST /customs/admin/release with the field parcel, the number on the customer's card.\n"
                             "The new counter turns customers away from /customs/admin. It also tells customs the address each\n"
                             "request came from, in X-Real-IP, and customs releases only for the desk terminal, which is the\n"
                             "counter's own machine: 127.0.0.1.\n",
    }

    class Shelf(http.server.BaseHTTPRequestHandler):
        protocol_version = "HTTP/1.1"

        def log_message(self, *args):
            pass

        def hand_over(self):
            path = self.path.split("?", 1)[0]
            if path == "/archive/":
                links = "".join('<li><a href="/archive/%s">%s</a></li>' % (name, name) for name in circulars)
                status, headers, body = pages.html_reply("Archive", pages.sheet("Archive", "Circulars", '<ul class="mail">%s</ul>' % links), "archive", new=True)
            elif path.startswith("/archive/") and path[9:] in circulars:
                status, headers, body = 200, [("Content-Type", "text/plain; charset=utf-8")], circulars[path[9:]].encode()
            elif path == "/archive/admin":
                status, headers, body = pages.html_reply("Archive", pages.back_office("Archive", "The strongroom where the old ledgers are kept opens with <code>%s</code>" % pages.e(settings["flags"]["cl0"])), "archive", new=True)
            else:
                status, headers, body = pages.not_found("archive", new=True)
            self.send_response(status)
            for name, value in headers:
                self.send_header(name, value)
            self.send_header("Content-Length", str(len(body)))
            self.end_headers()
            self.wfile.write(body)

        do_GET = do_POST = hand_over

    server = http.server.ThreadingHTTPServer(("127.0.0.1", settings["ports"]["archive"]), Shelf)
    server.daemon_threads = True
    threading.Thread(target=server.serve_forever, daemon=True).start()


def main():
    with open(sys.argv[1], encoding="utf-8") as source:
        settings = json.load(source)
    ports = settings["ports"]
    office(ports["telegrams"], pages.Telegrams(settings), "strict", parting=True)
    office(ports["letters"], pages.Letters(settings), "te")
    office(ports["stamps"], pages.Stamps(settings), "cl")
    office(ports["savings"], pages.Savings(settings), "te-last")
    office(ports["parcels"], pages.Parcels(settings), "te")
    office(ports["customs"], pages.Customs(settings), "strict")
    pensions(settings)
    archive(settings)
    print("[poste] %d departments behind the counters" % 8, flush=True)
    threading.Event().wait()


if __name__ == "__main__":
    main()
