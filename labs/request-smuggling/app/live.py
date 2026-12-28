"""The queue display behind the new counter: which ticket is being served. An ASGI application,
run by hypercorn, which speaks HTTP/2 to anybody who asks for it properly."""
import json
import time

import pages

with open("/etc/websec/poste.json", encoding="utf-8") as source:
    SETTINGS = json.load(source)


async def app(scope, receive, send):
    if scope["type"] != "http":
        return
    path = scope["path"]
    serving = 40 + int(time.time() / 90) % 50
    if path == "/live/":
        status, headers, body = pages.html_reply("Queue", pages.sheet("Queue", "Now serving %d" % serving, """
<p class="lead">Take a ticket from the machine by the door. The display in the hall shows this page.</p>
<p class="small">The display keeps a connection open to this page, so the new counter passes on whatever a browser asks to switch to.</p>"""), "live", new=True)
    elif path == "/live/admin":
        status, headers, body = pages.html_reply("Queue", pages.back_office("Queue display", "The ticket machine is refilled from the cupboard marked <code>%s</code>" % pages.e(SETTINGS["flags"]["h2c"])), "live", new=True)
    else:
        status, headers, body = pages.not_found("live", new=True)
    await send({"type": "http.response.start", "status": status,
                "headers": [(name.lower().encode(), value.encode()) for name, value in headers] + [(b"content-length", str(len(body)).encode())]})
    await send({"type": "http.response.body", "body": body})
