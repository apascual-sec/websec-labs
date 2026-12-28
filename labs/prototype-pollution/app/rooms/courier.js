'use strict';
/**
 * The courier. A member books a collection with a form whose fields are grouped
 * (address[town], parcel[weight]), and the room tells the courier's depot about it with the
 * depot's token. The depot's manifest is for the courier.
 */
module.exports = (room, kit) => {
  const TOKEN = 'depot_' + room.secret.slice(0, 32);
  const DEPOT = room.urls.front + '/courier/depot';
  const bookings = [];

  // "address[town]=Leek&parcel[weight]=2" becomes { address: { town: 'Leek' }, parcel: { weight: '2' } }
  function grouped(text) {
    const out = {};
    for (const [name, value] of new URLSearchParams(text)) {
      const names = name.replace(/\]/g, '').split('[');
      let at = out;
      for (const step of names.slice(0, -1)) {
        if (at[step] === null || typeof at[step] !== 'object') {
          at[step] = {};
        }
        at = at[step];
      }
      at[names[names.length - 1]] = value;
    }
    return out;
  }

  // Tells the depot. Options a caller does not give fall back to the usual ones.
  async function tell(booking, options) {
    const base = options.baseUrl || DEPOT;
    try {
      const reply = await fetch(base + '/collect', {
        method: 'POST',
        headers: { authorization: 'Bearer ' + TOKEN, 'content-type': 'application/json' },
        body: JSON.stringify(booking),
        signal: AbortSignal.timeout(options.timeout || 3000),
      });
      return reply.ok;
    } catch (problem) {
      return false;
    }
  }

  return async (req) => {
    if (req.method === 'GET' && req.path === '/') {
      return kit.html(kit.page('courier', 'Courier', `<section class="card">
  <p class="eyebrow">Courier</p>
  <h1>Book a collection</h1>
  <p class="lead">Seed parcels go out on Fridays. ${bookings.length} booked so far.</p>
  <form method="post" action="/courier/book" class="stack">
    <label>Street <input name="address[street]" required></label>
    <label>Town <input name="address[town]" required></label>
    <label>Weight of the parcel, in kilos <input name="parcel[weight]" value="1" required></label>
    <button>Book it</button>
  </form>
  <p class="small">The depot keeps its <a href="/courier/api/manifest">manifest</a> for the courier.</p>
</section>`));
    }

    if (req.method === 'POST' && req.path === '/book') {
      const booking = grouped(req.body);
      if (!booking.address || !booking.parcel) {
        throw kit.refuse(400, 'A booking has an address and a parcel.');
      }
      bookings.push(booking);
      if (bookings.length > 50) {
        bookings.shift();
      }
      const told = await tell(booking, {});
      return kit.html(kit.page('courier', 'Booked', `<section class="card"><p class="eyebrow">Courier</p><h1>Booked</h1><p>${told ? 'The depot has been told.' : 'The depot did not answer. We will tell it again on Friday.'}</p><p><a href="/courier/">Back</a></p></section>`));
    }

    // ---- the depot's side ----
    if (req.method === 'POST' && req.path === '/depot/collect') {
      return req.headers.authorization === 'Bearer ' + TOKEN ? kit.json({ collected: true }) : kit.json({ error: 'The depot does not know you.' }, 401);
    }
    if (req.method === 'GET' && req.path === '/api/manifest') {
      if (req.headers.authorization !== 'Bearer ' + TOKEN) {
        return kit.json({ error: 'The manifest is for the courier: send the depot\'s token as a Bearer.' }, 401);
      }
      return kit.json({ friday: bookings.length + ' parcels', strongbox: 'Cash on collection goes in the strongbox. Its code is ' + room.flag });
    }
    return null;
  };
};
