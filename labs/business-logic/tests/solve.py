#!/usr/bin/env python3
"""Solves every challenge of the business logic lab the intended way, over HTTP only.

    python3 labs/business-logic/tests/solve.py                  # all ten
    python3 labs/business-logic/tests/solve.py voucher basket   # only these

It is the lab's regression test and, read top to bottom, a compact walkthrough. Spoilers.
"""
import os
import re
import secrets
import sys
import threading
import time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "..", "tests"))
from labkit import Client, FLAG_RE  # noqa: E402

LAB = "business-logic"
APP = os.environ.get("LOGIC_APP_URL", "http://127.0.0.1:8230")
URLS = [APP]

web = Client(APP)
ME = {}


def need(condition, message):
    if not condition:
        raise AssertionError(message)


def account():
    if not ME:
        ME["username"] = "solver_" + secrets.token_hex(4)
        web.post("/join", {"username": ME["username"], "password": secrets.token_hex(8)})
        ME["cookie"] = "sm_session=" + next(c.value for c in web.jar if c.name == "sm_session")
        need("Sign out" in web.get("/").text, "joining should sign us in")
    return ME


def tokens(stall):
    """How many cents we have at a stall, read from its page."""
    return round(float(re.search(r'class="purse">(-?[0-9.,]+)<', web.get("/stall/" + stall).text).group(1).replace(",", "")) * 100)


def fresh(stall):
    account()
    web.post("/stall/%s/reset" % stall)
    need(tokens(stall) == 1000, "%s: a fresh start should be 10.00 tokens" % stall)


def add(stall, sku, qty=1):
    return web.post("/stall/%s/basket" % stall, {"sku": sku, "qty": qty})


def prize(reply, stall):
    found = set(FLAG_RE.findall(reply.text))
    need(len(found) == 1, "%s: no note from the stallholder (HTTP %d, %s)" % (stall, reply.status, reply.url))
    return found.pop()


def order_number(reply):
    return int(re.search(r"order[=/](\d+)", reply.url).group(1))


# 1 ---------------------------------------------------------------------------------------
def price():
    """The price is a hidden field of the form, and the till believes it."""
    fresh("price")
    need(web.post("/stall/price/buy", {"sku": "heather", "qty": 1, "price": 4500}).status == 402, "the special should be out of reach at its real price")
    return prize(web.post("/stall/price/buy", {"sku": "heather", "qty": 1, "price": 1}), "price")


# 2 ---------------------------------------------------------------------------------------
def quantity():
    """A negative quantity is a discount: fifty bunches of carrots handed back pay for a truffle."""
    fresh("quantity")
    add("quantity", "truffle", 1)
    add("quantity", "carrot", -50)
    return prize(web.post("/stall/quantity/checkout"), "quantity")


# 3 ---------------------------------------------------------------------------------------
def coupon():
    """A coupon cannot be used twice running. Twice with another one in between is fine."""
    fresh("coupon")
    add("coupon", "stilton")
    need(web.post("/stall/coupon/coupon", {"code": "WELCOME5"}).status == 200, "the first coupon should apply")
    need(web.post("/stall/coupon/coupon", {"code": "WELCOME5"}).status == 422, "the same coupon twice running should be refused")
    for _ in range(5):
        web.post("/stall/coupon/coupon", {"code": "SATURDAY3"})
        web.post("/stall/coupon/coupon", {"code": "WELCOME5"})
    return prize(web.post("/stall/coupon/checkout"), "coupon")


# 4 ---------------------------------------------------------------------------------------
def rounding():
    """One gram of tea costs 0.4 of a cent, which rounds to nothing. Returning it pays a whole cent."""
    fresh("rounding")
    for _ in range(100):
        web.post("/stall/rounding/tea", {"grams": 1})
    need(tokens("rounding") == 1000, "a hundred single grams should have cost nothing")
    for _ in range(100):
        web.post("/stall/rounding/return", {"grams": 1})
    need(tokens("rounding") == 1100, "a hundred single returns should have paid a cent each")
    return prize(web.post("/stall/rounding/buy", {"sku": "saffron", "qty": 1}), "rounding")


# 5 ---------------------------------------------------------------------------------------
def giftcard():
    """The coupon takes 30% off gift cards too: 7.00 buys 10.00, as often as you like."""
    fresh("giftcard")
    while tokens("giftcard") < 2100:
        cards = tokens("giftcard") // 700
        add("giftcard", "card", cards)
        web.post("/stall/giftcard/coupon", {"code": "LOAF30"})
        receipt = web.post("/stall/giftcard/checkout").text
        codes = re.findall(r"RISE-[0-9A-F]{8}", receipt)
        need(len(codes) == cards, "the receipt should list one code per card")
        for code in codes:
            web.post("/stall/giftcard/redeem", {"code": code})
        need(web.post("/stall/giftcard/redeem", {"code": codes[0]}).status == 422, "a gift card should work once")
    add("giftcard", "cake")
    web.post("/stall/giftcard/coupon", {"code": "LOAF30"})
    return prize(web.post("/stall/giftcard/checkout"), "giftcard")


# 6 ---------------------------------------------------------------------------------------
def workflow():
    """Till, then hatch. The hatch never asks whether you went to the till."""
    fresh("workflow")
    add("workflow", "lobster")
    number = order_number(web.post("/stall/workflow/checkout"))
    need(web.post("/stall/workflow/pay", {"order": number}).status == 402, "the till should refuse: not enough tokens")
    need(not FLAG_RE.search(web.get("/order/%d" % number).text), "an unpaid order should not carry the note")
    return prize(web.get("/stall/workflow/confirm", {"order": number}), "workflow")


# 7 ---------------------------------------------------------------------------------------
def callback():
    """MarketPay tells the stall that an order is paid. So can anybody else."""
    fresh("callback")
    add("callback", "rib")
    page = web.post("/stall/callback/checkout")
    number = order_number(page)
    notify = re.search(r'name="notify_url" value="([^"]+)"', page.text).group(1)
    need(web.post("/marketpay/pay", {"order": number}).status == 402, "MarketPay should decline")
    need(Client(APP).post(notify, {"order": number, "status": "paid"}).json()["received"], "the stall should take the notification")
    return prize(web.get("/order/%d" % number), "callback")


def together(requests, delay=0.0):
    """Sends several requests at once, each on its own connection, with our session."""
    def send(method, path, data):
        Client(APP).request(method, path, data=data, headers={"Cookie": ME["cookie"]})

    threads = []
    for index, (method, path, data) in enumerate(requests):
        thread = threading.Thread(target=send, args=(method, path, data))
        threads.append(thread)
        thread.start()
        if delay and index == 0:
            time.sleep(delay)
    for thread in threads:
        thread.join()


# 8 ---------------------------------------------------------------------------------------
def voucher():
    """One stamp per customer, checked first and recorded afterwards: twelve at once all pass the check."""
    for _ in range(3):
        fresh("voucher")
        together([("POST", "/stall/voucher/redeem", {})] * 12)
        if tokens("voucher") >= 1900:
            break
    need(tokens("voucher") >= 1900, "the race should have stamped the card more than once")
    need(web.post("/stall/voucher/redeem").status == 422, "afterwards the stamp should be spent")
    return prize(web.post("/stall/voucher/buy", {"sku": "geisha", "qty": 1}), "voucher")


# 9 ---------------------------------------------------------------------------------------
def basket():
    """Paid for tulips, wrapped whatever is in the basket half a second later: add the arch in between."""
    for _ in range(3):
        fresh("basket")
        add("basket", "tulips")
        together([("POST", "/stall/basket/checkout", {}), ("POST", "/stall/basket/basket", {"sku": "arch", "qty": 1})], delay=0.25)
        orders = web.get("/orders").text
        latest = re.search(r'href="/order/(\d+)"', orders)
        reply = web.get("/order/" + latest.group(1))
        if FLAG_RE.search(reply.text):
            need("Paid <strong>6.00</strong>" in reply.text, "only the tulips should have been paid for")
            return prize(reply, "basket")
    raise AssertionError("the arch never made it into the paid order")


# 10 --------------------------------------------------------------------------------------
def loyalty():
    """Stamps are earned on a purchase and kept after its refund: buy, return, convert, repeat."""
    fresh("loyalty")
    need(web.post("/stall/loyalty/buy", {"sku": "magnum", "qty": 1}).status == 402, "the magnum should be out of reach")
    while tokens("loyalty") < 1600:
        number = order_number(web.post("/stall/loyalty/buy", {"sku": "red", "qty": tokens("loyalty") // 1000}))
        web.post("/stall/loyalty/refund", {"order": number})
        need(web.post("/stall/loyalty/refund", {"order": number}).status == 422, "an order should be refunded once")
        web.post("/stall/loyalty/convert")
    return prize(web.post("/stall/loyalty/buy", {"sku": "magnum", "qty": 1}), "loyalty")


CHALLENGES = [
    ("price", price), ("quantity", quantity), ("coupon", coupon), ("rounding", rounding), ("giftcard", giftcard),
    ("workflow", workflow), ("callback", callback), ("voucher", voucher), ("basket", basket), ("loyalty", loyalty),
]


# What must NOT work: the trick of one stall at another.
def isolation():
    account()
    problems = []
    for stall in ("coupon", "giftcard", "workflow", "callback", "basket"):
        web.post("/stall/%s/reset" % stall)
        if add(stall, list_first(stall), -3).status != 422:
            problems.append("%s takes a negative quantity" % stall)
    for stall, sku in (("voucher", "geisha"), ("loyalty", "magnum"), ("rounding", "saffron")):
        web.post("/stall/%s/reset" % stall)
        if web.post("/stall/%s/buy" % stall, {"sku": sku, "qty": 1, "price": 1}).status != 402:
            problems.append("%s believes a price sent by the customer" % stall)
    web.post("/stall/workflow/reset")
    add("workflow", "lobster")
    number = order_number(web.post("/stall/workflow/checkout"))
    Client(APP).post("/stall/callback/ipn", {"order": number, "status": "paid"})
    if FLAG_RE.search(web.get("/order/%d" % number).text):
        problems.append("MarketPay's notification marks a fishmonger's order as paid")
    stranger = Client(APP)
    stranger.post("/join", {"username": "other_" + secrets.token_hex(4), "password": secrets.token_hex(8)})
    if stranger.get("/stall/workflow/confirm", {"order": number}).status != 404 or stranger.get("/order/%d" % number).status != 404:
        problems.append("another customer can open or confirm our order")
    if web.post("/stall/giftcard/coupon", {"code": "WELCOME5"}).status != 422 or web.post("/stall/coupon/coupon", {"code": "LOAF30"}).status != 422:
        problems.append("a coupon works at the wrong stall")
    web.post("/stall/workflow/reset")
    return problems


def list_first(stall):
    return re.search(r'name="sku" value="([a-z]+)"', web.get("/stall/" + stall).text).group(1)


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
