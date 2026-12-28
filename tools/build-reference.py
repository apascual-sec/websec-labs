#!/usr/bin/env python3
"""Builds a lab's reference page (reference/index.html) from reference/reference.md.

    python3 tools/build-reference.py xss csrf      # these labs
    python3 tools/build-reference.py               # every lab that has a reference.md

The page is one self-contained file, so the hub can serve it and it also opens straight from
disk. The Markdown it understands is small on purpose: front matter (title, brand, tagline),
# and ## headings (an explicit anchor goes in braces: ## DOM {#dom}), paragraphs, **bold**,
`code`, [links](url), - lists, > notes, | tables | and ``` code blocks. Inside a code block a
line that starts with "# " or "// " is shown as a comment.
"""
import glob
import html
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
HERE = os.path.join(ROOT, "tools")


def inline(text):
    out, pos = [], 0
    for match in re.finditer(r"`([^`]+)`", text):
        out.append(emphasis(html.escape(text[pos:match.start()], quote=False)))
        out.append("<code>%s</code>" % html.escape(match.group(1), quote=False))
        pos = match.end()
    out.append(emphasis(html.escape(text[pos:], quote=False)))
    return "".join(out)


def emphasis(text):
    text = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", text)
    return re.sub(r"\[([^\]]+)\]\(([^)\s]+)\)", r'<a href="\2">\1</a>', text)


def slug(text):
    return re.sub(r"[^a-z0-9]+", "-", text.lower()).strip("-")


def code_block(lines):
    out = []
    for line in lines:
        if line.strip() == "":
            out.append('<span class="ln blank">&nbsp;</span>')
        elif line.lstrip().startswith(("# ", "// ")):
            out.append('<span class="ln"><span class="c-cmt">%s</span></span>' % html.escape(line, quote=False))
        else:
            out.append('<span class="ln">%s</span>' % html.escape(line, quote=False))
    return "<pre><code>%s</code></pre>" % "".join(out)


def table(rows):
    cells = [[cell.strip() for cell in row.strip().strip("|").split("|")] for row in rows]
    head, body = cells[0], [row for row in cells[2:]]
    out = ["<table>", "<thead><tr>%s</tr></thead>" % "".join("<th>%s</th>" % inline(c) for c in head), "<tbody>"]
    out += ["<tr>%s</tr>" % "".join("<td>%s</td>" % inline(c) for c in row) for row in body]
    return "\n".join(out + ["</tbody>", "</table>"])


def render(markdown):
    lines, out, i = markdown.split("\n"), [], 0
    while i < len(lines):
        line = lines[i]
        if line.startswith("```"):
            block, i = [], i + 1
            while i < len(lines) and not lines[i].startswith("```"):
                block.append(lines[i])
                i += 1
            out.append(code_block(block))
        elif re.match(r"#{1,2} ", line):
            level = len(line.split(" ")[0])
            text = line[level + 1:].strip()
            anchor = re.search(r"\s*\{#([a-z0-9-]+)\}$", text)
            if anchor:
                text = text[:anchor.start()]
            out.append('<h%d id="%s">%s</h%d>' % (level, anchor.group(1) if anchor else slug(text), inline(text), level))
        elif line.startswith("|"):
            rows = []
            while i < len(lines) and lines[i].startswith("|"):
                rows.append(lines[i])
                i += 1
            out.append(table(rows))
            continue
        elif line.startswith("> "):
            quote = []
            while i < len(lines) and lines[i].startswith(">"):
                quote.append(lines[i][1:].strip())
                i += 1
            out.append("<blockquote>\n<p>%s</p>\n</blockquote>" % inline(" ".join(quote)))
            continue
        elif line.startswith("- "):
            items = []
            while i < len(lines) and lines[i].startswith("- "):
                items.append("<li>%s</li>" % inline(lines[i][2:]))
                i += 1
            out.append("<ul>\n%s\n</ul>" % "\n".join(items))
            continue
        elif line.strip():
            paragraph = []
            while i < len(lines) and lines[i].strip() and not re.match(r"(```|#{1,2} |\||> |- )", lines[i]):
                paragraph.append(lines[i].strip())
                i += 1
            out.append("<p>%s</p>" % inline(" ".join(paragraph)))
            continue
        i += 1
    return "\n".join(out)


def build(lab):
    source = os.path.join(ROOT, "labs", lab, "reference", "reference.md")
    text = open(source, encoding="utf-8").read()
    meta = {}
    if text.startswith("---\n"):
        front, text = text[4:].split("\n---\n", 1)
        meta = dict(line.split(":", 1) for line in front.strip().split("\n"))
        meta = {key.strip(): value.strip() for key, value in meta.items()}
    title = meta.get("title", lab)
    page = TEMPLATE.format(
        title=html.escape(title), brand=meta.get("brand", html.escape(title)),
        tagline=html.escape(meta.get("tagline", "")), sub=html.escape(meta.get("sub", "")),
        css=open(os.path.join(HERE, "reference.css"), encoding="utf-8").read(),
        js=open(os.path.join(HERE, "reference.js"), encoding="utf-8").read(),
        content=render(text.strip()))
    target = os.path.join(os.path.dirname(source), "index.html")
    with open(target, "w", encoding="utf-8") as handle:
        handle.write(page)
    print("built %s (%d bytes)" % (os.path.relpath(target, ROOT), len(page)))


TEMPLATE = """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title}</title>
<style>
{css}</style>
</head>
<body>
<button id="menu">☰ Contents</button>
<aside id="sidebar">
  <div class="brand">{brand}</div>
  <span class="tag">{tagline}</span>
  <div class="toolbar">
    <button id="theme">☀ / ☾ Theme</button>
  </div>
  <input id="filter" type="text" placeholder="Filter sections…" autocomplete="off">
  <nav id="nav"></nav>
</aside>
<main>
  <div class="hero">
    <h1>{title}</h1>
    <div class="sub">{sub}</div>
  </div>
  <div id="content">
{content}
  </div>
</main>
<button id="top" title="Top">↑</button>
<script>
{js}</script>
</body>
</html>
"""

if __name__ == "__main__":
    labs = sys.argv[1:] or [os.path.basename(os.path.dirname(os.path.dirname(path)))
                            for path in sorted(glob.glob(os.path.join(ROOT, "labs", "*", "reference", "reference.md")))]
    for name in labs:
        build(name)
