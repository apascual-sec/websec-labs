// Callsheet: the menu extras, the profile form and the pages that are drawn from the API.
(() => {
  // Extra rooms by role. The portal adds them to the menu of whoever is signed in.
  const ROOMS = {
    crew: [['/greenroom', 'Green room']],
    manager: [['/rota/manage', 'Rota desk'], ['/crew/promote', 'Promote']],
    finance: [['/payroll', 'Payroll']],
    director: [['/rota/manage', 'Rota desk'], ['/crew/promote', 'Promote'], ['/vault/contracts', 'Contracts'], ['/office/season', 'Season']],
  };
  const API = '/api/v2';

  const more = document.getElementById('more');
  if (more) {
    for (const [href, label] of ROOMS[document.body.dataset.role] || []) {
      if (document.querySelector('.bill a[href="' + href + '"]')) continue;
      const link = document.createElement('a');
      link.href = href;
      link.textContent = label;
      more.append(link);
    }
  }

  // Profile: the form saves name, phone and bio with PATCH /api/me, and shows the record that comes back.
  const record = document.getElementById('record');
  const show = (data) => { record.textContent = JSON.stringify(data, null, 2); };
  if (record) {
    fetch(record.dataset.src).then((reply) => reply.json()).then(show);
    document.getElementById('profile').addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = new FormData(event.target);
      const reply = await fetch('/api/me', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: form.get('name'), phone: form.get('phone'), bio: form.get('bio') }),
      });
      show(await reply.json());
    });
  }

  // Members: stage managers get the company list.
  const members = document.getElementById('members');
  if (members) {
    fetch(API + '/members').then(async (reply) => {
      const data = await reply.json();
      if (!reply.ok) {
        const note = document.createElement('p');
        note.className = 'flash';
        note.textContent = data.error;
        members.replaceChildren(note);
        return;
      }
      const list = document.createElement('ul');
      list.className = 'lines';
      for (const member of data.members) {
        const item = document.createElement('li');
        item.textContent = member.name + ' · ' + member.role;
        list.append(item);
      }
      members.replaceChildren(list);
    });
  }

  // Promote, step 3 of 3: the confirmation screen sends the promotion without leaving the page.
  async function promote(username) {
    const body = new URLSearchParams({ username, role: 'crew' });
    return fetch('/crew/promote/done', { method: 'POST', body });
  }
  const confirm = document.querySelector('form[action="/crew/promote/done"]');
  if (confirm) {
    confirm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const reply = await promote(confirm.elements.username.value);
      confirm.replaceChildren(Object.assign(document.createElement('p'), { textContent: reply.ok ? 'Promoted.' : 'That did not work.' }));
    });
  }
})();
