'use strict';
/**
 * Membership. A member may change what is on their card, except what the committee decides:
 * the tier, and whether they hold a key to the seed vault.
 */
module.exports = (room, kit) => {
  let count = 240;
  const members = kit.visitors('own', (id) => ({ id: ++count, name: 'New member', plot: 'none yet', tier: 'seedling' }));
  const NOT_YOURS = ['id', 'tier', 'keyholder'];

  // Copies what the member sent onto their card, one field at a time.
  function update(card, changes) {
    for (const field in changes) {
      if (!NOT_YOURS.includes(field)) {
        card[field] = changes[field];
      }
    }
    return card;
  }

  return async (req) => {
    const { who: card, set } = members.of(req);

    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('own', 'Membership', `<section class="card">
  <p class="eyebrow">Membership</p>
  <h1>Your card</h1>
  <table><tbody>
    <tr><th>Number</th><td>${kit.escape(card.id)}</td></tr>
    <tr><th>Name</th><td>${kit.escape(card.name)}</td></tr>
    <tr><th>Plot</th><td>${kit.escape(card.plot)}</td></tr>
    <tr><th>Tier</th><td>${kit.escape(card.tier)}</td></tr>
  </tbody></table>
  <form class="stack" data-json="/own/api/card" data-method="PATCH">
    <label>Name <input name="name" value="${kit.escape(card.name)}"></label>
    <label>Plot <input name="plot" value="${kit.escape(card.plot)}"></label>
    <button>Save</button>
  </form>
  <p class="small">Key holders may open the <a href="/own/vault">seed vault</a>. The committee decides who holds a key.</p>
</section>
<script src="/assets/forms.js"></script>`), 200, set);
    }

    if (req.method === 'PATCH' && req.path === '/api/card') {
      return kit.json(update(card, kit.body(req)), 200, set);
    }

    if (req.method === 'GET' && req.path === '/vault') {
      if (!card.keyholder) {
        return kit.html(kit.page('own', 'The seed vault', '<section class="card"><p class="eyebrow">403</p><h1>Key holders only</h1><p>Your card does not say you hold a key.</p></section>'), 403, set);
      }
      return kit.html(kit.page('own', 'The seed vault', `<section class="card"><p class="eyebrow">The seed vault</p><h1>Come in, ${kit.escape(card.name)}</h1><p class="notes">Shelf 4, the tin marked ${kit.escape(room.flag)}</p></section>`), 200, set);
    }
    return null;
  };
};
