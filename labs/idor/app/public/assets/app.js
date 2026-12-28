// Pawprint: the pages that are drawn from the API. Everything goes in as text, never as HTML.
(() => {
  const el = (tag, text, cls) => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (cls) node.className = cls;
    return node;
  };
  const euros = (cents) => '€' + (cents / 100).toFixed(2);
  const load = async (box) => {
    const reply = await fetch(box.dataset.src, { headers: { Accept: 'application/json' } });
    const data = await reply.json();
    if (!reply.ok) throw new Error(data.error || 'Request failed');
    return data;
  };
  const fail = (box, error) => box.replaceChildren(el('p', error.message, 'flash bad'));

  // Front page: pet of the month
  const spot = document.getElementById('spotlight');
  if (spot) {
    load(spot).then((data) => {
      spot.replaceChildren(
        el('p', 'Pet of the month · ' + data.month, 'eyebrow'),
        el('h2', data.pet.name),
        el('p', data.pet.species + ', born ' + data.pet.born + ' · owner: ' + data.owner.first_name + ' ', 'muted'),
        el('span', data.owner.tier + ' member', 'badge'),
        el('p', data.why),
        el('p', data.prize, 'muted'),
      );
    }).catch((error) => fail(spot, error));
  }

  // Statement: GET /api/v2/statement?client=<your client number>
  const statement = document.getElementById('statement');
  if (statement) {
    load(statement).then((data) => {
      const table = el('table');
      table.append(el('thead'));
      table.tHead.innerHTML = '<tr><th>Invoice</th><th>Date</th><th>What</th><th class="num">Amount</th></tr>';
      const body = table.createTBody();
      for (const line of data.lines) {
        const tr = body.insertRow();
        tr.append(el('td', line.invoice), el('td', line.date), el('td', line.label), el('td', euros(line.cents), 'num'));
      }
      statement.replaceChildren(
        el('p', 'Client no. ' + data.client + ' · ' + data.name, 'eyebrow'), table,
        el('p', 'Total ' + euros(data.total_cents), 'total'), el('h3', 'Memo'), el('p', data.memo, 'note'),
      );
    }).catch((error) => fail(statement, error));
  }

  // Visits: GET /api/v2/visits, then GET /api/v2/visits/<number> for the notes
  const visits = document.getElementById('visits');
  if (visits) {
    load(visits).then((data) => {
      const list = el('ul', undefined, 'plain');
      for (const visit of data.visits) {
        const item = el('li');
        const open = el('button', 'notes', 'link');
        open.addEventListener('click', async () => {
          const reply = await fetch('/api/v2/visits/' + visit.id);
          const full = await reply.json();
          item.append(el('p', reply.ok ? full.vet + ': ' + full.notes : full.error, 'note'));
          open.remove();
        });
        item.append(el('strong', visit.day + ' · ' + visit.pet + ' '), el('span', visit.reason + ' (visit ' + visit.id + ') '), open);
        list.append(item);
      }
      visits.replaceChildren(list);
    }).catch((error) => fail(visits, error));
  }

  // Card: GET /api/v2/cards/<card identifier>
  const card = document.getElementById('card');
  if (card) {
    load(card).then((data) => {
      const face = el('div', undefined, 'loyalty');
      face.append(el('p', 'Pawprint card', 'eyebrow'), el('p', data.tier, 'tier'), el('p', data.holder + ' · ' + data.points + ' points'), el('code', data.card));
      card.replaceChildren(face, el('h3', 'Waiting for you at the desk'), el('p', data.pickup_code, 'note'));
    }).catch((error) => fail(card, error));
  }
})();
