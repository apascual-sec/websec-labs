#!/usr/bin/env python3
"""The other person in the room.

Client-side bugs need somebody else's browser. This daemon is that somebody: it takes visit jobs
from a spool directory and plays each one in a fresh headless Chromium, with the cookies the lab
hands it. One job at a time, a new browser profile for every job.

A job is a JSON file written by the lab (see queue.php):

    {"id": "...", "label": "xss/search", "timeout": 25,
     "cookies": [{"name": "sid", "value": "...", "url": "http://127.0.0.1:8120", "httpOnly": true}],
     "steps": [["goto", "http://127.0.0.1:8120/inbox"], ["wait", 2], ["click", "a.website"]]}

Steps: goto <url> · wait <seconds> · click <css selector> · tap <x> <y> · type <css selector> <text>
       · eval <js>

Chromium is driven over the DevTools pipe (file descriptors 3 and 4), so no debugging port is
ever opened inside the container. Standard library only.
"""
import fcntl
import json
import os
import select
import shutil
import signal
import subprocess
import sys
import tempfile
import time

SPOOL = os.environ.get("VICTIM_SPOOL", "/var/spool/websec-victim")
DONE = os.path.join(SPOOL, "done")
KEEP_RESULTS = 200
CHROME_FLAGS = [
    "--headless=new", "--no-sandbox", "--disable-gpu", "--disable-dev-shm-usage",
    "--no-first-run", "--no-default-browser-check", "--disable-extensions", "--disable-sync",
    "--disable-background-networking", "--disable-component-update", "--disable-default-apps",
    "--disable-breakpad", "--disable-crash-reporter", "--mute-audio", "--hide-scrollbars",
    "--password-store=basic", "--use-mock-keychain", "--window-size=1280,900",
    "--disable-features=Translate,MediaRouter,OptimizationHints,AutofillServerCommunication,TrackingProtection3pcd",
    "--remote-debugging-pipe",
]


def log(*parts):
    print(time.strftime("%H:%M:%S"), *parts, flush=True)


def find_chrome():
    wanted = os.environ.get("CHROME_BIN")
    names = [wanted] if wanted else []
    names += ["/usr/bin/chromium", "/usr/bin/chromium-browser", "/usr/bin/google-chrome"]
    for name in names:
        if name and os.path.exists(name):
            return name
    raise SystemExit("no Chromium found; set CHROME_BIN")


class Browser:
    """A Chromium process and the DevTools conversation with it."""

    def __init__(self, chrome, profile):
        to_chrome_r, self.tx = os.pipe()
        self.rx, from_chrome_w = os.pipe()

        def wire():
            # Chromium reads commands on fd 3 and answers on fd 4. Park both ends above 9 first,
            # so that moving one onto 3 or 4 can never overwrite the other.
            a = fcntl.fcntl(to_chrome_r, fcntl.F_DUPFD, 10)
            b = fcntl.fcntl(from_chrome_w, fcntl.F_DUPFD, 10)
            os.dup2(a, 3)
            os.dup2(b, 4)

        self.proc = subprocess.Popen(
            [chrome, *CHROME_FLAGS, "--user-data-dir=" + profile, "about:blank"],
            preexec_fn=wire, pass_fds=(3, 4), stdin=subprocess.DEVNULL,
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True)
        os.close(to_chrome_r)
        os.close(from_chrome_w)
        self.buffer = b""
        self.next_id = 0
        self.events = []
        self.session = None

    # -- wire format: JSON messages separated by a NUL byte ---------------------------------
    def _read(self, deadline):
        while b"\0" not in self.buffer:
            left = deadline - time.monotonic()
            if left <= 0:
                return None
            ready, _, _ = select.select([self.rx], [], [], left)
            if not ready:
                return None
            chunk = os.read(self.rx, 1 << 16)
            if not chunk:
                raise ConnectionError("Chromium closed the pipe")
            self.buffer += chunk
        raw, self.buffer = self.buffer.split(b"\0", 1)
        return json.loads(raw)

    def call(self, method, params=None, timeout=10.0, session=True):
        self.next_id += 1
        message = {"id": self.next_id, "method": method, "params": params or {}}
        if session and self.session:
            message["sessionId"] = self.session
        os.write(self.tx, json.dumps(message).encode() + b"\0")
        deadline = time.monotonic() + timeout
        while True:
            reply = self._read(deadline)
            if reply is None:
                raise TimeoutError(method)
            if reply.get("id") == self.next_id:
                if "error" in reply:
                    raise RuntimeError("%s: %s" % (method, reply["error"].get("message")))
                return reply.get("result", {})
            self._event(reply)

    def _event(self, message):
        method = message.get("method")
        if method == "Page.javascriptDialogOpening":
            # alert(), confirm() and prompt() would freeze the page: answer them and move on
            self.next_id += 1
            answer = {"id": self.next_id, "method": "Page.handleJavaScriptDialog",
                      "params": {"accept": True}, "sessionId": message.get("sessionId")}
            os.write(self.tx, json.dumps(answer).encode() + b"\0")
        elif method:
            self.events.append(method)

    def idle(self, seconds, until=None):
        """Let the page run. Stops early when the event named in `until` arrives."""
        self.events.clear()
        deadline = time.monotonic() + seconds
        while time.monotonic() < deadline:
            message = self._read(min(deadline, time.monotonic() + 0.25))
            if message is not None:
                self._event(message)
            if until and until in self.events:
                return True
        return False

    # -- what a visitor does ----------------------------------------------------------------
    def open_tab(self):
        target = self.call("Target.createTarget", {"url": "about:blank"}, session=False)
        attached = self.call("Target.attachToTarget",
                             {"targetId": target["targetId"], "flatten": True}, session=False)
        self.session = attached["sessionId"]
        self.call("Page.enable")
        self.call("Network.enable")
        # a real visitor is looking at the tab: without this, autofocus and focus events never fire
        self.call("Emulation.setFocusEmulationEnabled", {"enabled": True})

    def set_cookie(self, cookie):
        allowed = ("name", "value", "url", "domain", "path", "httpOnly", "secure", "sameSite")
        self.call("Network.setCookie", {k: v for k, v in cookie.items() if k in allowed})

    def goto(self, url):
        self.events.clear()
        self.call("Page.navigate", {"url": url}, timeout=15)
        self.idle(10, until="Page.loadEventFired")

    def evaluate(self, expression):
        result = self.call("Runtime.evaluate", {"expression": expression, "returnByValue": True,
                                                "awaitPromise": False, "userGesture": True})
        return result.get("result", {}).get("value")

    def click(self, selector):
        box = self.evaluate(
            "(()=>{const e=document.querySelector(%s);if(!e)return null;"
            "e.scrollIntoView({block:'center'});"
            # the first line box: the middle of a link that wraps can be outside the link
            "const r=e.getClientRects()[0]||e.getBoundingClientRect();"
            "return [r.left+r.width/2,r.top+r.height/2]})()" % json.dumps(selector))
        if not box:
            return False
        self.tap(box[0], box[1])
        return True

    def tap(self, x, y):
        for kind in ("mousePressed", "mouseReleased"):
            self.call("Input.dispatchMouseEvent", {"type": kind, "x": x, "y": y,
                                                   "button": "left", "clickCount": 1})

    def type(self, selector, text):
        if self.click(selector):
            self.call("Input.insertText", {"text": text})

    def close(self):
        try:
            self.call("Browser.close", timeout=3, session=False)
        except Exception:
            pass
        try:
            self.proc.wait(timeout=5)
        except subprocess.TimeoutExpired:
            pass
        try:
            os.killpg(self.proc.pid, signal.SIGKILL)
        except ProcessLookupError:
            pass
        for fd in (self.tx, self.rx):
            try:
                os.close(fd)
            except OSError:
                pass


# The victims browse the way most people still do: third-party cookies allowed. Without this a
# Chromium build may block them, and attacks that need a cookie on a cross-site subrequest
# (reading through CORS, including a script) would fail for reasons that have nothing to do
# with the lab. /etc/chromium/policies says the same thing; this covers builds that ignore it.
PREFERENCES = {"profile": {"cookie_controls_mode": 0, "block_third_party_cookies": False}}


def play(job, chrome):
    profile = tempfile.mkdtemp(prefix="victim-")
    os.makedirs(os.path.join(profile, "Default"))
    with open(os.path.join(profile, "Default", "Preferences"), "w") as handle:
        json.dump(PREFERENCES, handle)
    browser = Browser(chrome, profile)
    deadline = time.monotonic() + min(float(job.get("timeout", 25)), 60)
    try:
        browser.open_tab()
        for cookie in job.get("cookies", []):
            browser.set_cookie(cookie)
        for step in job.get("steps", []):
            if time.monotonic() > deadline:
                return "timeout"
            action, args = step[0], step[1:]
            if action == "goto":
                browser.goto(str(args[0]))
            elif action == "wait":
                browser.idle(min(float(args[0]), max(0.0, deadline - time.monotonic())))
            elif action == "click":
                browser.click(str(args[0]))
            elif action == "tap":
                browser.tap(float(args[0]), float(args[1]))
            elif action == "type":
                browser.type(str(args[0]), str(args[1]))
            elif action == "eval":
                browser.evaluate(str(args[0]))
        return "done"
    finally:
        browser.close()
        shutil.rmtree(profile, ignore_errors=True)


def finish(job_id, label, status, started, note=""):
    result = {"id": job_id, "label": label, "status": status, "started": started,
              "finished": time.time(), "note": note}
    path = os.path.join(DONE, job_id + ".json")
    with open(path + ".tmp", "w") as handle:
        json.dump(result, handle)
    os.chmod(path + ".tmp", 0o644)
    os.replace(path + ".tmp", path)
    results = sorted((os.path.join(DONE, name) for name in os.listdir(DONE) if name.endswith(".json")),
                     key=os.path.getmtime)
    for old in results[:-KEEP_RESULTS]:
        os.unlink(old)


def main():
    chrome = find_chrome()
    os.makedirs(DONE, exist_ok=True)
    # a visit that was running when the container stopped is over: forget it
    for name in os.listdir(SPOOL):
        if name.endswith(".run"):
            os.unlink(os.path.join(SPOOL, name))
    log("victim ready, browser:", chrome)
    while True:
        waiting = sorted((name for name in os.listdir(SPOOL) if name.endswith(".json")),
                         key=lambda name: os.path.getmtime(os.path.join(SPOOL, name)))
        if not waiting:
            time.sleep(0.3)
            continue
        queued = os.path.join(SPOOL, waiting[0])
        running = queued[:-5] + ".run"
        job_id = waiting[0][:-5]
        started = time.time()
        label, status, note = "?", "error", ""
        try:
            os.replace(queued, running)
            with open(running) as handle:
                job = json.load(handle)
            label = str(job.get("label", "?"))
            status = play(job, chrome)
        except Exception as problem:            # a broken job must never stop the queue
            note = "%s: %s" % (type(problem).__name__, problem)
        finally:
            try:
                os.unlink(running)
            except OSError:
                pass
        finish(job_id, label, status, started, note)
        log(label, job_id, status, "%.1fs" % (time.time() - started), note)


if __name__ == "__main__":
    signal.signal(signal.SIGTERM, lambda *_: sys.exit(0))
    main()
