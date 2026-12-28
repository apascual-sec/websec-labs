'use strict';
/**
 * Seed lists. A member keeps a list with notes inside notes (a variety, its source, its
 * years), so what they send is merged into what is there, level by level. Curators approve
 * the lists and see the committee's own.
 */
module.exports = (room, kit) => {
  const members = kit.visitors('curator', () => ({ name: 'New member', list: { tomato: { variety: 'Black Krim', from: 'a swap in 2019' } } }));

  // Merges `source` into `target`, going into anything that is an object on both sides.
  function merge(target, source) {
    for (const key in source) {
      if (source[key] !== null && typeof source[key] === 'object') {
        if (target[key] === null || typeof target[key] !== 'object') {
          target[key] = {};
        }
        merge(target[key], source[key]);
      } else {
        target[key] = source[key];
      }
    }
    return target;
  }

  return async (req) => {
    const { who: member, set } = members.of(req);

    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('curator', 'Seed lists', `<section class="card wide">
  <p class="eyebrow">Seed lists</p>
  <h1>Your list</h1>
  <pre class="code" id="shown">${kit.escape(JSON.stringify(member, null, 2))}</pre>
  <form class="stack" data-json="/curator/api/list" data-method="POST" data-raw="changes" data-show="shown">
    <label>Changes, as JSON <textarea name="changes" rows="5" spellcheck="false">{"list": {"bean": {"variety": "Cherokee Trail of Tears", "from": "my aunt"}}}</textarea></label>
    <button>Merge into my list</button>
  </form>
  <p class="small">Curators approve lists and keep the <a href="/curator/greenhouse">committee's own</a>.</p>
</section>
<script src="/assets/forms.js"></script>`), 200, set);
    }

    if (req.method === 'POST' && req.path === '/api/list') {
      const changes = kit.body(req);
      delete changes.curator;                       // a member does not make themselves a curator
      return kit.json(merge(member, changes), 200, set);
    }

    if (req.method === 'GET' && req.path === '/greenhouse') {
      if (!member.curator) {
        return kit.html(kit.page('curator', 'The committee\'s list', '<section class="card"><p class="eyebrow">403</p><h1>Curators only</h1><p>Nothing on your list says you are one.</p></section>'), 403, set);
      }
      return kit.html(kit.page('curator', 'The committee\'s list', `<section class="card"><p class="eyebrow">The committee's list</p><h1>Held back this year</h1><p class="notes">Glass Gem maize, 40 kernels. The envelope is labelled ${kit.escape(room.flag)}</p></section>`), 200, set);
    }
    return null;
  };
};
