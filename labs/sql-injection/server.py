#!/usr/bin/env python3
"""
SQL Injection training range — INTENTIONALLY VULNERABLE. Local use only (loopback).

Each lab is a themed fake business hiding one SQLi (union / error / blind) on one engine.
The vulnerability is not labelled — probe the parameter, work it out, dump the flag.

Endpoints per lab:
  /labs/<slug>           the themed page
  /labs/<slug>/api?q=    the injectable JSON endpoint (what the scripts in scripts/ target)
  /check?flag=           flag check (returns the matching slug)

Backends by engine (configure with env vars):
  postgres -> PG_HOST/PG_PORT/PG_USER/PG_PASSWORD   (psycopg2)
"""
import os, time, json, html, pathlib, secrets
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlparse, parse_qs

ROOT = pathlib.Path(__file__).parent
APP_PORT = int(os.environ.get("PORT", "8000"))

PG = dict(
    host=os.environ.get("PG_HOST", "127.0.0.1"),
    port=int(os.environ.get("PG_PORT", "5432")),
    user=os.environ.get("PG_USER", "postgres"),
    password=os.environ.get("PG_PASSWORD", os.environ.get("POSTGRES_PASSWORD", "postgres")),
)
MYSQL = dict(
    host=os.environ.get("MYSQL_HOST", "127.0.0.1"),
    port=int(os.environ.get("MYSQL_PORT", "3306")),
    user=os.environ.get("MYSQL_USER", "root"),
    password=os.environ.get("MYSQL_PASSWORD", os.environ.get("MYSQL_ROOT_PASSWORD", "")),
)
DATA = pathlib.Path(os.environ.get("SQLITE_DIR", str(ROOT / "data")))  # sqlite files live here

# ---------------------------------------------------------------- labs registry
LABS = {
    "freshmart": dict(
        engine="postgres", tech="union", biz="FreshMart", kind="supermarket",
        param="q", default="Milk",
        objective="Dump the flag out of the <code>secret</code> table.",
        hints=[
            "Your search term is dropped straight into the query. Close the string first and see what breaks.",
            "The product list comes back as three columns (id, name, price). A <code>UNION SELECT</code> has to match that column count.",
            "<code>' UNION SELECT 1,flag,'x' FROM secret-- -</code> — the flag shows up where a product name would.",
        ],
    ),
    "cineplex": dict(
        engine="postgres", tech="error", biz="CinePlex", kind="cinema",
        param="q", default="Dune",
        objective="Leak the flag through a database error message.",
        hints=[
            "Feed it something malformed — the booking engine shows you the raw database error.",
            "On PostgreSQL, casting text to a number fails loudly and prints the text. Put your subquery inside a CAST.",
            "<code>' AND 1=CAST((SELECT flag FROM secret) AS int)-- -</code> — the flag rides out in the type error.",
        ],
    ),
    "goalzone": dict(
        engine="postgres", tech="blind", biz="GoalZone", kind="football",
        param="handle", default="messi",
        objective="Extract the flag from the taken / available answer, one character at a time.",
        hints=[
            "You only ever learn whether a handle is <b>taken</b> or <b>available</b>. That single bit is your oracle.",
            "Make the answer depend on a guess: <code>' OR (SELECT substr(flag,1,1) FROM secret)='F</code>.",
            "Binary-search each character, or point <code>scripts/sqli_boolean.py --engine postgres</code> at <code>?handle=*</code> with <code>--false-mark 'available'</code>.",
        ],
        words=("taken", "available"),
    ),
    # ---- MySQL / MariaDB ----
    "bookstore": dict(
        engine="mysql", tech="union", biz="Pageturner", kind="bookstore",
        param="q", default="Dune",
        objective="Dump the flag out of the <code>secret</code> table.",
        hints=[
            "Your search drops straight into the query. Close the string and see what breaks.",
            "The catalogue comes back as three columns (id, title, price). A <code>UNION SELECT</code> has to match that count.",
            "<code>' UNION SELECT 1,flag,3 FROM secret-- -</code> — the flag lands where a title would.",
        ],
    ),
    "pharmacy": dict(
        engine="mysql", tech="error", biz="MediCart", kind="pharmacy",
        param="q", default="Aspirin",
        objective="Leak the flag through a database error message.",
        hints=[
            "Malformed input makes the database complain — and it shows you the raw error.",
            "On MySQL, <code>extractvalue()</code> prints a value after a <code>~</code> in its error. Use <code>OR</code> so your subquery runs.",
            "<code>' OR extractvalue(1,concat(0x7e,(SELECT flag FROM secret)))-- -</code> — the flag rides out in the XPATH error.",
        ],
    ),
    "skyhop": dict(
        engine="mysql", tech="blind", biz="SkyHop", kind="airline",
        param="code", default="FR1234", words=("valid", "unknown"),
        objective="Extract the flag from the valid / unknown answer, one character at a time.",
        hints=[
            "You only learn whether a booking reference is <b>valid</b> or <b>unknown</b>. That one bit is your oracle.",
            "Make the answer depend on a guess: <code>' OR (SELECT substr(flag,1,1) FROM secret)='F</code>.",
            "Binary-search each character, or point <code>scripts/sqli_boolean.py --engine mysql</code> at <code>?code=*</code> with <code>--false-mark 'unknown'</code>.",
        ],
    ),
    # ---- SQLite ----
    "slicepoint": dict(
        engine="sqlite", tech="union", biz="SlicePoint", kind="pizzeria",
        param="q", default="Margherita",
        objective="Dump the flag out of the <code>secret</code> table.",
        hints=[
            "Your search drops straight into the query. Close the string and see what breaks.",
            "The menu comes back as three columns (id, name, price). A <code>UNION SELECT</code> has to match that count.",
            "<code>' UNION SELECT 1,flag,3 FROM secret-- -</code> — the flag lands where a pizza name would.",
        ],
    ),
    "waxworks": dict(
        engine="sqlite", tech="error", biz="WaxWorks", kind="record store",
        param="q", default="Thriller",
        objective="Leak the flag through a database error message.",
        hints=[
            "Malformed input makes SQLite complain — and it echoes the bad value back.",
            "SQLite rejects a bad JSON path and prints it. Feed your subquery in as the path — use <code>OR</code> so it actually runs.",
            "<code>' OR json_extract('{}',(SELECT flag FROM secret))-- -</code> — the flag comes back in the <code>bad JSON path</code> error.",
        ],
    ),
    "pixelpalace": dict(
        engine="sqlite", tech="blind", biz="Pixel Palace", kind="arcade",
        param="tag", default="shadow", words=("taken", "available"),
        objective="Extract the flag from the taken / available answer, one character at a time.",
        hints=[
            "You only learn whether a gamertag is <b>taken</b> or <b>available</b>. That one bit is your oracle.",
            "Make the answer depend on a guess: <code>' OR (SELECT substr(flag,1,1) FROM secret)='F</code>.",
            "Binary-search each character, or point <code>scripts/sqli_boolean.py --engine sqlite</code> at <code>?tag=*</code> with <code>--false-mark 'available'</code>.",
        ],
    ),
}

# ---------------------------------------------------------------- flags
# Random for every new container and kept across restarts of the same one. Pin any of
# them with F_<SLUG> (e.g. F_FRESHMART). bootstrap() rewrites each lab's secret table on
# every start, so the database always holds the flag /check expects.
def _load_flags():
    seed = DATA / "flags.json"
    try:
        saved = json.loads(seed.read_text())
    except Exception:
        saved = {}
    for slug, L in LABS.items():
        L["flag"] = (os.environ.get(f"F_{slug.upper()}") or saved.get(slug)
                     or "FLAG{sqli_%s}" % secrets.token_hex(3))
    DATA.mkdir(parents=True, exist_ok=True)
    seed.write_text(json.dumps({slug: L["flag"] for slug, L in LABS.items()}))

_load_flags()

# ---------------------------------------------------------------- multi-engine backend
import sqlite3

SEED_PRODUCTS = {
    "freshmart":  [(1,"Milk","1.20"),(2,"Bread","0.95"),(3,"Eggs (12)","2.40"),(4,"Butter","1.80"),(5,"Coffee","4.30")],
    "cineplex":   [(1,"Dune","12.00"),(2,"Oppenheimer","12.00"),(3,"Barbie","11.50"),(4,"Inside Out 2","10.00")],
    "goalzone":   [(1,"Home Jersey","79.90"),(2,"Away Jersey","79.90"),(3,"Scarf","19.90"),(4,"Match Ball","34.00")],
    "bookstore":  [(1,"Dune","14.90"),(2,"1984","9.90"),(3,"The Hobbit","12.50"),(4,"Sapiens","16.00")],
    "pharmacy":   [(1,"Aspirin","3.20"),(2,"Ibuprofen","4.10"),(3,"Vitamin C","6.50"),(4,"Bandages","2.00")],
    "skyhop":     [(1,"Madrid-Rome","59.00"),(2,"Paris-Berlin","72.00"),(3,"Lisbon-Dublin","88.00")],
    "slicepoint": [(1,"Margherita","8.50"),(2,"Pepperoni","10.00"),(3,"Quattro Formaggi","11.50"),(4,"Diavola","11.00")],
    "waxworks":   [(1,"Thriller","24.90"),(2,"Rumours","22.00"),(3,"Nevermind","21.50"),(4,"Kind of Blue","26.00")],
    "pixelpalace":[(1,"Token x10","5.00"),(2,"Joystick","29.90"),(3,"Retro Cabinet","499.00")],
}
SEED_USERS = {
    "goalzone":    ["admin","messi","ronaldo"],
    "skyhop":      ["FR1234","IB5678","VY9012"],
    "pixelpalace": ["shadow","neo","pixelqueen"],
}

def connect(engine, dbname):
    if engine == "sqlite":
        DATA.mkdir(parents=True, exist_ok=True)
        return sqlite3.connect(str(DATA / (dbname + ".db")))
    if engine == "mysql":
        import pymysql
        return pymysql.connect(host=MYSQL["host"], port=MYSQL["port"], user=MYSQL["user"],
                               password=MYSQL["password"], database=dbname, autocommit=True, connect_timeout=5)
    import psycopg2
    c = psycopg2.connect(host=PG["host"], port=PG["port"], user=PG["user"],
                         password=PG["password"], dbname=dbname, connect_timeout=5)
    c.autocommit = True
    return c

def wait_db():
    for eng in set(L["engine"] for L in LABS.values()):
        if eng == "sqlite":
            continue
        last = None
        for _ in range(90):
            try:
                if eng == "mysql":
                    import pymysql
                    pymysql.connect(host=MYSQL["host"], port=MYSQL["port"], user=MYSQL["user"],
                                    password=MYSQL["password"], connect_timeout=5).close()
                else:
                    connect("postgres", "postgres").close()
                last = None; break
            except Exception as e:
                last = e; time.sleep(1)
        if last:
            raise SystemExit(f"[!] {eng} not reachable: {last}")

def bootstrap():
    for slug, L in LABS.items():
        eng = L["engine"]
        if eng == "postgres":
            admin = connect("postgres", "postgres"); cur = admin.cursor()
            cur.execute("SELECT 1 FROM pg_database WHERE datname=%s", (slug,))
            if not cur.fetchone():
                cur.execute(f'CREATE DATABASE "{slug}"')
            admin.close()
        elif eng == "mysql":
            import pymysql
            admin = pymysql.connect(host=MYSQL["host"], port=MYSQL["port"], user=MYSQL["user"],
                                    password=MYSQL["password"], autocommit=True, connect_timeout=5)
            admin.cursor().execute(f"CREATE DATABASE IF NOT EXISTS {slug}"); admin.close()
        con = connect(eng, slug); cur = con.cursor()
        cur.execute("CREATE TABLE IF NOT EXISTS products(id int, name varchar(100), price varchar(20))")
        cur.execute("CREATE TABLE IF NOT EXISTS users(id int, username varchar(50))")
        cur.execute("CREATE TABLE IF NOT EXISTS secret(flag varchar(100))")
        ph = "?" if eng == "sqlite" else "%s"
        cur.execute("SELECT count(*) FROM products")
        if cur.fetchone()[0] == 0:
            prods = SEED_PRODUCTS.get(slug, [(1, "Item", "1.00")])
            usrs = SEED_USERS.get(slug, ["admin", "alice", "bob"])
            cur.executemany(f"INSERT INTO products VALUES({ph},{ph},{ph})", prods)
            cur.executemany(f"INSERT INTO users(id,username) VALUES({ph},{ph})",
                            [(i + 1, u) for i, u in enumerate(usrs)])
        # the flag is rewritten on every start so it always matches LABS[slug]["flag"]
        cur.execute("DELETE FROM secret")
        cur.execute(f"INSERT INTO secret(flag) VALUES({ph})", (L["flag"],))
        if eng == "sqlite":
            con.commit()
        con.close()
    print("[*] labs ready:", ", ".join(LABS.keys()))

# ---------------------------------------------------------------- vulnerable queries (on purpose)
def _s(v):
    return "" if v is None else str(v)

def q_search(slug, user_input):
    """union/error labs: WHERE name = '<input>' (string-concatenated = injectable)."""
    eng = LABS[slug]["engine"]
    con = connect(eng, slug); cur = con.cursor()
    sql = "SELECT id,name,price FROM products WHERE name = '%s'" % user_input
    try:
        cur.execute(sql)
        rows = [[_s(x) for x in r] for r in cur.fetchall()]
        return {"rows": rows, "error": None}
    except Exception as e:
        return {"rows": [], "error": str(e).strip()}       # error reflected on purpose
    finally:
        con.close()

def q_blind(slug, user_input):
    """blind lab: WHERE username = '<input>' -> only the true/false word leaks."""
    L = LABS[slug]; eng = L["engine"]; w = L.get("words", ("taken", "available"))
    con = connect(eng, slug); cur = con.cursor()
    sql = "SELECT id FROM users WHERE username = '%s'" % user_input
    try:
        cur.execute(sql); taken = cur.fetchone() is not None
    except Exception:
        taken = False
    finally:
        con.close()
    return {"taken": taken, "msg": w[0] if taken else w[1]}

# ---------------------------------------------------------------- design
BASE_CSS = """
:root{--bg:#0a0e14;--panel:#0f1620;--panel2:#0c121b;--code:#070b11;--border:#1c2838;
--text:#c9d4df;--muted:#7f8c9b;--soft:#9fb0c0;--accent:#2bd4a0;--accent-d:#1f8f5f}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);
font:15px/1.6 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
code,.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
a{color:var(--accent);text-decoration:none}a:hover{text-decoration:underline}
.nav{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:20px;padding:12px 26px;
background:rgba(10,14,20,.82);backdrop-filter:blur(8px);border-bottom:1px solid var(--border)}
.nav .brand{font-weight:800}.nav .brand span{color:var(--accent)}
.nav .links{margin-left:auto;display:flex;gap:18px}.nav .links a{color:var(--soft);font-size:13.5px}
.wrap{max-width:960px;margin:0 auto;padding:26px 22px 90px}
.obj{display:flex;gap:11px;align-items:baseline;border:1px solid var(--border);border-left:3px solid var(--accent);
background:rgba(255,255,255,.035);border-radius:10px;padding:12px 15px;margin:16px 0;font-size:13.2px;color:var(--soft)}
.obj b{color:var(--accent);text-transform:uppercase;font-size:10.5px;letter-spacing:1px;align-self:center}
.obj code,.hint code,.ep code{background:rgba(255,255,255,.07);border:1px solid var(--border);border-radius:5px;padding:1px 6px;font-size:12px;color:var(--accent)}
.run{display:flex;gap:8px;margin:14px 0}
.run input{flex:1;background:var(--code);border:1px solid var(--border);color:var(--text);border-radius:9px;
padding:11px 13px;font-family:ui-monospace,monospace;font-size:13px;outline:none}
.run input:focus{border-color:var(--accent-d)}
.run button{background:var(--accent);color:#06281d;border:0;border-radius:9px;padding:11px 18px;font-weight:700;cursor:pointer}
.out{margin-top:6px}
.box{background:var(--code);border:1px solid var(--border);border-left:3px solid var(--accent-d);border-radius:10px;
padding:12px 14px;white-space:pre-wrap;word-break:break-word;font-family:ui-monospace,monospace;font-size:12.6px;color:var(--soft);overflow:auto;max-height:420px}
.box.err{border-left-color:#e0665a;color:#f0b4ad}
.hints{margin-top:16px}
.hints>summary{display:inline-block;cursor:pointer;list-style:none;background:rgba(255,255,255,.05);
border:1px solid var(--border);color:var(--soft);border-radius:8px;padding:8px 15px;font-size:13px;font-weight:600}
.hints>summary::-webkit-details-marker{display:none}
.hints>summary::before{content:"?";display:inline-block;width:16px;height:16px;line-height:16px;text-align:center;
border-radius:50%;background:rgba(255,255,255,.08);color:var(--accent);font-size:11px;margin-right:8px}
.hints[open]>summary,.hints>summary:hover{color:var(--accent);border-color:var(--accent-d)}
.hintwrap{margin-top:10px;display:flex;flex-direction:column;gap:8px;max-width:660px}
.hint{border:1px solid var(--border);background:rgba(0,0,0,.28);border-radius:8px;padding:0 12px}
.hint>summary{cursor:pointer;padding:9px 0;font-size:12.5px;color:var(--muted);list-style:none}
.hint>summary::-webkit-details-marker{display:none}
.hint>summary::before{content:"\\25B8 ";color:var(--accent)}
.hint[open]>summary::before{content:"\\25BE "}
.hint p{margin:0 0 11px;font-size:13px;color:var(--soft);line-height:1.6}
.sf{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:18px}
.sf input{flex:1;min-width:200px;background:var(--code);border:1px solid var(--border);color:var(--text);
border-radius:8px;padding:9px 12px;font-family:ui-monospace,monospace;font-size:13px;outline:none}
.sf button{background:var(--accent);color:#06281d;border:0;border-radius:8px;padding:9px 16px;font-weight:700;cursor:pointer}
.sf .state{font-size:11.5px;padding:3px 12px;border-radius:20px;color:var(--muted);border:1px solid var(--border)}
.sf .state.ok{color:var(--accent);border-color:var(--accent-d);background:#10251d}
.ep{font-family:ui-monospace,monospace;font-size:12px;color:#6cb6ff;margin-top:4px}
.climb{display:inline-block;margin-top:18px;color:var(--soft);font-size:13px}
.note{border-radius:9px;padding:9px 14px;margin:14px 0;font-size:13px;border:1px solid var(--border)}
.note.ok{color:var(--accent);border-color:var(--accent-d);background:#10251d}
.note.bad{color:#e0665a;border-color:#4a2420;background:#1f1310}
.scene{position:fixed;inset:0;z-index:-2;width:100vw;height:100vh}
.veil{position:fixed;inset:0;z-index:-1}
.glass{background:rgba(8,12,18,.68);backdrop-filter:blur(7px);-webkit-backdrop-filter:blur(7px);
border:1px solid rgba(255,255,255,.09);border-radius:16px;padding:20px 22px;box-shadow:0 20px 60px rgba(0,0,0,.45)}
"""

def page(title, lab_css, body):
    return (f"<!doctype html><html lang=en><head><meta charset=utf-8>"
            f"<meta name=viewport content='width=device-width,initial-scale=1'>"
            f"<title>{html.escape(title)}</title><style>{BASE_CSS}{lab_css}</style></head><body>"
            f"<div class=nav><div class=brand>sql<span>range</span></div>"
            f"<div class=links><a href='/'>Challenges</a><a href='/reference'>Reference</a></div></div>"
            f"<div class=wrap>{body}</div>"
            f"{PROGRESS_JS}</body></html>")

# shared JS: progress (localStorage), flag submit, per-lab run()
PROGRESS_JS = """
<script>
const KEY='sqli_solved';
const solved=()=>{try{return JSON.parse(localStorage.getItem(KEY))||[]}catch(_){return[]}};
const mark=s=>{const a=solved();if(!a.includes(s)){a.push(s);localStorage.setItem(KEY,JSON.stringify(a))}};
function esc(s){return String(s).replace(/[&<>]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]))}
async function submitFlag(flag, slug, el){
  const r=await fetch('/check?flag='+encodeURIComponent(flag.trim()));
  const d=await r.json();
  if(d.correct){ mark(d.slug);
    if(el) el.innerHTML='<div class="note ok">Correct — flag captured.</div>';
    document.querySelectorAll('[data-slug="'+d.slug+'"] .state,[data-state]').forEach(x=>{if(x.dataset.state!==undefined||true){}});
    updateUI();
  } else if(el){ el.innerHTML='<div class="note bad">That flag doesn\\'t match any challenge.</div>'; }
}
function updateUI(){
  const a=solved();
  document.querySelectorAll('[data-card]').forEach(c=>{const s=c.dataset.card;
    const pill=c.querySelector('.pill'); if(pill){pill.className='pill '+(a.includes(s)?'solved':'open');pill.textContent=a.includes(s)?'solved \\u2713':'unsolved';}});
  const st=document.getElementById('selfstate'); if(st){const me=st.dataset.slug;
    if(a.includes(me)){st.className='state ok';st.textContent='solved \\u2713';}}
  const ring=document.getElementById('ring'); if(ring){const tot=+ring.dataset.total;
    const done=a.filter(s=>ring.dataset.slugs.split(',').includes(s)).length;
    const circ=251.2, off=circ*(1-(tot?done/tot:0));
    ring.querySelector('.fg').setAttribute('stroke-dashoffset',off.toFixed(1));
    ring.querySelector('text').textContent=done+'/'+tot;}
}
document.addEventListener('DOMContentLoaded',updateUI);
</script>
"""

def hints_html(hints):
    items = "".join(f"<details class=hint><summary>Hint {i+1}</summary><p>{h}</p></details>"
                    for i, h in enumerate(hints))
    return f"<details class=hints><summary>Hints</summary><div class=hintwrap>{items}</div></details>"

def submit_html(slug):
    return (f"<div class=sf><span id=selfstate class=state data-slug='{slug}'>unsolved</span>"
            f"<input id=flag placeholder='FLAG{{...}}' autocomplete=off>"
            f"<button onclick=\"submitFlag(document.getElementById('flag').value,'{slug}',document.getElementById('res'))\">Submit flag</button></div>"
            f"<div id=res></div>")

def landing():
    rings = ",".join(LABS.keys())
    cards = ""
    n = 0
    for slug, L in LABS.items():
        n += 1
        cards += (
            f"<a class=card data-card='{slug}' href='/labs/{slug}'>"
            f"<div class=no>{n}</div><h3>{L['biz']}</h3>"
            f"<div class=kind>{L['kind']}</div>"
            f"<div class=ep>GET /labs/{slug}/?{L['param']}=</div>"
            f"<div class=meta><span class=pill open>unsolved</span></div></a>")
    total = len(LABS)
    body = f"""
    <div class=hero>
      <div><div class=kick>SQL injection range</div>
      <h1>Different shops. Same bug, hidden.</h1>
      <p>Each storefront below is an ordinary business with one SQL injection buried in a feature.
      We don't tell you the type or the engine — probe the parameter, work it out, and dump the flag.</p>
      <div class=engines>Backends in play: <b>MySQL</b> · <b>PostgreSQL</b> · <b>SQLite</b> — working out which one a shop runs is part of the challenge.</div></div>
      <div class=ring><svg id=ring data-total='{total}' data-slugs='{rings}' width=92 height=92 viewBox='0 0 92 92'>
        <circle cx=46 cy=46 r=40 fill=none stroke='#1c2838' stroke-width=8/>
        <circle class=fg cx=46 cy=46 r=40 fill=none stroke='#2bd4a0' stroke-width=8 stroke-linecap=round
          stroke-dasharray=251.2 stroke-dashoffset=251.2 transform='rotate(-90 46 46)'/>
        <text x=46 y=52 text-anchor=middle fill='#c9d4df' font-size=19 font-weight=700>0/{total}</text></svg>
        <span class=lbl>flags found</span></div>
    </div>
    <form class=flagbar onsubmit="submitFlag(this.flag.value,null,document.getElementById('fbres'));return false">
      <span class=tag>Found a flag?</span>
      <input name=flag placeholder='FLAG{{...}}' autocomplete=off>
      <button>Submit</button></form>
    <div id=fbres></div>
    <div class=grid>{cards}</div>
    """
    css = """
    .hero{display:flex;gap:28px;align-items:center;flex-wrap:wrap;border:1px solid var(--border);
    background:linear-gradient(180deg,var(--panel),var(--panel2));border-radius:18px;padding:26px 28px;margin-bottom:22px}
    .hero h1{margin:0 0 6px;font-size:25px}.hero p{margin:0;color:var(--soft);max-width:560px;font-size:14.5px}
    .engines{margin-top:12px;font-size:12.5px;color:var(--muted);border:1px solid var(--border);background:rgba(255,255,255,.03);border-radius:9px;padding:8px 12px}
    .engines b{color:var(--accent)}
    .kick{color:var(--accent);font-weight:700;font-size:12px;letter-spacing:1.4px;text-transform:uppercase}
    .ring{margin-left:auto;display:flex;flex-direction:column;align-items:center;gap:6px}
    .ring .lbl{color:var(--muted);font-size:11.5px;text-transform:uppercase;letter-spacing:.5px}
    .flagbar{display:flex;gap:10px;align-items:center;border:1px solid var(--border);background:var(--panel);border-radius:12px;padding:12px 14px;margin-bottom:22px}
    .flagbar .tag{color:var(--muted);font-size:13px;white-space:nowrap}
    .flagbar input{flex:1;background:var(--code);border:1px solid var(--border);color:var(--text);border-radius:9px;padding:10px 12px;font-family:ui-monospace,monospace;font-size:13px;outline:none}
    .flagbar button{background:var(--accent);color:#06281d;border:0;border-radius:9px;padding:10px 18px;font-weight:700;cursor:pointer}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px}
    .card{position:relative;display:block;border:1px solid var(--border);background:var(--panel);border-radius:14px;padding:16px 18px;color:inherit;transition:.15s}
    .card:hover{border-color:var(--accent-d);transform:translateY(-2px);text-decoration:none}
    .card .no{position:absolute;top:10px;right:14px;font-size:38px;font-weight:800;color:#121c27}
    .card h3{margin:2px 0 1px;font-size:16px;color:var(--text)}
    .card .kind{color:var(--muted);font-size:12.5px;text-transform:capitalize}
    .card .meta{margin-top:14px}
    .pill{font-size:11px;padding:3px 10px;border-radius:20px;border:1px solid var(--border);color:var(--muted)}
    .pill.open{color:var(--amber,#e0a54a);border-color:#4a3a1c;background:#201a10}
    .pill.solved{color:var(--accent);border-color:var(--accent-d);background:#10251d}
    """
    return page("SQL injection range", css, body)

# ---------------- per-lab themed pages ----------------
def lab_page(slug):
    L = LABS[slug]
    return {"freshmart": page_freshmart, "cineplex": page_cineplex, "goalzone": page_goalzone,
            "bookstore": page_bookstore, "pharmacy": page_pharmacy, "skyhop": page_skyhop,
            "slicepoint": page_slicepoint, "waxworks": page_waxworks, "pixelpalace": page_pixelpalace}[slug](L)

def _common(L, slug):
    return (objective_html(L), hints_html(L["hints"]), submit_html(slug),
            "<a class=climb href='/'>\\u2190 all challenges</a>")

def objective_html(L):
    return f"<div class=obj><b>Objective</b><span>{L['objective']}</span></div>"

def page_freshmart(L):
    def item(kind, x, y):
        c = {"bottle":"#60a5fa","can":"#f87171","carton":"#e2e8f0","jar":"#fbbf24","fruit":"#f97316","loaf":"#d9a066","bag":"#34d399"}[kind]
        if kind == "bottle":
            return f'<g fill="{c}"><rect x="{x+11}" y="{y-15}" width="8" height="11"/><rect x="{x+4}" y="{y-42}" width="22" height="38" rx="7"/></g>'
        if kind == "can":
            return f'<g fill="{c}"><rect x="{x+4}" y="{y-34}" width="22" height="34" rx="3"/><ellipse cx="{x+15}" cy="{y-34}" rx="11" ry="4" fill="#ffffff" fill-opacity="0.35"/></g>'
        if kind == "carton":
            return f'<g fill="{c}"><rect x="{x+5}" y="{y-34}" width="20" height="34"/><polygon points="{x+5},{y-34} {x+15},{y-45} {x+25},{y-34}"/></g>'
        if kind == "jar":
            return f'<g fill="{c}"><rect x="{x+5}" y="{y-30}" width="20" height="30" rx="5"/><rect x="{x+7}" y="{y-37}" width="16" height="9" rx="2" fill="#9aa3af"/></g>'
        if kind == "fruit":
            return f'<g><polygon points="{x+2},{y} {x+28},{y} {x+24},{y-15} {x+6},{y-15}" fill="#7c5a2e"/><circle cx="{x+10}" cy="{y-17}" r="7" fill="{c}"/><circle cx="{x+21}" cy="{y-17}" r="7" fill="{c}"/><circle cx="{x+15}" cy="{y-24}" r="7" fill="{c}"/></g>'
        if kind == "loaf":
            return f'<path d="M{x+3} {y} q0 -23 13 -23 q13 0 13 23 z" fill="{c}"/>'
        return f'<polygon points="{x+6},{y} {x+24},{y} {x+21},{y-32} {x+9},{y-32}" fill="{c}"/>'
    kinds = ["bottle","can","carton","jar","fruit","loaf","bag"]
    shelves = ""
    for r in range(4):
        y = 250 + r*150
        shelves += f'<rect x="70" y="{y}" width="1060" height="9" rx="2" fill="#123a24"/>'
        for k in range(14):
            shelves += item(kinds[(r*3 + k) % len(kinds)], 80 + k*75, y)
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="fmb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10311c"/><stop offset="1" stop-color="#05120b"/></linearGradient>'
             '<radialGradient id="fml" cx="0.5" cy="0" r="0.75"><stop offset="0" stop-color="#eafff0" stop-opacity="0.12"/><stop offset="1" stop-color="#eafff0" stop-opacity="0"/></radialGradient></defs>'
             '<rect width="1200" height="880" fill="url(#fmb)"/><rect width="1200" height="300" fill="url(#fml)"/>'
             '<g opacity="0.72">' + shelves + '</g>'
             '<rect y="820" width="1200" height="60" fill="#081e11"/></svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(5,18,11,.42),rgba(5,18,11,.8))"></div>')
    css = """
    body{--accent:#4ade80;--accent-d:#15803d;background:#071108}
    .fm-top{background:linear-gradient(90deg,#16a34a,#15803d);border-radius:16px;padding:20px 24px;display:flex;align-items:center;gap:14px;color:#eafff0;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .fm-top .logo{width:46px;height:46px;border-radius:12px;background:#fff;color:#16a34a;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:20px}
    .fm-top h1{margin:0;font-size:22px}.fm-top .s{opacity:.85;font-size:13px}
    .fm-top .cart{margin-left:auto;background:rgba(255,255,255,.18);border-radius:10px;padding:8px 14px;font-size:13px}
    .glass{margin-top:16px}
    .search{display:flex;gap:8px;margin:4px 0 6px}
    .search input{flex:1;background:rgba(6,16,10,.7);border:1px solid #1f3a28;color:#eafff0;border-radius:30px;padding:12px 18px;font-size:14px;outline:none}
    .search input:focus{border-color:#15803d}
    .search button{background:#16a34a;color:#fff;border:0;border-radius:30px;padding:12px 22px;font-weight:700;cursor:pointer}
    .shelf{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-top:10px}
    .prod{border:1px solid #1f3a28;background:rgba(10,24,14,.82);border-radius:12px;padding:14px}
    .prod .img{height:60px;border-radius:9px;background:linear-gradient(135deg,#1f3a28,#102017);margin-bottom:10px}
    .prod .n{font-weight:600;color:#eafff0}.prod .p{color:#4ade80;font-weight:700;margin-top:3px}
    .prod .i{color:#5a7a66;font-size:11px}
    """
    obj, hints, submit, back = _common(L, "freshmart")
    body = f"""{scene}
    <div class=fm-top><div class=logo>F</div><div><h1>FreshMart</h1><div class=s>groceries, delivered fresh</div></div>
      <div class=cart>cart (0)</div></div>
    <div class=glass>
    {obj}
    <form class=search onsubmit="run();return false">
      <input id=q placeholder="Search products…" value="{html.escape(L['default'])}" autocomplete=off>
      <button>Search</button></form>
    <div class=ep>GET /labs/freshmart/api?{L['param']}=</div>
    <div id=out class=shelf></div>
    </div>
    {hints}{submit}{back}
    <script>
    async function run(){{
      const q=document.getElementById('q').value;
      const r=await fetch('/labs/freshmart/api?q='+encodeURIComponent(q));
      const d=await r.json(); const out=document.getElementById('out');
      if(d.error){{out.className='out';out.innerHTML='<div class="box err">'+esc(d.error)+'</div>';return}}
      out.className='shelf';
      if(!d.rows.length){{out.innerHTML='<div class="box">No products match.</div>';return}}
      out.innerHTML=d.rows.map(r=>'<div class=prod><div class=img></div><div class=n>'+esc(r[1])+'</div><div class=p>€'+esc(r[2])+'</div><div class=i>#'+esc(r[0])+'</div></div>').join('');
    }}
    run();
    </script>"""
    return page("FreshMart", css, body)

def page_cineplex(L):
    seats = ""
    R = 6
    for r in range(R):
        t = r / (R - 1)
        y = 460 + t * 320
        sw = 36 + t * 30
        gap = 8 + t * 6
        count = int(round(12 - t * 3))
        roww = count * (sw + gap) - gap
        x0 = 600 - roww / 2
        op = 0.5 + t * 0.12
        for i in range(count):
            x = x0 + i * (sw + gap)
            bh = sw * 0.62
            seats += (f'<g fill="#171030" opacity="{op:.2f}">'
                      f'<rect x="{x:.0f}" y="{y-bh:.0f}" width="{sw:.0f}" height="{bh:.0f}" rx="7"/>'
                      f'<rect x="{x:.0f}" y="{y:.0f}" width="{sw:.0f}" height="{sw*0.3:.0f}" rx="4"/></g>')
    holes = ""
    for i in range(25):
        holes += f'<rect x="{10 + i*48}" y="13" width="26" height="16" rx="3" fill="#060310"/>'
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="cxscr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f3efff"/><stop offset="1" stop-color="#b9a9e6"/></linearGradient>'
             '<radialGradient id="cxglow" cx="0.5" cy="0.3" r="0.5"><stop offset="0" stop-color="#e9e0ff" stop-opacity="0.45"/><stop offset="1" stop-color="#e9e0ff" stop-opacity="0"/></radialGradient></defs>'
             '<rect width="1200" height="880" fill="#070410"/>'
             '<ellipse cx="600" cy="225" rx="560" ry="250" fill="url(#cxglow)"/>'
             '<rect x="0" y="0" width="1200" height="42" fill="#120a1d"/>' + holes +
             '<polygon points="600,240 120,430 1080,430" fill="#f0b429" opacity="0.05"/>'
             '<rect x="250" y="78" width="700" height="250" rx="12" fill="url(#cxscr)"/>'
             '<rect x="262" y="90" width="676" height="226" rx="8" fill="#15102a" fill-opacity="0.18"/>'
             + seats +
             '</svg><div class="veil" style="background:linear-gradient(180deg,rgba(7,4,16,.38),rgba(7,4,16,.82))"></div>')
    css = """
    body{--accent:#f0b429;--accent-d:#b4820f;background:#0b0710}
    .cx-top{position:relative;border-radius:16px;padding:26px 24px;overflow:hidden;
      background:radial-gradient(900px 200px at 20% 0,rgba(58,29,90,.92),rgba(22,10,36,.92));border:1px solid #2a1740;box-shadow:0 16px 40px rgba(0,0,0,.45)}
    .cx-top h1{margin:0;font-size:24px;color:#fff;letter-spacing:.5px}
    .cx-top h1 span{color:#f0b429}.cx-top .s{color:#b59bd6;font-size:13px;margin-top:3px}
    .cx-top .reel{position:absolute;right:20px;top:18px;width:54px;height:54px;border-radius:50%;border:4px solid #f0b429;opacity:.5}
    .glass{margin-top:16px}
    .look{display:flex;gap:8px;margin:4px 0 6px}
    .look input{flex:1;background:rgba(20,10,31,.75);border:1px solid #2a1740;color:#f3e8ff;border-radius:9px;padding:12px 14px;font-size:14px;outline:none}
    .look input:focus{border-color:#b4820f}
    .look button{background:#f0b429;color:#2a1d06;border:0;border-radius:9px;padding:12px 20px;font-weight:700;cursor:pointer}
    .ticket{border:1px dashed #3a2a52;background:rgba(18,10,29,.8);border-radius:12px;padding:16px 18px;margin-top:8px;color:#d9c9f0}
    .ticket .big{font-size:15px;color:#fff;font-weight:600}
    """
    obj, hints, submit, back = _common(L, "cineplex")
    body = f"""{scene}
    <div class=cx-top><div class=reel></div><h1>Cine<span>Plex</span></h1>
      <div class=s>now showing · book your seat</div></div>
    <div class=glass>
    {obj}
    <form class=look onsubmit="run();return false">
      <input id=q placeholder="Find a film…" value="{html.escape(L['default'])}" autocomplete=off>
      <button>Look up</button></form>
    <div class=ep>GET /labs/cineplex/api?{L['param']}=</div>
    <div id=out class=out></div>
    </div>
    {hints}{submit}{back}
    <script>
    async function run(){{
      const q=document.getElementById('q').value;
      const r=await fetch('/labs/cineplex/api?q='+encodeURIComponent(q));
      const d=await r.json(); const out=document.getElementById('out');
      if(d.error){{out.innerHTML='<div class="box err">booking engine error:\\n'+esc(d.error)+'</div>';return}}
      if(!d.rows.length){{out.innerHTML='<div class="ticket">No showing found for that title.</div>';return}}
      out.innerHTML='<div class=ticket><div class=big>'+esc(d.rows[0][1])+'</div>'+d.rows.length+' showing(s) · from €'+esc(d.rows[0][2])+'</div>';
    }}
    run();
    </script>"""
    return page("CinePlex", css, body)

def page_goalzone(L):
    stripes = ""
    for i in range(9):
        stripes += f'<rect x="0" y="{110+i*80}" width="1200" height="40" fill="#ffffff" opacity="0.028"/>'
    stands = ""
    for i in range(44):
        stands += f'<rect x="{i*28}" y="{18+(i%4)*7}" width="20" height="64" rx="2" fill="#0a1a28" opacity="0.55"/>'
    scene = ('<svg class="scene" viewBox="0 0 1200 820" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="gzb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0a3a20"/><stop offset="1" stop-color="#05140c"/></linearGradient></defs>'
             '<rect width="1200" height="820" fill="url(#gzb)"/>'
             + stripes +
             '<g stroke="#ffffff" stroke-opacity="0.16" stroke-width="3" fill="none">'
             '<rect x="90" y="150" width="1020" height="620" rx="2"/>'
             '<line x1="90" y1="460" x2="1110" y2="460"/>'
             '<circle cx="600" cy="460" r="86"/>'
             '<rect x="420" y="150" width="360" height="104"/>'
             '<rect x="420" y="666" width="360" height="104"/>'
             '</g>'
             + stands +
             '</svg><div class="veil" style="background:linear-gradient(180deg,rgba(6,20,12,.5),rgba(6,20,12,.82))"></div>')
    css = """
    body{--accent:#38bdf8;--accent-d:#0369a1;background:#06101a}
    .gz-top{background:linear-gradient(120deg,rgba(3,105,161,.95),rgba(12,74,110,.95));border-radius:16px;padding:22px 24px;color:#eaf6ff;
      position:relative;overflow:hidden;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .gz-top::after{content:"";position:absolute;inset:0;background:repeating-linear-gradient(90deg,transparent 0 44px,rgba(255,255,255,.05) 44px 88px)}
    .gz-top h1{margin:0;font-size:23px;position:relative}.gz-top .s{opacity:.85;font-size:13px;position:relative}
    .glass{margin-top:16px}
    .claim label{display:block;color:#9fc6e0;font-size:12.5px;margin-bottom:8px;text-transform:uppercase;letter-spacing:.6px}
    .claim .row{display:flex;gap:8px}
    .claim input{flex:1;background:rgba(6,18,28,.75);border:1px solid #123a52;color:#eaf6ff;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .claim input:focus{border-color:#0369a1}
    .claim button{background:#38bdf8;color:#04202e;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .avail{margin-top:14px;font-size:14px;font-weight:600;display:none}
    .avail.taken{display:block;color:#e0665a}.avail.free{display:block;color:#4ade80}
    """
    obj, hints, submit, back = _common(L, "goalzone")
    body = f"""{scene}
    <div class=gz-top><h1>GoalZone</h1><div class=s>official fan store · claim your handle</div></div>
    <div class=glass>
    {obj}
    <div class=claim><label>Choose your fan handle</label>
      <form class=row onsubmit="run();return false">
        <input id=q value="{html.escape(L['default'])}" autocomplete=off>
        <button>Check</button></form>
      <div class=ep style="margin-top:10px">GET /labs/goalzone/api?{L['param']}=</div>
      <div id=out class=avail></div>
    </div>
    </div>
    {hints}{submit}{back}
    <script>
    async function run(){{
      const q=document.getElementById('q').value;
      const r=await fetch('/labs/goalzone/api?handle='+encodeURIComponent(q));
      const d=await r.json(); const out=document.getElementById('out');
      out.className='avail '+(d.taken?'taken':'free');
      out.textContent=d.taken?('“'+q+'” is already taken'):('“'+q+'” is available!');
    }}
    run();
    </script>"""
    return page("GoalZone", css, body)

# ---- shared builders for the remaining labs ----
def assemble(slug, scene, css, hero, widget, run_js):
    L = LABS[slug]
    obj, hints, submit, back = _common(L, slug)
    body = f"""{scene}
    {hero}
    <div class=glass>
    {obj}
    {widget}
    </div>
    {hints}{submit}{back}
    <script>{run_js}</script>"""
    return page(L["biz"], css, body)

def search_widget(slug, placeholder, btn):
    L = LABS[slug]
    return (f'<form class=run onsubmit="run();return false">'
            f'<input id=q value="{html.escape(L["default"])}" placeholder="{html.escape(placeholder)}" autocomplete=off>'
            f'<button>{btn}</button></form>'
            f'<div class=ep>GET /labs/{slug}/api?q=</div><div id=out class=out></div>')

def blind_widget(slug, param, label, btn):
    L = LABS[slug]
    return (f'<label class=bl>{label}</label>'
            f'<form class=run onsubmit="run();return false">'
            f'<input id=q value="{html.escape(L["default"])}" autocomplete=off>'
            f'<button>{btn}</button></form>'
            f'<div class=ep>GET /labs/{slug}/api?{param}=</div><div id=out class=avail></div>')

def run_union_js(slug):
    return ("async function run(){const q=document.getElementById('q').value;"
            f"const r=await fetch('/labs/{slug}/api?q='+encodeURIComponent(q));"
            "const d=await r.json();const out=document.getElementById('out');"
            "if(d.error){out.innerHTML='<div class=\"box err\">'+esc(d.error)+'</div>';return}"
            "if(!d.rows.length){out.innerHTML='<div class=\"box\">No results.</div>';return}"
            "out.innerHTML='<div class=items>'+d.rows.map(x=>'<div class=it><span class=n>'+esc(x[1])+'</span><span class=p>'+esc(x[2])+'</span></div>').join('')+'</div>';}run();")

def run_error_js(slug):
    return ("async function run(){const q=document.getElementById('q').value;"
            f"const r=await fetch('/labs/{slug}/api?q='+encodeURIComponent(q));"
            "const d=await r.json();const out=document.getElementById('out');"
            "if(d.error){out.innerHTML='<div class=\"box err\">'+esc(d.error)+'</div>';return}"
            "if(!d.rows.length){out.innerHTML='<div class=\"box\">Nothing found.</div>';return}"
            "out.innerHTML='<div class=\"box\">'+d.rows.length+' result(s) · '+esc(d.rows[0][1])+'</div>';}run();")

def run_blind_js(slug, param, wt, wf):
    return ("async function run(){const q=document.getElementById('q').value;"
            f"const r=await fetch('/labs/{slug}/api?{param}='+encodeURIComponent(q));"
            "const d=await r.json();const out=document.getElementById('out');"
            "out.className='avail '+(d.taken?'taken':'free');"
            f"out.textContent='\\u201c'+q+'\\u201d \\u2192 '+(d.taken?'{wt}':'{wf}');}}run();")

_ITEMS_CSS = (".run{display:flex;gap:8px;margin:4px 0 6px}"
              ".items{display:flex;flex-direction:column;gap:7px;margin-top:10px}"
              ".it{display:flex;justify-content:space-between;border-radius:9px;padding:10px 14px}")

def page_bookstore(L):
    cols = ["#b45309","#7c2d12","#166534","#1e3a8a","#6b21a8","#9f1239","#115e59","#92400e"]
    spines = ""
    for r in range(4):
        y = 250 + r*150
        spines += f'<rect x="70" y="{y}" width="1060" height="10" rx="2" fill="#3a2a16"/>'
        x = 84; i = 0
        while x < 1112:
            w = 15 + (i*7) % 22; h = 72 + (i*13) % 46
            spines += f'<rect x="{x}" y="{y-h}" width="{w}" height="{h}" rx="2" fill="{cols[i%len(cols)]}"/>'
            x += w + 6; i += 1
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="bkb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2a1c0e"/><stop offset="1" stop-color="#140d06"/></linearGradient></defs>'
             '<rect width="1200" height="880" fill="url(#bkb)"/><g opacity="0.6">' + spines + '</g></svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(20,13,6,.42),rgba(20,13,6,.82))"></div>')
    css = """
    body{--accent:#f59e0b;--accent-d:#b45309;background:#140d06}
    .bk-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#92400e,#b45309);border-radius:16px;padding:20px 24px;color:#fff7ea;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .bk-top .logo{width:46px;height:46px;border-radius:12px;background:#fff7ea;color:#92400e;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:22px}
    .bk-top h1{margin:0;font-size:22px}.bk-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}""" + _ITEMS_CSS + """
    .run input{flex:1;background:rgba(20,13,6,.6);border:1px solid #4a3418;color:#fff7ea;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#b45309;color:#fff7ea;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .it{background:rgba(40,28,14,.7);border:1px solid #4a3418}.it .n{color:#fff7ea}.it .p{color:#f59e0b;font-weight:700}
    """
    hero = '<div class=bk-top><div class=logo>P</div><div><h1>Pageturner</h1><div class=s>your neighbourhood bookshop</div></div></div>'
    return assemble("bookstore", scene, css, hero, search_widget("bookstore", "Search the catalogue…", "Search"), run_union_js("bookstore"))

def page_pharmacy(L):
    caps = ""
    for i in range(9):
        x = 120 + (i*127) % 980; y = 170 + (i*193) % 520
        caps += f'<g transform="rotate({(i*41)%360} {x} {y})"><rect x="{x-26}" y="{y-9}" width="52" height="18" rx="9" fill="#e2e8f0"/><rect x="{x}" y="{y-9}" width="26" height="18" rx="9" fill="#ef4444"/></g>'
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="phb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0c2e22"/><stop offset="1" stop-color="#05140f"/></linearGradient></defs>'
             '<rect width="1200" height="880" fill="url(#phb)"/>'
             '<g opacity="0.12"><rect x="520" y="160" width="160" height="520" rx="22" fill="#34d399"/><rect x="340" y="340" width="520" height="160" rx="22" fill="#34d399"/></g>'
             '<g opacity="0.4">' + caps + '</g></svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(5,20,15,.42),rgba(5,20,15,.82))"></div>')
    css = """
    body{--accent:#34d399;--accent-d:#0f9d6a;background:#05140f}
    .ph-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#0f9d6a,#047857);border-radius:16px;padding:20px 24px;color:#eafff5;box-shadow:0 16px 40px rgba(0,0,0,.4)}
    .ph-top .logo{width:46px;height:46px;border-radius:12px;background:#eafff5;color:#047857;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:24px}
    .ph-top h1{margin:0;font-size:22px}.ph-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}""" + _ITEMS_CSS + """
    .run input{flex:1;background:rgba(6,20,15,.6);border:1px solid #14503a;color:#eafff5;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#0f9d6a;color:#eafff5;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    """
    hero = '<div class=ph-top><div class=logo>+</div><div><h1>MediCart</h1><div class=s>pharmacy & wellness</div></div></div>'
    return assemble("pharmacy", scene, css, hero, search_widget("pharmacy", "Look up a medicine…", "Look up"), run_error_js("pharmacy"))

def page_skyhop(L):
    clouds = ""
    for cx, cy, s in [(200,170,1.0),(520,120,1.4),(840,210,1.1),(1060,150,0.9),(360,320,1.2),(720,360,1.0)]:
        clouds += (f'<g opacity="0.16" transform="translate({cx} {cy}) scale({s})">'
                   f'<ellipse cx="0" cy="0" rx="60" ry="26" fill="#eaf6ff"/><ellipse cx="42" cy="8" rx="44" ry="22" fill="#eaf6ff"/>'
                   f'<ellipse cx="-42" cy="10" rx="40" ry="20" fill="#eaf6ff"/></g>')
    plane = ('<g opacity="0.5" transform="translate(620 450) rotate(-16)">'
             '<path d="M-130 0 L70 -16 L130 0 L70 16 Z" fill="#cfe6ff"/>'
             '<path d="M-10 0 L-70 -54 L-26 -54 L28 0 Z" fill="#9fc6e8"/>'
             '<path d="M-10 0 L-70 54 L-26 54 L28 0 Z" fill="#9fc6e8"/></g>')
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="skb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b3a63"/><stop offset="0.6" stop-color="#0a2340"/><stop offset="1" stop-color="#06121f"/></linearGradient></defs>'
             '<rect width="1200" height="880" fill="url(#skb)"/><circle cx="1020" cy="140" r="70" fill="#eaf6ff" opacity="0.1"/>'
             + clouds + plane + '</svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(6,18,31,.3),rgba(6,18,31,.8))"></div>')
    css = """
    body{--accent:#38bdf8;--accent-d:#0369a1;background:#06121f}
    .sk-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#0369a1,#075985);border-radius:16px;padding:20px 24px;color:#eaf6ff;box-shadow:0 16px 40px rgba(0,0,0,.4)}
    .sk-top .logo{width:46px;height:46px;border-radius:12px;background:#eaf6ff;color:#0369a1;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:20px}
    .sk-top h1{margin:0;font-size:22px}.sk-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}.bl{display:block;color:#9fc6e0;font-size:12.5px;margin-bottom:8px;text-transform:uppercase;letter-spacing:.6px}
    .run{display:flex;gap:8px}
    .run input{flex:1;background:rgba(6,18,28,.65);border:1px solid #123a52;color:#eaf6ff;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#38bdf8;color:#04202e;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .avail{margin-top:14px;font-size:14px;font-weight:600;display:none}.avail.taken{display:block;color:#4ade80}.avail.free{display:block;color:#e0a54a}
    """
    hero = '<div class=sk-top><div class=logo>✈</div><div><h1>SkyHop</h1><div class=s>low-cost flights across Europe</div></div></div>'
    return assemble("skyhop", scene, css, hero, blind_widget("skyhop", "code", "Check your booking reference", "Check"), run_blind_js("skyhop", "code", "valid", "unknown"))

def page_slicepoint(L):
    import math
    pepp = ""
    for i in range(10):
        a = i*36*math.pi/180
        pepp += f'<circle cx="{600+150*math.cos(a):.0f}" cy="{430+150*math.sin(a):.0f}" r="18" fill="#b91c1c"/>'
    slices = ""
    for i in range(8):
        a = i*45*math.pi/180
        slices += f'<line x1="600" y1="430" x2="{600+280*math.cos(a):.0f}" y2="{430+280*math.sin(a):.0f}" stroke="#92400e" stroke-width="3" opacity="0.5"/>'
    scene = ('<svg class="scene" viewBox="0 0 1200 900" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<rect width="1200" height="900" fill="#1a0e0a"/>'
             '<g opacity="0.85"><circle cx="600" cy="430" r="300" fill="#d98a3a"/><circle cx="600" cy="430" r="280" fill="#e0b84a"/>'
             '<circle cx="600" cy="430" r="266" fill="#c0392b" opacity="0.9"/><circle cx="600" cy="430" r="248" fill="#e8c35a"/>'
             + pepp + slices + '</g></svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(26,14,10,.45),rgba(26,14,10,.82))"></div>')
    css = """
    body{--accent:#ef4444;--accent-d:#b91c1c;background:#1a0e0a}
    .sp-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#b91c1c,#166534);border-radius:16px;padding:20px 24px;color:#fff;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .sp-top .logo{width:46px;height:46px;border-radius:12px;background:#fff;color:#b91c1c;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:22px}
    .sp-top h1{margin:0;font-size:22px}.sp-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}""" + _ITEMS_CSS + """
    .run input{flex:1;background:rgba(26,14,10,.6);border:1px solid #5a2a1c;color:#ffe8e0;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#b91c1c;color:#fff;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .it{background:rgba(40,16,12,.7);border:1px solid #5a2a1c}.it .n{color:#ffe8e0}.it .p{color:#ef4444;font-weight:700}
    """
    hero = '<div class=sp-top><div class=logo>🍕</div><div><h1>SlicePoint</h1><div class=s>wood-fired pizza, since 1998</div></div></div>'
    return assemble("slicepoint", scene, css, hero, search_widget("slicepoint", "Search the menu…", "Order"), run_union_js("slicepoint"))

def page_waxworks(L):
    recs = ""
    for cx, cy, r, lab in [(260,260,120,"#ef4444"),(640,200,100,"#f59e0b"),(960,320,130,"#8b5cf6"),(420,520,110,"#22d3ee"),(820,560,95,"#ec4899")]:
        recs += (f'<g opacity="0.5"><circle cx="{cx}" cy="{cy}" r="{r}" fill="#0b0b0b"/>'
                 f'<circle cx="{cx}" cy="{cy}" r="{int(r*0.9)}" fill="none" stroke="#333" stroke-width="2"/>'
                 f'<circle cx="{cx}" cy="{cy}" r="{int(r*0.7)}" fill="none" stroke="#333" stroke-width="2"/>'
                 f'<circle cx="{cx}" cy="{cy}" r="{int(r*0.5)}" fill="none" stroke="#333" stroke-width="2"/>'
                 f'<circle cx="{cx}" cy="{cy}" r="{int(r*0.32)}" fill="{lab}"/><circle cx="{cx}" cy="{cy}" r="5" fill="#0b0b0b"/></g>')
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<defs><linearGradient id="wxb" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1a1030"/><stop offset="1" stop-color="#0a0618"/></linearGradient></defs>'
             '<rect width="1200" height="880" fill="url(#wxb)"/>' + recs + '</svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(10,6,24,.4),rgba(10,6,24,.82))"></div>')
    css = """
    body{--accent:#c084fc;--accent-d:#7c3aed;background:#0a0618}
    .wx-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#6d28d9,#4c1d95);border-radius:16px;padding:20px 24px;color:#f3e8ff;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .wx-top .logo{width:46px;height:46px;border-radius:50%;background:#0b0b0b;border:3px solid #c084fc;display:flex;align-items:center;justify-content:center}
    .wx-top .logo i{width:10px;height:10px;border-radius:50%;background:#c084fc;display:block}
    .wx-top h1{margin:0;font-size:22px}.wx-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}""" + _ITEMS_CSS + """
    .run input{flex:1;background:rgba(15,10,30,.6);border:1px solid #3a2a5a;color:#f3e8ff;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#7c3aed;color:#f3e8ff;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .it{background:rgba(26,16,48,.7);border:1px solid #3a2a5a}.it .n{color:#f3e8ff}.it .p{color:#c084fc;font-weight:700}
    """
    hero = '<div class=wx-top><div class=logo><i></i></div><div><h1>WaxWorks</h1><div class=s>rare vinyl & reissues</div></div></div>'
    return assemble("waxworks", scene, css, hero, search_widget("waxworks", "Search records…", "Dig"), run_error_js("waxworks"))

def page_pixelpalace(L):
    grid = ""
    for i in range(0, 1200, 60):
        grid += f'<line x1="{i}" y1="0" x2="{i}" y2="880" stroke="#22d3ee" stroke-opacity="0.06" stroke-width="1"/>'
    for j in range(0, 880, 60):
        grid += f'<line x1="0" y1="{j}" x2="1200" y2="{j}" stroke="#22d3ee" stroke-opacity="0.06" stroke-width="1"/>'
    cols = ["#ec4899","#22d3ee","#a3e635","#f59e0b","#8b5cf6"]
    blocks = ""
    for i in range(26):
        blocks += f'<rect x="{(i*83)%1160}" y="{120+((i*149)%620)}" width="26" height="26" fill="{cols[i%5]}" opacity="0.32"/>'
    joy = '<g opacity="0.45" transform="translate(600 630)"><rect x="-70" y="30" width="140" height="42" rx="10" fill="#1f2937"/><rect x="-6" y="-42" width="12" height="74" fill="#9ca3af"/><circle cx="0" cy="-50" r="21" fill="#ef4444"/></g>'
    scene = ('<svg class="scene" viewBox="0 0 1200 880" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
             '<rect width="1200" height="880" fill="#0a0618"/>' + grid + blocks + joy + '</svg>'
             '<div class="veil" style="background:linear-gradient(180deg,rgba(10,6,24,.35),rgba(10,6,24,.82))"></div>')
    css = """
    body{--accent:#22d3ee;--accent-d:#0e7490;background:#0a0618}
    .px-top{display:flex;align-items:center;gap:13px;background:linear-gradient(90deg,#be185d,#7c3aed);border-radius:16px;padding:20px 24px;color:#f6e9ff;box-shadow:0 16px 40px rgba(0,0,0,.42)}
    .px-top .logo{width:46px;height:46px;border-radius:10px;background:#22d3ee;color:#0a0618;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:18px}
    .px-top h1{margin:0;font-size:22px}.px-top .s{opacity:.85;font-size:13px}
    .glass{margin-top:16px}.bl{display:block;color:#8fd9e8;font-size:12.5px;margin-bottom:8px;text-transform:uppercase;letter-spacing:.6px}
    .run{display:flex;gap:8px}
    .run input{flex:1;background:rgba(15,10,30,.6);border:1px solid #164e63;color:#e6fbff;border-radius:10px;padding:12px 14px;font-size:14px;outline:none}
    .run button{background:#0e7490;color:#e6fbff;border:0;border-radius:10px;padding:12px 20px;font-weight:700;cursor:pointer}
    .avail{margin-top:14px;font-size:14px;font-weight:600;display:none}.avail.taken{display:block;color:#ec4899}.avail.free{display:block;color:#a3e635}
    """
    hero = '<div class=px-top><div class=logo>8-bit</div><div><h1>Pixel Palace</h1><div class=s>arcade & retro games</div></div></div>'
    return assemble("pixelpalace", scene, css, hero, blind_widget("pixelpalace", "tag", "Pick your gamertag", "Check"), run_blind_js("pixelpalace", "tag", "taken", "available"))

# ---------------------------------------------------------------- HTTP
class H(BaseHTTPRequestHandler):
    def log_message(self, *a): pass
    def _send(self, code, body, ctype="text/html; charset=utf-8"):
        b = body.encode("utf-8") if isinstance(body, str) else body
        self.send_response(code); self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(b))); self.end_headers(); self.wfile.write(b)
    def _json(self, obj):
        self._send(200, json.dumps(obj), "application/json; charset=utf-8")
    def do_GET(self):
        u = urlparse(self.path); path = u.path.rstrip("/") or "/"
        qs = parse_qs(u.query, keep_blank_values=True)
        if path == "/":
            return self._send(200, landing())
        if path == "/reference":
            f = ROOT / "reference" / "index.html"
            return self._send(200, f.read_bytes()) if f.exists() else self._send(404, "reference missing")
        parts = path.strip("/").split("/")
        if len(parts) == 2 and parts[0] == "labs" and parts[1] in LABS:
            return self._send(200, lab_page(parts[1]))
        if len(parts) == 3 and parts[0] == "labs" and parts[1] in LABS and parts[2] == "api":
            L = LABS[parts[1]]
            val = qs.get(L["param"], qs.get("q", [""]))[0]
            if L["tech"] == "blind":
                return self._json(q_blind(parts[1], val))
            return self._json(q_search(parts[1], val))
        if path == "/check":
            flag = qs.get("flag", [""])[0].strip()
            match = next((s for s, L in LABS.items() if flag == L["flag"]), None)
            return self._json({"correct": match is not None, "slug": match})
        self._send(404, page("404", "", "<h1>404</h1><p><a href='/'>Home</a></p>"))

if __name__ == "__main__":
    print("[*] waiting for databases ...")
    wait_db(); bootstrap()
    print(f"[*] http://127.0.0.1:{APP_PORT}  (Ctrl+C to stop)")
    ThreadingHTTPServer(("0.0.0.0", APP_PORT), H).serve_forever()
