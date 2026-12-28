'use strict';
/**
 * Allotments. A holder keeps notes about their plot, merged in level by level like the seed
 * lists. This merge was fixed after the seed lists were bent: it will not touch __proto__.
 */
module.exports = (room, kit) => {
  let plot = 30;
  const holders = kit.visitors('constructor', () => ({ plot: ++plot, soil: { kind: 'clay', limed: 2024 } }));

  function merge(target, source) {
    for (const key in source) {
      if (key === '__proto__') {
        continue;                                    // never again
      }
      if (source[key] !== null && typeof source[key] === 'object' && target[key] !== undefined && target[key] !== null) {
        merge(target[key], source[key]);             // both sides have it: go in
      } else {
        target[key] = source[key];
      }
    }
    return target;
  }

  return async (req) => {
    const { who: holder, set } = holders.of(req);

    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('constructor', 'Allotments', `<section class="card wide">
  <p class="eyebrow">Allotments</p>
  <h1>Plot ${kit.escape(holder.plot)}</h1>
  <pre class="code" id="shown">${kit.escape(JSON.stringify(holder, null, 2))}</pre>
  <form class="stack" data-json="/constructor/api/plot" data-method="POST" data-raw="changes" data-show="shown">
    <label>Changes, as JSON <textarea name="changes" rows="4" spellcheck="false">{"soil": {"limed": 2026}}</textarea></label>
    <button>Merge into my plot</button>
  </form>
  <p class="small">Stewards keep the <a href="/constructor/ledger">waiting list</a>.</p>
</section>
<script src="/assets/forms.js"></script>`), 200, set);
    }

    if (req.method === 'POST' && req.path === '/api/plot') {
      const changes = kit.body(req);
      delete changes.steward;
      return kit.json(merge(holder, changes), 200, set);
    }

    if (req.method === 'GET' && req.path === '/ledger') {
      if (!holder.steward) {
        return kit.html(kit.page('constructor', 'The waiting list', '<section class="card"><p class="eyebrow">403</p><h1>Stewards only</h1><p>Your plot has no steward\'s mark.</p></section>'), 403, set);
      }
      return kit.html(kit.page('constructor', 'The waiting list', `<section class="card"><p class="eyebrow">The waiting list</p><h1>Nine names, in order</h1><p class="notes">The padlock of the tool store was changed in March. It is ${kit.escape(room.flag)}</p></section>`), 200, set);
    }
    return null;
  };
};
