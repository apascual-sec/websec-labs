"""The pages of Poste Restante: the frame they share and what each department shows."""
import html
import secrets
import time
import urllib.parse

DEPARTMENTS = [
    # (folder, name, what it is)
    ("letters", "Letters", "Poste restante: mail held at the counter until you call for it."),
    ("stamps", "Stamps", "This year's issues, and a book to keep them in."),
    ("parcels", "Parcels", "Where is my parcel?"),
    ("savings", "Savings", "The savings bank's rates, posted every Monday."),
    ("telegrams", "Telegrams", "Still sent, still delivered by bicycle."),
    ("pensions", "Pensions", "Paid at the counter on the first Tuesday."),
]


def e(text):
    return html.escape(str(text), quote=True)


NEW_COUNTER = [
    ("customs", "Customs", "Parcels from abroad, declared and released."),
    ("archive", "Archive", "Circulars and notices since 1987."),
    ("live", "Queue", "Which ticket is being served."),
]


def frame(title, main, here="", new=False):
    """The page frame. The new counter has departments of its own and says so in its name."""
    nav = "".join('<a href="/%s/"%s>%s</a>' % (folder, ' aria-current="page"' if folder == here else "", name)
                  for folder, name, _ in (NEW_COUNTER if new else DEPARTMENTS))
    brand = 'Poste Restante <small>the new counter</small>' if new else 'Poste Restante'
    foot = 'The new counter. Three departments have moved here so far.' if new else \
        'Combe Hollow sub-post office. Open nine to half past five, half day Wednesday. <a href="/about">How this counter works</a>'
    return ("""<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>%s · Poste Restante</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/site.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/"><span class="mark" aria-hidden="true"></span>%s</a>
  <nav>%s</nav>
</header>
<main>
%s
</main>
<footer class="foot"><p>%s</p></footer>
</body>
</html>
""" % (e(title), brand, nav, main, foot)).encode()


def html_reply(title, main, here="", status=200, headers=None, new=False):
    return status, [("Content-Type", "text/html; charset=utf-8"), ("Cache-Control", "no-store")] + (headers or []), frame(title, main, here, new)


def redirect(to, headers=None):
    return 303, [("Location", to)] + (headers or []), b""


def form(body):
    """The fields of a form body. A field sent twice keeps its first value."""
    fields = urllib.parse.parse_qs(body.decode("latin1"), keep_blank_values=True)
    return {name: values[0] for name, values in fields.items()}


def cookie(request, name):
    for pair in (request.header("cookie") or "").split(";"):
        key, _, value = pair.strip().partition("=")
        if key == name:
            return value
    return ""


def sheet(kicker, title, body, wide=False):
    return '<section class="sheet%s"><p class="kicker">%s</p><h1>%s</h1>%s</section>' % (" wide" if wide else "", e(kicker), e(title), body)


def back_office(name, note):
    return sheet("Back office · " + name, "Staff only", '<p class="lead">This page is not served at the counter.</p><p class="note">%s</p>' % note)


class Department:
    """One department: its pages and what it remembers. `settings` is what the lab told it."""

    def __init__(self, settings):
        self.settings = settings
        self.flags = settings["flags"]

    def answer(self, request):
        return None


class Letters(Department):
    """Poste restante. Customers rent a box and pin notes on the board in the porch."""

    def __init__(self, settings):
        super().__init__(settings)
        self.boxes = {settings["sessions"]["agnes"]: {"name": "Agnes Thorne", "number": 14,
                      "mail": ["A seed catalogue.", "A registered letter. The clerk hands it over against this code: " + self.flags["capture"]]}}
        self.next = 30
        self.notes = [("The verger", "Found: one bicycle clip, left-hand, by the pillar box."), ("Mrs Pell", "Wanted: jam jars, any number, before the fete.")]

    def answer(self, request):
        path, method = request.path, request.method
        holder = self.boxes.get(cookie(request, "pr_letters"))
        if path == "/letters/" and method in ("GET", "POST"):
            notes = "".join('<article class="pinned"><pre>%s</pre><p class="by">%s</p></article>' % (e(text), e(name)) for name, text in reversed(self.notes))
            mine = '<p class="small">You rent box %d. <a href="/letters/box">Open it.</a></p>' % holder["number"] if holder else \
                '<form method="post" action="/letters/rent" class="row"><label>Your name <input name="name" maxlength="40" required></label><button>Rent a box</button></form>'
            return html_reply("Letters", sheet("Letters", "Poste restante", """
<p class="lead">Mail addressed to you care of this office waits here until you call for it.</p>
%s
<h2>The board in the porch</h2>
<div class="board">%s</div>
<form method="post" action="/letters/notes" class="stack">
  <label>Your name <input name="name" maxlength="40" required></label>
  <label>Your notice <textarea name="text" rows="3" maxlength="2000" required></textarea></label>
  <button>Pin it up</button>
</form>""" % (mine, notes)), "letters")
        if path == "/letters/notes" and method == "POST":
            fields = form(request.body)
            if fields.get("text"):
                self.notes.append((fields.get("name", "")[:40] or "Somebody", fields["text"][:2000]))
                del self.notes[:-12]
            return redirect("/letters/")
        if path == "/letters/rent" and method == "POST":
            token = secrets.token_hex(16)
            self.next += 1
            self.boxes[token] = {"name": form(request.body).get("name", "")[:40] or "A customer", "number": self.next, "mail": []}
            return redirect("/letters/box", [("Set-Cookie", "pr_letters=%s; Path=/letters; HttpOnly; SameSite=Lax" % token)])
        if path == "/letters/box" and method == "GET":
            if not holder:
                return html_reply("Your box", sheet("Letters", "No box", '<p class="lead">Rent a box at the <a href="/letters/">letters counter</a> first.</p>'), "letters", 403)
            mail = "".join("<li>%s</li>" % e(item) for item in holder["mail"]) or "<li>Nothing has come for you yet.</li>"
            return html_reply("Your box", sheet("Letters · box %d" % holder["number"], holder["name"], '<ul class="mail">%s</ul>' % mail), "letters")
        if path == "/letters/admin" and method == "GET":
            return html_reply("Back office", back_office("Letters", "The key of the dead-letter cupboard hangs behind the scales. Its tag reads <code>%s</code>" % e(self.flags["clte"])), "letters")
        return None


class Stamps(Department):
    """Stamps, and the book collectors keep them in."""

    def __init__(self, settings):
        super().__init__(settings)
        self.books = {settings["sessions"]["bertrand"]: {"name": "Bertrand Voss",
                      "stamps": ["1d red, used", "Coronation set, mint", "The misprinted halfpenny. Insured, policy number " + self.flags["deliver"]]}}

    def answer(self, request):
        path, method = request.path, request.method
        holder = self.books.get(cookie(request, "pr_stamps"))
        if path == "/stamps/" and method in ("GET", "POST"):
            # the page still tells visitors which browser it was made for, and which one they came with
            browser = request.header("user-agent") or "nothing we recognise"
            mine = '<p class="small">Your <a href="/stamps/book">stamp book</a> is kept behind the counter.</p>' if holder else \
                '<form method="post" action="/stamps/start" class="row"><label>Your name <input name="name" maxlength="40" required></label><button>Start a stamp book</button></form>'
            return html_reply("Stamps", sheet("Stamps", "This year's issues", """
<table class="plain"><thead><tr><th>Issue</th><th>Value</th><th>In stock</th></tr></thead><tbody>
<tr><td>Hedgerow birds</td><td>1st class</td><td>Sheets of fifty</td></tr>
<tr><td>Combe Hollow viaduct, 150 years</td><td>2nd class</td><td>A few</td></tr>
<tr><td>Lifeboats</td><td>Large letter</td><td>Friday</td></tr>
</tbody></table>
%s
<p class="small">Best viewed with Netscape Navigator 4. You are using: %s</p>""" % (mine, browser)), "stamps")
        if path == "/stamps/start" and method == "POST":
            token = secrets.token_hex(16)
            self.books[token] = {"name": form(request.body).get("name", "")[:40] or "A collector", "stamps": []}
            return redirect("/stamps/book", [("Set-Cookie", "pr_stamps=%s; Path=/stamps; HttpOnly; SameSite=Lax" % token)])
        if path == "/stamps/book" and method == "GET":
            if not holder:
                return html_reply("Stamp book", sheet("Stamps", "No book", '<p class="lead">Start a book at the <a href="/stamps/">stamps counter</a> first.</p>'), "stamps", 403)
            stamps = "".join("<li>%s</li>" % e(item) for item in holder["stamps"]) or "<li>No stamps yet.</li>"
            return html_reply("Stamp book", sheet("Stamps · book", holder["name"], '<ul class="mail">%s</ul>' % stamps), "stamps")
        if path == "/stamps/admin" and method in ("GET", "POST"):
            if (request.header("host") or "") != "localhost":
                return html_reply("Back office", sheet("Back office · Stamps", "Not from here", '<p class="lead">The back office answers to requests made for <code>localhost</code>, from the machine itself.</p>'), "stamps", 401)
            return html_reply("Back office", back_office("Stamps", "The die for the cancelling stamp is in the top drawer. The drawer opens with <code>%s</code>" % e(self.flags["tecl"])), "stamps")
        return None


class Savings(Department):
    def answer(self, request):
        path, method = request.path, request.method
        if path == "/savings/" and method in ("GET", "POST"):
            return html_reply("Savings", sheet("Savings", "This week's rates", """
<table class="plain"><thead><tr><th>Account</th><th>Rate</th><th>Notice</th></tr></thead><tbody>
<tr><td>Ordinary</td><td>2.1%</td><td>None</td></tr>
<tr><td>Investment</td><td>3.4%</td><td>One month</td></tr>
<tr><td>Children's stamps card</td><td>A stamp a week</td><td>Until it is full</td></tr>
</tbody></table>
<p class="small">Rates are posted on Monday morning. Bring your book to the counter for anything else.</p>"""), "savings")
        if path == "/savings/admin" and method in ("GET", "POST"):
            return html_reply("Back office", back_office("Savings", "The night safe is emptied at eight. Its combination this month is <code>%s</code>" % e(self.flags["tete"])), "savings")
        return None


class Parcels(Department):
    def answer(self, request):
        path, method = request.path, request.method
        if path == "/parcels/" and method in ("GET", "POST"):
            return html_reply("Parcels", sheet("Parcels", "Where is my parcel?", """
<form method="post" action="/parcels/search" class="row">
  <label>Number on your card <input name="q" maxlength="400" required placeholder="CH 0421"></label>
  <button>Look for it</button>
</form>
<p class="small">Parcels are held for eighteen days and then go back.</p>"""), "parcels")
        if path == "/parcels/search" and method == "POST":
            asked = form(request.body).get("q", "")
            return html_reply("Parcels", sheet("Parcels", "Nothing under that number", '<p class="lead">We hold no parcel marked:</p><pre class="asked">%s</pre><p><a href="/parcels/">Try another</a></p>' % e(asked)), "parcels")
        if path == "/parcels/admin" and method in ("GET", "POST"):
            # the counter stamps every request it passes with who is asking. The first stamp counts
            stamp = request.header(self.settings["stamp"].lower())
            if stamp != "postmaster":
                said = "says <b>%s</b>" % e(stamp) if stamp is not None else "is missing"
                return html_reply("Back office", sheet("Back office · Parcels", "Not the postmaster", '<p class="lead">The cage opens for the postmaster. The counter stamps every request it passes through the hatch with who is asking, and the stamp on this one %s.</p>' % said), "parcels", 401)
            return html_reply("Back office", back_office("Parcels", "The cage where held parcels wait is padlocked. The padlock opens with <code>%s</code>" % e(self.flags["rewrite"])), "parcels")
        return None


class Telegrams(Department):
    def answer(self, request):
        path, method = request.path, request.method
        if path == "/telegrams/" and method in ("GET", "POST"):
            return html_reply("Telegrams", sheet("Telegrams", "Send a telegram", """
<p class="lead">Ninepence a word. The boy sets off as soon as the last word is in.</p>
<form method="post" action="/telegrams/send" class="stack">
  <label>To <input name="to" maxlength="60" required></label>
  <label>Message <textarea name="text" rows="2" maxlength="200" required></textarea></label>
  <button>Send it</button>
</form>
<p class="small">The wire is kept open while a telegram is being taken down, so the counter connects you to the telegraph room and stands aside. The telegraph room takes down whatever is on the wire and says goodbye after every answer.</p>"""), "telegrams")
        if path == "/telegrams/send" and method == "POST":
            fields = form(request.body)
            words = len(fields.get("text", "").split())
            return html_reply("Telegrams", sheet("Telegrams", "Sent", '<p class="lead">%d words to %s: %s.</p><p><a href="/telegrams/">Another</a></p>' % (words, e(fields.get("to", "")), e("%d pence" % (words * 9)))), "telegrams")
        if path == "/telegrams/admin" and method in ("GET", "POST"):
            return html_reply("Back office", back_office("Telegraph room", "Today's cipher for money orders by wire is <code>%s</code>" % e(self.flags["tunnel"])), "telegrams")
        return None


class Customs(Department):
    """Behind the new counter. Parcels from abroad are declared here and wait to be released."""

    def __init__(self, settings):
        super().__init__(settings)
        self.parcels = {}

    def answer(self, request):
        path, method = request.path, request.method
        if path == "/customs/" and method == "GET":
            return html_reply("Customs", sheet("Customs", "A parcel from abroad", """
<p class="lead">Declare what is in it. It is held until the customs officer releases it.</p>
<form method="post" action="/customs/declare" class="stack">
  <label>Contents <input name="contents" maxlength="80" required></label>
  <button>Declare it</button>
</form>"""), "customs", new=True)
        if path == "/customs/declare" and method == "POST":
            number = "CH" + secrets.token_hex(4).upper()
            self.parcels[number] = {"contents": form(request.body).get("contents", "")[:80] or "Unstated", "released": False, "at": time.time()}
            if len(self.parcels) > 200:
                del self.parcels[min(self.parcels, key=lambda each: self.parcels[each]["at"])]
            return redirect("/customs/parcel/" + number)
        if path.startswith("/customs/parcel/") and method == "GET":
            parcel = self.parcels.get(path[16:])
            if not parcel:
                return html_reply("Customs", sheet("Customs", "No such parcel", '<p class="lead">Nothing is held under that number.</p>'), "customs", 404, new=True)
            state = 'Released. Collect it at the counter with this code: <code>%s</code>' % e(self.flags["split"]) if parcel["released"] else "Held. The customs officer has not released it."
            return html_reply("Customs", sheet("Customs · parcel " + path[16:], parcel["contents"], '<p class="note">%s</p>' % state), "customs", new=True)
        if path == "/customs/admin/release" and method == "POST":
            # the officer's desk is inside the building: the counter in front says where a request came from
            if (request.header("x-real-ip") or "") != "127.0.0.1":
                return html_reply("Customs", sheet("Customs · officer's desk", "Not from this building", '<p class="lead">Releases are made from the officer\'s desk.</p>'), "customs", 403, new=True)
            parcel = self.parcels.get(form(request.body).get("parcel", ""))
            if not parcel:
                return html_reply("Customs", sheet("Customs · officer's desk", "No such parcel", ""), "customs", 404, new=True)
            parcel["released"] = True
            return html_reply("Customs", sheet("Customs · officer's desk", "Released", ""), "customs", new=True)
        return None


def not_found(here="", new=False):
    return html_reply("Not found", sheet("404", "Not at this counter", '<p class="lead">There is no such page here.</p>'), here, 404, new=new)
