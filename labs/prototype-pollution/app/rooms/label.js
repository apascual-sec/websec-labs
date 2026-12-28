'use strict';
/**
 * Packet labels. A label is made from a template with EJS, and the print shop's settings
 * (paper, margins) are set by name, like the sign at the gate. After what happened to the
 * sign, three words are not allowed in a name.
 *
 * This room has a process and a system user to itself. Its vault,
 * /var/lib/heirloom/label/vault.txt, can be read by that user and is shown by nothing here.
 */
const ejs = require('/opt/ejs/lib/ejs.js');             // EJS 3.1.6

module.exports = (room, kit) => {
  const settings = { paper: { size: 'A7', stock: 'kraft' }, margin: { mm: 4 } };
  const FORBIDDEN = ['__proto__', 'constructor', 'prototype'];
  const TEMPLATE = '<div class="label"><b><%= variety %></b><br>sown <%= sown %> · <%= paper %> <%= stock %></div>';

  // A name is "paper.size", or a list: ["paper", "size"].
  function set(target, name, value) {
    const names = Array.isArray(name) ? name : String(name).split('.');
    if (names.length === 0 || names.length > 4 || names.some((step) => FORBIDDEN.includes(step))) {
      throw kit.refuse(400, 'That name is not allowed.');
    }
    let at = target;
    for (const step of names.slice(0, -1)) {
      if (at[step] === null || typeof at[step] !== 'object') {
        at[step] = {};
      }
      at = at[step];
    }
    at[names[names.length - 1]] = value;
  }

  return async (req) => {
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('label', 'Labels', `<section class="card">
  <p class="eyebrow">Labels</p>
  <h1>Print a packet label</h1>
  <form method="post" action="/label/print" class="stack">
    <label>Variety <input name="variety" value="Black Krim" required></label>
    <label>Sown <input name="sown" value="April 2026" required></label>
    <button>Make the label</button>
  </form>
  <h2>Print shop settings</h2>
  <p class="small">Paper ${kit.escape(settings.paper.size)}, ${kit.escape(settings.paper.stock)}.</p>
  <form class="stack" data-json="/label/api/settings" data-method="POST">
    <label>Setting <input name="key" value="paper.stock"></label>
    <label>Value <input name="value" value="kraft"></label>
    <button>Set it</button>
  </form>
</section>
<script src="/assets/forms.js"></script>`));
    }

    if (req.method === 'POST' && req.path === '/api/settings') {
      const { key, value } = kit.body(req);
      if (typeof value !== 'string') {
        throw kit.refuse(400, 'A value is text.');
      }
      set(settings, key, value.slice(0, 2000));
      return kit.json({ saved: true });
    }

    if (req.method === 'POST' && req.path === '/print') {
      const form = new URLSearchParams(req.body);
      let label;
      try {
        label = ejs.render(TEMPLATE, { variety: form.get('variety') || '', sown: form.get('sown') || '', paper: settings.paper.size, stock: settings.paper.stock }, {});
      } catch (problem) {
        label = '<p>The label could not be made: ' + kit.escape(String(problem.message).split('\n').pop()) + '</p>';
      }
      return kit.html(kit.page('label', 'Label', `<section class="card"><p class="eyebrow">Labels</p><h1>Your label</h1>${label}<p><a href="/label/">Back</a></p></section>`));
    }
    return null;
  };
};
