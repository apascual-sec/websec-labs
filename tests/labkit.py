"""Small HTTP helpers shared by the lab solvers. Standard library only."""
import http.cookiejar
import json
import re
import time
import urllib.error
import urllib.parse
import urllib.request

FLAG_RE = re.compile(r"FLAG\{[A-Za-z0-9_.\-]{1,60}\}")


class Reply:
    def __init__(self, status, text, seconds, headers, url):
        self.status = status
        self.text = text
        self.seconds = seconds
        self.headers = headers
        self.url = url

    def json(self):
        return json.loads(self.text)

    def flag(self):
        found = FLAG_RE.search(self.text)
        return found.group(0) if found else None


class _NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Client:
    """One browser-like session against one base URL: keeps cookies, follows redirects."""

    def __init__(self, base, agent="Mozilla/5.0 (X11; Linux x86_64) websec-labs-solver", follow=True):
        self.base = base.rstrip("/")
        self.agent = agent
        self.jar = http.cookiejar.CookieJar()
        handlers = [urllib.request.HTTPCookieProcessor(self.jar)]
        if not follow:
            handlers.append(_NoRedirect())
        self.opener = urllib.request.build_opener(*handlers)

    def request(self, method, path, params=None, data=None, json_body=None, headers=None, timeout=40):
        url = path if path.startswith("http") else self.base + path
        if params:
            url += ("&" if "?" in url else "?") + urllib.parse.urlencode(params, quote_via=urllib.parse.quote)
        body = None
        send = {"User-Agent": self.agent}
        if json_body is not None:
            body = json.dumps(json_body).encode()
            send["Content-Type"] = "application/json"
        elif data is not None:
            body = data if isinstance(data, bytes) else urllib.parse.urlencode(data).encode()
            send.setdefault("Content-Type", "application/x-www-form-urlencoded")
        send.update(headers or {})
        req = urllib.request.Request(url, data=body, headers=send, method=method)
        start = time.monotonic()
        try:
            with self.opener.open(req, timeout=timeout) as res:
                raw, status, got, final = res.read(), res.status, res.headers, res.geturl()
        except urllib.error.HTTPError as err:
            raw, status, got, final = err.read(), err.code, err.headers, url
        return Reply(status, raw.decode("utf-8", "replace"), time.monotonic() - start, got, final)

    def get(self, path, params=None, **kw):
        return self.request("GET", path, params=params, **kw)

    def post(self, path, data=None, **kw):
        return self.request("POST", path, data=data if data is not None else {}, **kw)


def wait_until_up(url, seconds=90):
    """Poll a URL until it answers with anything below 500."""
    deadline = time.monotonic() + seconds
    last = "no answer"
    while time.monotonic() < deadline:
        try:
            reply = Client(url).get("/", timeout=5)
            if reply.status < 500:
                return True
            last = "HTTP %d" % reply.status
        except Exception as err:  # connection refused while the container starts
            last = str(err)
        time.sleep(1.5)
    raise RuntimeError("%s is not up: %s" % (url, last))


def binary_search_text(ask, length, low=32, high=126):
    """Recover a string one character at a time. ask(position, threshold) must answer whether
    the character code at that 1-based position is greater than the threshold."""
    out = ""
    for pos in range(1, length + 1):
        lo, hi = low, high
        while lo < hi:
            mid = (lo + hi) // 2
            if ask(pos, mid):
                lo = mid + 1
            else:
                hi = mid
        out += chr(lo)
    return out


def binary_search_number(ask, low=0, high=128):
    """Smallest n for which ask(n) ("is the value greater than n?") is false."""
    lo, hi = low, high
    while lo < hi:
        mid = (lo + hi) // 2
        if ask(mid):
            lo = mid + 1
        else:
            hi = mid
    return lo
