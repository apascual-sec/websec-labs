// Gatefold: colours for the three parts of a pass, and the "knock with this one" box.
(() => {
  for (const box of document.querySelectorAll('.token[data-token]')) {
    const parts = box.dataset.token.split('.');
    box.replaceChildren();
    parts.forEach((part, index) => {
      const span = document.createElement('span');
      span.className = ['h', 'p', 's'][index] || 's';
      span.textContent = part;
      box.append(span);
      if (index < parts.length - 1) box.append('.');
    });
  }

  const bench = document.getElementById('bench');
  if (bench) {
    const answer = document.getElementById('answer');
    bench.addEventListener('submit', async (event) => {
      event.preventDefault();
      const pass = bench.elements.pass.value.trim();
      const reply = await fetch(bench.dataset.door, { headers: { Authorization: 'Bearer ' + pass } });
      answer.hidden = false;
      answer.textContent = 'HTTP ' + reply.status + '\n' + (await reply.text());
    });
  }
})();
