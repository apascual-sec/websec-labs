'use strict';
/**
 * The sign at the gate. Any member may change what it says: a setting has a name with dots
 * in it ("sign.colour") and a value. The page of the sign ends with a small footer, read from
 * the folder of partials.
 *
 * The almanac, /var/lib/heirloom/signpost/almanac.txt, belongs to this room and is shown by
 * nothing in it.
 */
const fs = require('fs');
const path = require('path');

module.exports = (room, kit) => {
  const PARTIALS = path.join(__dirname, '..', 'partials');
  const settings = { sign: { text: 'Seed swap this Saturday', colour: 'green' } };

  // set(settings, "sign.colour", "red"): walks down the names, making what is missing.
  function set(target, name, value) {
    const names = String(name).split('.');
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
      return kit.html(kit.page('signpost', 'Signpost', `<section class="card">
  <p class="eyebrow">Signpost</p>
  <h1>The sign at the gate</h1>
  <p class="lead">It says: <b>${kit.escape(settings.sign.text)}</b>, in ${kit.escape(settings.sign.colour)}. <a href="/signpost/sign">See it.</a></p>
  <form class="stack" data-json="/signpost/api/settings" data-method="POST">
    <label>Setting <input name="key" value="sign.text"></label>
    <label>Value <input name="value" value="Seed swap this Saturday"></label>
    <button>Set it</button>
  </form>
</section>
<script src="/assets/forms.js"></script>`));
    }

    if (req.method === 'POST' && req.path === '/api/settings') {
      const { key, value } = kit.body(req);
      if (typeof key !== 'string' || key === '' || typeof value !== 'string') {
        throw kit.refuse(400, 'A setting is a name and a value, both text.');
      }
      set(settings, key, value.slice(0, 300));
      return kit.json({ saved: key });
    }

    if (req.method === 'GET' && req.path === '/sign') {
      const layout = {};                                          // this page asks for nothing special
      const partial = layout.partial || 'footer.html';
      let footer;
      try {
        footer = fs.readFileSync(path.join(PARTIALS, partial), 'utf8').slice(0, 4000);
      } catch (problem) {
        footer = '<p class="small">(the footer could not be read)</p>';
      }
      return kit.html(kit.page('signpost', 'The sign', `<section class="sign" data-colour="${kit.escape(settings.sign.colour)}"><p>${kit.escape(settings.sign.text)}</p></section>
<section class="card">${footer}</section>`));
    }
    return null;
  };
};
