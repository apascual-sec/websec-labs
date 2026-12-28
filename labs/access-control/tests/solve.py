#!/usr/bin/env python3
"""Solves every challenge of the access control lab the intended way, over HTTP only.

    python3 labs/access-control/tests/solve.py                  # all ten
    python3 labs/access-control/tests/solve.py rewrite office   # only these

It is the lab's regression test and, read top to bottom, a compact walkthrough. Spoilers.
"""
import os
import re
import secrets
import sys
import time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "..", "tests"))
from labkit import Client, FLAG_RE  # noqa: E402

LAB = "access-control"
APP = os.environ.get("BAC_APP_URL", "http://127.0.0.1:8180")
URLS = [APP]

web = Client(APP)
ME = {}


def need(condition, message):
    if not condition:
        raise AssertionError(message)


def join(client):
    """Puts a new volunteer on the sheet and returns the username and the session cookie."""
    username = "solver_" + secrets.token_hex(4)
    reply = client.post("/join", {"name": "Solver Test", "username": username, "password": secrets.token_hex(8)})
    need(reply.url.endswith("/callboard"), "joining should end on the callboard, not on %s" % reply.url)
    return username, next(c.value for c in client.jar if c.name == "cs_session")


def account():
    if not ME:
        ME["username"], ME["session"] = join(web)
    return ME


def only_flag(reply, what):
    found = set(FLAG_RE.findall(reply.text))
    need(len(found) == 1, "%s: expected one flag, found %d (HTTP %d)" % (what, len(found), reply.status))
    return found.pop()


# 1 ---------------------------------------------------------------------------------------
def panel():
    """robots.txt names a page nobody links to, and the page asks nobody who they are."""
    guest = Client(APP)
    hidden = re.search(r"Disallow: (/backstage/\S+)", guest.get("/robots.txt").text)
    need(hidden, "robots.txt should name the office admin page")
    return only_flag(guest.get(hidden.group(1)), "office admin")


# 2 ---------------------------------------------------------------------------------------
def cookie():
    """The rota desk believes the role written in a cookie."""
    me = account()
    refused = web.get("/rota/manage")
    need(refused.status == 403 and "badge says: volunteer" in refused.text, "the rota desk should refuse a volunteer's badge")
    return only_flag(web.get("/rota/manage", headers={"Cookie": "cs_session=%s; cs_role=manager" % me["session"]}), "rota desk")


# 3 ---------------------------------------------------------------------------------------
def clearance():
    """The profile API saves every field it is sent, except four. Clearance is not one of the four."""
    account()
    need(web.get("/props").status == 403, "the props store should need clearance 3")
    saved = web.request("PATCH", "/api/me", json_body={"phone": "07700 900123", "role": "director", "clearance": 3}).json()
    need(saved["role"] == "volunteer", "the role must not be writable through the profile")
    need(saved["clearance"] == 3, "clearance should have been saved")
    return only_flag(web.get("/props"), "props store")


# 4 ---------------------------------------------------------------------------------------
def redirect():
    """Payroll sends everyone else to the login page, and sends the page along with the redirect."""
    reply = Client(APP, follow=False).get("/payroll")
    need(reply.status == 302 and reply.headers.get("Location", "").startswith("/login"), "payroll should redirect to the login page")
    return only_flag(reply, "payroll")


# 5 ---------------------------------------------------------------------------------------
def verb():
    """The override code is guarded on POST, because the button posts. GET was never considered."""
    account()
    need(web.post("/lighting/override").status == 403, "POST should be refused to a volunteer")
    return only_flag(web.get("/lighting/override"), "lighting override")


# 6 ---------------------------------------------------------------------------------------
def network():
    """The till trusts X-Forwarded-For to say where the request comes from."""
    account()
    refused = web.get("/boxoffice/till")
    need(refused.status == 403 and "10.13.0.0/24" in refused.text, "the till should name the network it wants")
    need(web.get("/boxoffice/till", headers={"X-Forwarded-For": "127.0.0.1"}).status == 403, "loopback is not the box office")
    return only_flag(web.get("/boxoffice/till", headers={"X-Forwarded-For": "10.13.0.7"}), "till")


# 7 ---------------------------------------------------------------------------------------
def rewrite():
    """The gateway blocks the path it sees. The portal behind it routes on X-Original-URL."""
    account()
    blocked = web.get("/vault/contracts")
    need(blocked.status == 403 and "lantern-gateway" in blocked.text, "the gateway should block /vault")
    need("X-Original-URL" in web.get("/callboard").headers.get("Vary", ""), "the portal should hint at the header it honours")
    return only_flag(web.get("/", headers={"X-Original-URL": "/vault/contracts"}), "contracts")


# 8 ---------------------------------------------------------------------------------------
def promote():
    """Screens one and two check the stage manager. Screen three only checks where you came from."""
    me = account()
    need(web.get("/greenroom").status == 403, "the green room should be closed to volunteers")
    need(web.get("/crew/promote").status == 403 and web.get("/crew/promote/confirm").status == 403, "the first two screens are for stage managers")
    form = {"username": me["username"], "role": "crew"}
    need(web.post("/crew/promote/done", form).status == 403, "the last screen should want to be reached from the confirmation")
    referer = {"Referer": APP + "/crew/promote/confirm"}
    need(web.post("/crew/promote/done", dict(form, role="manager"), headers=referer).status == 422, "only crew can be granted here")
    need(web.post("/crew/promote/done", form, headers=referer).status == 200, "the promotion should go through")
    return only_flag(web.get("/greenroom"), "green room")


# 9 ---------------------------------------------------------------------------------------
def oldapi():
    """Version 2 of the members API checks the role. Version 1 is still there and never did."""
    account()
    need(web.get("/api/v2/members").status == 403, "v2 should be for stage managers")
    old = web.get("/api/v1/members")
    ME["director"] = next(m["username"] for m in old.json()["members"] if m["role"] == "director")
    return only_flag(old, "members v1")


# 10 --------------------------------------------------------------------------------------
def office():
    """The office believes X-Forwarded-User. The gateway removes that exact name, and the office reads names the CGI way."""
    account()
    if "director" not in ME:
        oldapi()
    need(web.get("/office/season").status == 401, "the office should want single sign-on")
    need(web.get("/office/season", headers={"X-Forwarded-User": ME["director"]}).status == 401, "the gateway should drop the header")
    need(web.get("/office/season", headers={"X_Forwarded_User": ME["username"]}).status == 403, "a volunteer is not a director")
    return only_flag(web.get("/office/season", headers={"X_Forwarded_User": ME["director"]}), "directors' office")


CHALLENGES = [
    ("panel", panel), ("cookie", cookie), ("clearance", clearance), ("redirect", redirect), ("verb", verb),
    ("network", network), ("rewrite", rewrite), ("promote", promote), ("oldapi", oldapi), ("office", office),
]


# What must NOT work: one bug must not open another challenge's door.
def isolation():
    problems = []
    fresh = Client(APP)
    username, session = join(fresh)
    guest = Client(APP)
    for path in ("/rota/manage", "/props", "/greenroom", "/boxoffice/till", "/lighting/override", "/api/v1/members"):
        reply = guest.get(path, headers={"X-Forwarded-For": "10.13.0.7", "Cookie": "cs_role=director"})
        if FLAG_RE.search(reply.text):
            problems.append("%s gives a flag without signing in" % path)
    if FLAG_RE.search(guest.get("/", headers={"X-Original-URL": "/vault/contracts"}).text):
        problems.append("the vault opens without signing in")
    everything = {"X-Forwarded-For": "10.13.0.7", "Cookie": "cs_session=%s; cs_role=director" % session, "X-Forwarded-User": "mbeaumont"}
    for path in ("/props", "/greenroom", "/office/season", "/crew/promote", "/api/v2/members"):
        reply = fresh.get(path, headers=everything)
        if reply.status not in (401, 403) or FLAG_RE.search(reply.text):
            problems.append("%s opens to a volunteer with a forged badge and address (HTTP %d)" % (path, reply.status))
    for path in ("/props", "/greenroom", "/rota/manage", "/boxoffice/till", "/office/season"):
        reply = fresh.get("/", headers={"X-Original-URL": path})
        if reply.status not in (401, 403) or FLAG_RE.search(reply.text):
            problems.append("X-Original-URL opens %s (HTTP %d)" % (path, reply.status))
    if fresh.request("PATCH", "/api/me", json_body={"role": "manager", "username": "x", "id": 1}).json()["role"] != "volunteer":
        problems.append("the role can be changed through the profile")
    if fresh.post("/lighting/override").status != 403:
        problems.append("a volunteer can POST for the override code")
    return problems


def solve_all(only=None):
    """Returns (challenge, flag, seconds, error) rows, plus one row per isolation problem."""
    results = []
    for slug, solver in CHALLENGES:
        if only and slug not in only:
            continue
        started = time.monotonic()
        try:
            flag = solver()
            error = None if flag and FLAG_RE.fullmatch(flag) else "no flag came back"
        except Exception as problem:  # noqa: BLE001
            flag, error = None, "%s: %s" % (type(problem).__name__, problem)
        results.append((slug, flag, time.monotonic() - started, error))
    if not only:
        try:
            problems = isolation()
        except Exception as problem:  # noqa: BLE001
            problems = ["%s: %s" % (type(problem).__name__, problem)]
        results += [("isolation", None, 0.0, problem) for problem in problems]
    return results


if __name__ == "__main__":
    failed = 0
    for slug, flag, seconds, error in solve_all(set(sys.argv[1:])):
        if error:
            failed += 1
        print("%-4s %-14s %5.1fs  %s" % ("FAIL" if error else "ok", slug, seconds, error or flag or ""))
    sys.exit(1 if failed else 0)
