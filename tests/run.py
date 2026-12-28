#!/usr/bin/env python3
"""Solve every v2 lab against the running stack and check that the hub accepts the flags.

    python3 tests/run.py                   every lab that has a solver
    python3 tests/run.py sql-injection     only this one
    python3 tests/run.py --no-hub          skip the hub checks

Exit code 0 means every challenge was solved, every flag was accepted and no isolation check failed.
"""
import glob
import importlib.util
import os
import sys
import time

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
sys.path.insert(0, HERE)
from labkit import Client, wait_until_up  # noqa: E402

HUB = os.environ.get("WEBSEC_HUB_URL", "http://127.0.0.1:8000")


def load(path):
    name = "solve_" + os.path.basename(os.path.dirname(os.path.dirname(path))).replace("-", "_")
    spec = importlib.util.spec_from_file_location(name, path)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


def main(argv):
    use_hub = "--no-hub" not in argv
    wanted = [a for a in argv if not a.startswith("--")]
    solvers = sorted(glob.glob(os.path.join(ROOT, "labs", "*", "tests", "solve.py")))
    failures = 0
    solved = 0
    started = time.monotonic()
    hub = Client(HUB)
    if use_hub:
        wait_until_up(HUB)

    for path in solvers:
        module = load(path)
        if wanted and module.LAB not in wanted:
            continue
        print("== %s" % module.LAB)
        try:
            for url in module.URLS:
                wait_until_up(url)
        except RuntimeError as err:
            print("FAIL %s" % err)
            failures += 1
            continue
        for slug, flag, seconds, error in module.solve_all():
            if error is None and use_hub:
                reply = hub.request("POST", "/api/submit", json_body={"flag": flag}).json()
                if not reply.get("ok"):
                    error = "the hub does not recognise this flag"
                elif reply.get("lab") != module.LAB or reply.get("challenge") != slug:
                    error = "the hub filed it under %s/%s" % (reply.get("lab"), reply.get("challenge"))
            if error:
                failures += 1
            else:
                solved += 1
            print("%-4s %-18s %-24s %5.1fs  %s" % ("FAIL" if error else "ok", slug, flag or "-", seconds, error or ""))
        if use_hub:
            state = {lab["id"]: lab for lab in hub.get("/api/state").json()["labs"]}.get(module.LAB)
            if not state:
                print("FAIL the hub does not list %s" % module.LAB)
                failures += 1
            elif len(state["solved"]) != state["total"] or state["registered"] != state["total"]:
                print("FAIL hub progress for %s: %d solved, %d registered, %d challenges"
                      % (module.LAB, len(state["solved"]), state["registered"], state["total"]))
                failures += 1
            else:
                print("ok   hub shows %d of %d" % (len(state["solved"]), state["total"]))

    print("\n%d solved, %d failed, %.0fs" % (solved, failures, time.monotonic() - started))
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
