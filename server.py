#!/usr/bin/env python3
"""
SQL Injection training labs — INTENTIONALLY VULNERABLE. Local use only (loopback).

Serves:
  /                  landing page
  /reference         the SQL injection reference (static page)
  /labs/union        UNION-based lab      -> dump the flag
  /labs/error        error-based lab      -> dump the flag
  /labs/blind        blind boolean lab    -> dump the flag
Each lab also exposes an injectable JSON endpoint at /labs/<lab>/api?q=...

Backend: MySQL/MariaDB (via PyMySQL). Configure with env vars:
  MYSQL_HOST (default 127.0.0.1) MYSQL_PORT (3306)
  MYSQL_USER (root) MYSQL_PASSWORD (or MYSQL_ROOT_PASSWORD)  PORT (8000)

WARNING: the queries below are vulnerable on purpose. Never expose this to a network.
"""
import os, time, json, html, pathlib
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlparse, parse_qs
import pymysql

ROOT = pathlib.Path(__file__).parent
APP_PORT = int(os.environ.get("PORT", "8000"))
CFG = dict(
    host=os.environ.get("MYSQL_HOST", "127.0.0.1"),
    port=int(os.environ.get("MYSQL_PORT", "3306")),
    user=os.environ.get("MYSQL_USER", "root"),
    password=os.environ.get("MYSQL_PASSWORD", os.environ.get("MYSQL_ROOT_PASSWORD", "")),
)

LABS = {
    "union": {"db": "lab_union", "flag": "CTF{un10n_s3l3ct_fl4g}",
              "title": "UNION-based", "goal": "Use a UNION to read the flag out of the secret table."},
    "error": {"db": "lab_error", "flag": "CTF{3xtr4ctv4lu3_l34k}",
              "title": "Error-based", "goal": "Leak the flag inside a SQL error message (extractvalue)."},
    "blind": {"db": "lab_blind", "flag": "CTF{bl1nd_b1t_by_b1t}",
              "title": "Blind (boolean)", "goal": "Extract the flag bit by bit from true/false responses."},
}

# ---------------------------------------------------------------- MySQL

def connect(db=None):
    return pymysql.connect(database=db, autocommit=True, connect_timeout=5, **CFG)

def wait_mysql():
    last = None
    for _ in range(90):
        try:
            connect().close(); return
        except Exception as e:
            last = e; time.sleep(1)
    raise SystemExit(f"[!] MySQL not reachable: {last}")

def bootstrap():
    con = connect(); cur = con.cursor()
    for name, L in LABS.items():
        db = L["db"]
        cur.execute(f"CREATE DATABASE IF NOT EXISTS {db}")
        cur.execute(f"USE {db}")
        cur.execute("CREATE TABLE IF NOT EXISTS products(id INT, name VARCHAR(100), price VARCHAR(20))")
        cur.execute("CREATE TABLE IF NOT EXISTS users(id INT, username VARCHAR(50), password VARCHAR(50))")
        cur.execute("CREATE TABLE IF NOT EXISTS secret(flag VARCHAR(100))")
        cur.execute("SELECT COUNT(*) FROM products")
        if cur.fetchone()[0] == 0:
            cur.executemany("INSERT INTO products VALUES(%s,%s,%s)",
                            [(1, "Keyboard", "29.90"), (2, "Mouse", "14.50"),
                             (3, "Monitor", "189.00"), (4, "Webcam", "39.00")])
            cur.executemany("INSERT INTO users VALUES(%s,%s,%s)",
                            [(1, "admin", "s3cr3t!"), (2, "alice", "hunter2"), (3, "bob", "qwerty")])
            cur.execute("INSERT INTO secret VALUES(%s)", (L["flag"],))
    con.close()
    print("[*] databases ready:", ", ".join(L["db"] for L in LABS.values()))

# ---------------------------------------------------------------- vulnerable queries (on purpose)

def q_search(lab, user_input):
    """UNION / error labs: WHERE name = '<input>'  (string-concatenated = injectable)."""
    con = connect(LABS[lab]["db"]); cur = con.cursor()
    sql = "SELECT id,name,price FROM products WHERE name = '%s'" % user_input
    try:
        cur.execute(sql)
        rows = [list(r) for r in cur.fetchall()]
        return {"rows": rows, "error": None}
    except Exception as e:
        return {"rows": [], "error": str(e)}          # error reflected on purpose
    finally:
        con.close()

def q_login(user_input):
    """blind lab: WHERE username = '<input>'  -> only true/false leaks (errors swallowed)."""
    con = connect(LABS["blind"]["db"]); cur = con.cursor()
    sql = "SELECT id FROM users WHERE username = '%s'" % user_input
    try:
        cur.execute(sql)
        found = cur.fetchone() is not None
    except Exception:
        found = False
    finally:
        con.close()
    return {"found": found, "msg": "User found" if found else "No such user"}

# ---------------------------------------------------------------- HTML

CSS = """
*{box-sizing:border-box}body{margin:0;background:#0a0e14;color:#c9d4df;
font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif}
a{color:#2bd4a0;text-decoration:none}a:hover{text-decoration:underline}
.wrap{max-width:860px;margin:0 auto;padding:34px 22px 90px}
h1{color:#fff;font-size:24px;margin:0 0 4px}h2{color:#fff;font-size:17px;margin:26px 0 8px}
.sub{color:#2bd4a0;font-weight:600}.muted{color:#7f8c9b;font-size:13px}
.badge{display:inline-block;background:#10251d;color:#2bd4a0;border:1px solid #1f8f5f;
border-radius:20px;padding:2px 11px;font-size:12px;margin-left:8px;vertical-align:middle}
.card{display:block;border:1px solid #1c2838;background:#0f1620;border-radius:12px;
padding:16px 18px;margin:12px 0;color:inherit}
.card:hover{border-color:#1f8f5f;text-decoration:none}
.card h3{margin:0 0 4px;color:#fff;font-size:16px}
pre,code{font-family:ui-monospace,Menlo,Consolas,monospace}
code{background:#111a24;color:#8fe3c2;padding:1px 6px;border-radius:5px;border:1px solid #1c2838}
.box{background:#070b11;border:1px solid #1c2838;border-left:3px solid #1f8f5f;border-radius:10px;
padding:12px 14px;margin:10px 0;overflow-x:auto}
input[type=text]{width:100%;background:#070b11;border:1px solid #1c2838;color:#e7eef7;
border-radius:9px;padding:11px 12px;font-family:ui-monospace,monospace;font-size:13px;outline:none}
input:focus{border-color:#1f8f5f}
button{background:#2bd4a0;color:#06281d;border:none;border-radius:9px;padding:10px 16px;
font-weight:700;cursor:pointer;font-size:14px}button:hover{filter:brightness(1.07)}
.row{display:flex;gap:8px;margin:8px 0}.row input{flex:1}
table{border-collapse:collapse;width:100%;font-size:13px;margin-top:6px}
th,td{border:1px solid #1c2838;padding:6px 9px;text-align:left}th{background:#111b26;color:#fff}
.err{border-left-color:#ff6b6b;color:#ffb3b3}
.ok{border-left-color:#2bd4a0;color:#8fe3c2}.no{color:#9aabc1}
details{margin:14px 0}summary{cursor:pointer;color:#9aabc1}
.flag-ok{color:#2bd4a0;font-weight:700}.flag-no{color:#ff6b6b;font-weight:700}
"""

def page(title, body):
    return ("<!doctype html><html lang=en><head><meta charset=utf-8>"
            "<meta name=viewport content='width=device-width,initial-scale=1'>"
            f"<title>{title}</title><style>{CSS}</style></head>"
            f"<body><div class=wrap>{body}</div></body></html>")

def landing():
    cards = ""
    for name, L in LABS.items():
        cards += (f"<a class=card href='/labs/{name}'><h3>{L['title']} lab "
                  f"<span class=badge>flag</span></h3>"
                  f"<div class=muted>{html.escape(L['goal'])}</div></a>")
    body = (
        "<h1>SQL Injection — Reference &amp; Labs</h1>"
        "<div class=sub>Local, intentionally vulnerable practice environment</div>"
        "<p>Read the <a href='/reference'>reference</a>, then dump the flag in each lab. "
        "Each lab is a real MySQL-backed endpoint you can attack by hand or with the scripts in "
        "<code>scripts/</code>.</p>"
        "<h2>Labs</h2>" + cards +
        "<h2>Reference</h2><a class=card href='/reference'><h3>SQL Injection — Reference</h3>"
        "<div class=muted>Fingerprinting, UNION / error / blind, per-engine payloads, scripts.</div></a>"
        "<p class=muted>Intentionally vulnerable. Loopback only — do not expose to a network.</p>")
    return page("SQL Injection — Labs", body)

def lab_page(name):
    L = LABS[name]
    api = f"/labs/{name}/api"
    hints = {
        "union": "The query is <code>... WHERE name = '&lt;input&gt;'</code> and returns 3 columns "
                 "(id, name, price). Find the column count, then UNION the flag out of <code>secret</code>.",
        "error": "The query reflects the SQL error. On MySQL, <code>extractvalue()</code> leaks a value "
                 "after a <code>~</code>. Remember <code>OR</code> (short-circuit).",
        "blind": "Only <b>User found</b> / <b>No such user</b> leaks. Build a boolean oracle and extract "
                 "the flag from <code>secret</code> one character at a time.",
    }
    render = {
        "union": "if(d.error){out.innerHTML='<div class=\"box err\">'+esc(d.error)+'</div>';return}"
                 "if(!d.rows.length){out.innerHTML='<div class=box>No results.</div>';return}"
                 "var t='<table><tr><th>id</th><th>name</th><th>price</th></tr>';"
                 "d.rows.forEach(r=>{t+='<tr>'+r.map(c=>'<td>'+esc(c)+'</td>').join('')+'</tr>'});"
                 "out.innerHTML=t+'</table>';",
        "error": "if(d.error){out.innerHTML='<div class=\"box err\">'+esc(d.error)+'</div>';return}"
                 "if(!d.rows.length){out.innerHTML='<div class=box>No results.</div>';return}"
                 "out.innerHTML='<div class=box>'+d.rows.length+' row(s).</div>';",
        "blind": "out.innerHTML='<div class=\"box '+(d.found?'ok':'no')+'\">'+esc(d.msg)+'</div>';",
    }[name]
    body = f"""
    <p class=muted><a href='/'>&larr; Home</a></p>
    <h1>{L['title']} lab <span class=badge>flag</span></h1>
    <div class=sub>Goal: {html.escape(L['goal'])}</div>
    <p class=muted>Injectable endpoint: <code>GET {api}?q=&lt;your input&gt;</code><br>
    Target for the scripts: <code>{api}?q=*</code></p>

    <div class=row>
      <input id=q type=text placeholder="try:  ' OR 1=1-- -" autocomplete=off>
      <button onclick=run()>Run</button>
    </div>
    <div id=out></div>

    <details><summary>Hint</summary><div class=box>{hints[name]}</div></details>

    <h2>Submit the flag</h2>
    <div class=row>
      <input id=flag type=text placeholder="CTF{{...}}" autocomplete=off>
      <button onclick=check()>Check</button>
    </div>
    <div id=res></div>

    <script>
    var out=document.getElementById('out'), res=document.getElementById('res');
    function esc(s){{return String(s).replace(/[&<>]/g,c=>({{'&':'&amp;','<':'&lt;','>':'&gt;'}}[c]))}}
    async function run(){{
      var q=document.getElementById('q').value;
      var r=await fetch('{api}?q='+encodeURIComponent(q));
      var d=await r.json(); {render}
    }}
    async function check(){{
      var f=document.getElementById('flag').value.trim();
      var r=await fetch('/check?lab={name}&flag='+encodeURIComponent(f));
      var d=await r.json();
      res.innerHTML = d.correct
        ? '<div class="box ok"><span class=flag-ok>Correct!</span> Nice — flag captured.</div>'
        : '<div class="box err"><span class=flag-no>Nope.</span> Keep going.</div>';
    }}
    document.getElementById('q').addEventListener('keydown',e=>{{if(e.key==='Enter')run()}});
    </script>
    """
    return page(f"{L['title']} lab", body)

# ---------------------------------------------------------------- HTTP

class H(BaseHTTPRequestHandler):
    def log_message(self, *a): pass

    def _send(self, code, body, ctype="text/html; charset=utf-8"):
        b = body.encode("utf-8") if isinstance(body, str) else body
        self.send_response(code); self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(b))); self.end_headers()
        self.wfile.write(b)

    def _json(self, obj):
        self._send(200, json.dumps(obj), "application/json; charset=utf-8")

    def do_GET(self):
        u = urlparse(self.path); path = u.path.rstrip("/") or "/"
        qs = parse_qs(u.query, keep_blank_values=True)
        q = qs.get("q", [""])[0]
        if path == "/":
            return self._send(200, landing())
        if path == "/reference":
            f = ROOT / "reference" / "index.html"
            return self._send(200, f.read_bytes()) if f.exists() else self._send(404, "reference missing")
        if path in ("/labs/union", "/labs/error", "/labs/blind"):
            return self._send(200, lab_page(path.split("/")[-1]))
        if path in ("/labs/union/api", "/labs/error/api"):
            return self._json(q_search(path.split("/")[-2], q))
        if path == "/labs/blind/api":
            return self._json(q_login(q))
        if path == "/check":
            lab = qs.get("lab", [""])[0]; flag = qs.get("flag", [""])[0].strip()
            ok = lab in LABS and flag == LABS[lab]["flag"]
            return self._json({"correct": bool(ok)})
        self._send(404, page("404", "<h1>404</h1><p><a href='/'>Home</a></p>"))

if __name__ == "__main__":
    print(f"[*] connecting to MySQL at {CFG['host']}:{CFG['port']} as {CFG['user']} ...")
    wait_mysql(); bootstrap()
    print(f"[*] http://127.0.0.1:{APP_PORT}  (Ctrl+C to stop)")
    ThreadingHTTPServer(("0.0.0.0", APP_PORT), H).serve_forever()
