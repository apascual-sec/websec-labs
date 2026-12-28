'use strict';
/**
 * What every room of Heirloom has to hand: sessions, answers and the page frame. Each room
 * runs in a JavaScript world of its own (a worker thread, or its own process), and loads
 * its own copy of this file there. Whatever happens to Object.prototype in one room stays in
 * that room, until its restart button gives it a new world.
 */
const crypto = require('crypto');

const ROOMS = [
  // [slug, name, what it is]
  ['own', 'Membership', 'Your card, and what you may change on it.'],
  ['curator', 'Seed lists', 'Lists that members keep and curators approve.'],
  ['keyring', 'Greenhouse', 'The terminals in the greenhouse and their keys.'],
  ['constructor', 'Allotments', 'Plots, their holders and the stewards.'],
  ['signpost', 'Signpost', 'The sign at the gate, set by anybody.'],
  ['courier', 'Courier', 'Parcels of seed, collected on Fridays.'],
  ['finder', 'Seed finder', 'A search page that runs in your browser.'],
  ['potting', 'Potting notes', 'Notes with a little formatting.'],
  ['report', 'Germination', 'Reports worked out by another program.'],
  ['label', 'Labels', 'Packet labels, made from a template.'],
];

// Settings of the room. Nobody sets "json spaces", so answers are written on one line.
const settings = {};

function escape(text) {
  return String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function cookies(header) {
  const jar = {};
  for (const pair of String(header || '').split(';')) {
    const at = pair.indexOf('=');
    if (at > 0) {
      jar[pair.slice(0, at).trim()] = decodeURIComponent(pair.slice(at + 1).trim());
    }
  }
  return jar;
}

/** An answer in JSON. */
function json(data, status = 200, headers = {}) {
  return { status, headers: { 'content-type': 'application/json; charset=utf-8', ...headers }, body: JSON.stringify(data, null, settings['json spaces']) + '\n' };
}

function html(body, status = 200, headers = {}) {
  return { status, headers: { 'content-type': 'text/html; charset=utf-8', ...headers }, body };
}

function redirect(to, headers = {}) {
  return { status: 303, headers: { location: to, ...headers }, body: '' };
}

/** The body of a request as JSON. Throws an error the room does not have to catch: the visitor's fault, so a 400. */
function body(req) {
  try {
    const parsed = JSON.parse(req.body || '{}');
    if (parsed && typeof parsed === 'object') {
      return parsed;
    }
  } catch (problem) { /* falls through */ }
  throw Object.assign(new Error('That is not a JSON object.'), { visitor: true });
}

/** An error that is the visitor's doing, with the status it deserves. */
function refuse(status, message) {
  return Object.assign(new Error(message), { visitor: true, status });
}

/**
 * Who is asking. A visitor gets a cookie on the first request and the room keeps something
 * about them under it: `fresh()` makes that something. A restart forgets everybody.
 */
function visitors(slug, fresh) {
  const known = new Map();
  return {
    of(req) {
      const id = cookies(req.headers.cookie)['hl_' + slug];
      if (id && known.has(id)) {
        return { who: known.get(id), set: {} };
      }
      const next = crypto.randomBytes(12).toString('hex');
      known.set(next, fresh(next));
      return { who: known.get(next), set: { 'set-cookie': `hl_${slug}=${next}; Path=/; HttpOnly; SameSite=Lax` } };
    },
    put(id, who) {
      known.set(id, who);
    },
  };
}

/** The page frame. `main` is HTML the room wrote; everything it got from a visitor went through escape(). */
function page(slug, title, main) {
  const nav = ROOMS.map(([room, name]) => `<a href="/${room}/"${room === slug ? ' aria-current="page"' : ''}>${escape(name)}</a>`).join('');
  const foot = slug
    ? `<form method="post" action="/${slug}/restart"><span>This room is a JavaScript world of its own. Bent it out of shape?</span> <button class="quiet">Restart the room</button> <a href="/${slug}/source">Read its source</a></form>`
    : '<span>Heirloom is open source: every room shows its own.</span>';
  return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${escape(title)} · Heirloom</title>
<link rel="icon" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/"><svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 37V17M20 23c-9 0-13-5-13-13 9 0 13 5 13 13zM20 17c0-8 4-13 13-13 0 8-4 13-13 13z" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/></svg>Heirloom</a>
  <nav>${nav}</nav>
</header>
<main>
${main}
</main>
<footer class="foot">${foot}</footer>
</body>
</html>
`;
}

module.exports = { ROOMS, settings, escape, cookies, json, html, redirect, body, refuse, visitors, page };
