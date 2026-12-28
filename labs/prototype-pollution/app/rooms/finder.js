'use strict';
/**
 * The seed finder. The search runs in the visitor's browser (assets/finder.js). The room only
 * keeps each visitor's saved notes.
 */
const crypto = require('crypto');

module.exports = (room, kit) => {
  const visitors = kit.visitors('finder', () => ({ name: 'visitor', notes: ['Nothing saved yet.'] }));
  const pass = crypto.createHmac('sha256', room.secret).update('finder|hazel').digest('hex');

  return async (req) => {
    if (req.method === 'GET' && req.path === '/visit') {
      // how the member who follows links gets in: the lab opens the door
      if (new URLSearchParams(req.query).get('pass') !== pass) {
        return kit.json({ error: 'Not this way.' }, 403);
      }
      const id = crypto.randomBytes(12).toString('hex');
      visitors.put(id, { name: 'Hazel', notes: ['Achocha: sow under glass in April.', 'The seed swap cash tin is under the bench. Combination ' + room.flag] });
      return { status: 200, headers: { 'content-type': 'text/plain', 'set-cookie': `hl_finder=${id}; Path=/; HttpOnly; SameSite=Lax` }, body: 'in\n' };
    }

    const { who, set } = visitors.of(req);
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('finder', 'Seed finder', `<section class="card wide">
  <p class="eyebrow">Seed finder</p>
  <h1>Find a variety</h1>
  <form method="get" action="/finder/" class="row">
    <label>Words <input name="q" placeholder="bean, squash, kale…"></label>
    <label>Sort by <select name="view[sort]"><option value="name">name</option><option value="year">year</option></select></label>
    <button>Search</button>
  </form>
  <ul id="results" class="results"></ul>
  <p class="small">Your saved notes are at <a href="/finder/api/notes">/finder/api/notes</a>.</p>
</section>
<script src="/assets/finder.js"></script>`), 200, set);
    }
    if (req.method === 'GET' && req.path === '/api/notes') {
      return kit.json({ member: who.name, notes: who.notes }, 200, set);
    }
    return null;
  };
};
