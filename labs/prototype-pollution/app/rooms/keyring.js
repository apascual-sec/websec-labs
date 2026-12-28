'use strict';
/**
 * The greenhouse. Its terminals fetch the stock list with a key, and the key is looked up in
 * the table of terminals.
 */
module.exports = (room, kit) => {
  const terminals = {
    ['gh-' + room.secret.slice(0, 20)]: { name: 'Potting bench' },
    ['gh-' + room.secret.slice(20, 40)]: { name: 'Propagator' },
  };

  return async (req) => {
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('keyring', 'Greenhouse', `<section class="card">
  <p class="eyebrow">Greenhouse</p>
  <h1>The terminals</h1>
  <p class="lead">Two screens in the greenhouse show what is in stock. Each has a key of its own and sends it with every request.</p>
  <pre class="code">GET /keyring/api/stock?key=gh-…</pre>
  <form method="get" action="/keyring/api/stock" class="stack">
    <label>Key of a terminal <input name="key" autocomplete="off" required></label>
    <button>Fetch the stock</button>
  </form>
</section>`));
    }

    if (req.method === 'GET' && req.path === '/api/stock') {
      const key = new URLSearchParams(req.query).get('key') || '';
      const terminal = terminals[key];                 // is this the key of a terminal?
      if (!terminal) {
        return kit.json({ error: 'That is not the key of a terminal.' }, 401);
      }
      return kit.json({ terminal: terminal.name || 'a terminal', stock: [{ variety: 'Black Krim', packets: 14 }, { variety: 'Painted Mountain', packets: 3 }],
                        cabinet: 'The frost-free cabinet opens with ' + room.flag });
    }
    return null;
  };
};
