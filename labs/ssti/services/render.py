#!/usr/bin/env python3
"""One of Confetti's rendering services. Each studio tool has its own copy of this program,
running as its own system user on a loopback port, with its own secret on disk.

    ROLE=greeting PORT=8202 python3 render.py

POST /render with a JSON body {"text": "..."} answers {"ok": true, "output": "..."} or
{"ok": false, "error": "..."}. What the customer typed is pasted into the template, which is
the whole point of this lab.
"""
import json
import os
import subprocess
import sys
import traceback
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

ROLE = os.environ["ROLE"]
PORT = int(os.environ["PORT"])
HOME = "/srv/confetti/" + ROLE
HERE = os.path.dirname(os.path.abspath(__file__))

PARTY = {
    "shop": {"name": "Confetti", "city": "Port Marlow", "phone": "01632 960 114"},
    "guest": {"name": "Odette", "plus_one": True, "table": 7},
    "party": {"what": "Milo turns six", "when": "Saturday 9 January, 3 pm", "where": "The Old Boathouse"},
}


def secret():
    with open(HOME + "/secret.txt") as handle:
        return handle.read().strip()


class EngineError(Exception):
    """What an engine in another language printed when it failed, word for word."""


def external(command, source):
    """Engines that are not Python run as a short-lived process of the same user."""
    done = subprocess.run(command, input=source, capture_output=True, text=True, timeout=8,
                          env={"PATH": "/usr/local/bin:/usr/bin:/bin", "CONTEXT": json.dumps(PARTY), "HOME": "/tmp"})
    if done.returncode != 0:
        raise EngineError((done.stderr or done.stdout).strip()[:1200] or "the renderer stopped")
    return done.stdout


# ---- one function per studio tool ----------------------------------------------------------
def greeting(text):
    """Jinja2. The settings of the shop travel in the template's context."""
    import jinja2
    config = {"SHOP": "Confetti", "CARD_STOCK": "300 gsm, uncoated", "PRINT_QUEUE": "front-desk", "PRINT_API_KEY": secret()}
    source = "Dear " + text + ",\n\nyou are invited: {{ party.what }}!\n{{ party.when }} · {{ party.where }}"
    return jinja2.Environment().from_string(source).render(config=config, **PARTY)


def thanks(text):
    """Jinja2 again, with nothing interesting in the context."""
    import jinja2
    source = "Thank you for coming, {{ guest.name }}!\n\n" + text + "\n\nWith love from all of us."
    return jinja2.Environment().from_string(source).render(**PARTY)


def rsvp(text):
    """Mako: the old RSVP engine."""
    from mako.template import Template
    source = "RSVP for ${party['what']}\n\n" + text + "\n\nReply by Friday to ${shop['phone']}."
    return Template(source).render(**PARTY)


def countdown(text):
    """Tornado templates: the live widgets."""
    import tornado.template
    source = "{{ party['what'] }} is nearly here!\n\n" + text + "\n\nSee you at {{ party['where'] }}."
    return tornado.template.Template(source, autoescape=None).generate(**PARTY).decode()


def seating(text):
    """Twig: the PHP print pipeline."""
    return external(["php", HERE + "/twig.php"], "Table {{ guest.table }}\n\n" + text + "\n\n{{ party.what }}")


def partypage(text):
    """Nunjucks: the site builder."""
    return external(["node", HERE + "/nunjucks.js"], "{{ party.what }}\n\n" + text + "\n\n{{ party.when }} at {{ party.where }}")


def labels(text):
    """ERB: the label printer speaks Ruby."""
    return external(["ruby", HERE + "/erb.rb"], "To: <%= guest['name'] %>\n\n" + text + "\n\nFrom: <%= shop['name'] %>")


BLOCKED = ["_", ".", "[", "]", "os", "popen", "import", "class", "config", "self", "open", "eval", "exec"]


def signature(text):
    """Jinja2, after somebody found out what the thank-you notes could do."""
    import jinja2
    lowered = text.lower()
    for word in BLOCKED:
        if word in lowered:
            raise ValueError("Signatures cannot contain %r." % word)
    source = "Yours,\n" + text + "\n{{ shop.name }}"
    return jinja2.Environment().from_string(source).render(**PARTY)


def reminder(text):
    """Jinja2. The reminder is rendered when it is sent, and nobody ever sees the result here."""
    import jinja2
    try:
        jinja2.Environment().from_string("Don't forget: {{ party.what }}!\n" + text).render(**PARTY)
    except Exception:  # noqa: BLE001  a broken reminder is simply not sent
        pass
    return "Queued. Your guests will get it the evening before."


class Formatter:
    """The helpers a newsletter may use."""

    PARTIALS = HOME + "/partials"

    def money(self, amount):
        return "£%.2f" % float(amount)

    def date(self, day):
        return str(day).replace("-", " / ")

    def partial(self, name):
        """A saved snippet from the partials folder, by file name."""
        name = str(name).lstrip("/").replace("../", "")
        with open(os.path.join(self.PARTIALS, name)) as handle:
            return handle.read().strip()

    def __repr__(self):
        return "<Formatter: money(amount), date(day), partial(name)>"


def newsletter(text):
    """Jinja2 in a sandbox, at last."""
    from jinja2.sandbox import SandboxedEnvironment
    source = "{{ shop.name }} news\n\n" + text + "\n\n{{ fmt.partial('footer.txt') }}"
    return SandboxedEnvironment().from_string(source).render(fmt=Formatter(), **PARTY)


TOOLS = {"greeting": greeting, "thanks": thanks, "rsvp": rsvp, "countdown": countdown, "seating": seating,
         "partypage": partypage, "labels": labels, "signature": signature, "reminder": reminder, "newsletter": newsletter}


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        try:
            body = json.loads(self.rfile.read(int(self.headers.get("Content-Length") or 0)) or b"{}")
            text = str(body.get("text", ""))[:4000]
            answer = {"ok": True, "output": TOOLS[ROLE](text)[:20000]}
        except subprocess.TimeoutExpired:
            answer = {"ok": False, "error": "The renderer took too long and was stopped."}
        except Exception as problem:  # noqa: BLE001  the studio shows the customer what went wrong
            kind = type(problem)
            name = kind.__name__ if kind.__module__ == "builtins" else kind.__module__ + "." + kind.__name__
            answer = {"ok": False, "error": (str(problem) if kind is EngineError else "%s: %s" % (name, problem))[:1500]}
            if os.environ.get("RENDER_DEBUG"):
                traceback.print_exc()
        data = json.dumps(answer).encode()
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def log_message(self, *args):
        pass


if __name__ == "__main__":
    if ROLE not in TOOLS:
        sys.exit("unknown role " + ROLE)
    ThreadingHTTPServer(("127.0.0.1", PORT), Handler).serve_forever()
