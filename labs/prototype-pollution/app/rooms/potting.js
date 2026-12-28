'use strict';
/**
 * Potting notes. A note can carry a little formatting, cleaned in the visitor's browser
 * before it is shown (assets/potting.js). The room keeps each visitor's bench.
 */
const crypto = require('crypto');

module.exports = (room, kit) => {
  const visitors = kit.visitors('potting', () => ({ name: 'visitor', bench: ['An empty bench.'] }));
  const pass = crypto.createHmac('sha256', room.secret).update('potting|rowan').digest('hex');

  return async (req) => {
    if (req.method === 'GET' && req.path === '/visit') {
      if (new URLSearchParams(req.query).get('pass') !== pass) {
        return kit.json({ error: 'Not this way.' }, 403);
      }
      const id = crypto.randomBytes(12).toString('hex');
      visitors.put(id, { name: 'Rowan', bench: ['Leeks pricked out, tray 3.', 'Spare key of the polytunnel is in the pot marked ' + room.flag] });
      return { status: 200, headers: { 'content-type': 'text/plain', 'set-cookie': `hl_potting=${id}; Path=/; HttpOnly; SameSite=Lax` }, body: 'in\n' };
    }

    const { who, set } = visitors.of(req);
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('potting', 'Potting notes', `<section class="card wide">
  <p class="eyebrow">Potting notes</p>
  <h1>A note for the bench</h1>
  <form method="get" action="/potting/" class="stack">
    <label>Note (a little HTML is fine: b, i, a, img) <input name="note" value="Sow &lt;b&gt;thinly&lt;/b&gt;."></label>
    <button>Show it</button>
  </form>
  <div id="note" class="notes"></div>
  <p class="small">The page reads its layout from what follows the # in the address, for example <code>#layout[columns]=2</code>. Your bench is at <a href="/potting/api/bench">/potting/api/bench</a>.</p>
</section>
<script src="/assets/potting.js"></script>`), 200, set);
    }
    if (req.method === 'GET' && req.path === '/api/bench') {
      return kit.json({ member: who.name, bench: who.bench }, 200, set);
    }
    return null;
  };
};
