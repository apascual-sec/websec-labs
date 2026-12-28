// Sawhorse: the few forms that talk to /api send JSON, and show what comes back.
(function () {
  'use strict';

  function show(out, text) {
    out.hidden = false;
    out.textContent = text;
  }

  async function send(url, method, body, out) {
    try {
      const reply = await fetch(url, { method: method, headers: { 'Content-Type': 'application/json' }, body: body });
      const text = await reply.text();
      show(out, 'HTTP ' + reply.status + '\n' + text);
      try {
        const data = JSON.parse(text);
        if (data && data.ok && typeof data.go === 'string') {
          setTimeout(function () { location.href = data.go; }, 700);
        }
      } catch (ignored) { /* not JSON: it is shown as it came */ }
    } catch (problem) {
      show(out, String(problem));
    }
  }

  function outputOf(form) {
    return form.querySelector('[data-out]') || form.parentNode.querySelector('[data-out]');
  }

  // <form data-json="/api/..."> sends its fields as one JSON object: every value is text.
  // With data-raw="field", the text of that field is the JSON that is sent.
  document.querySelectorAll('form[data-json]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      let body;
      if (form.dataset.raw) {
        body = form.elements[form.dataset.raw].value;
      } else {
        const fields = {};
        new FormData(form).forEach(function (value, name) { fields[name] = String(value); });
        body = JSON.stringify(fields);
      }
      send(form.dataset.json, form.dataset.method || 'POST', body, outputOf(form));
    });
  });

  // The stock search turns what was typed into a filter: name contains it, in any case.
  document.querySelectorAll('form[data-stock]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      const typed = form.elements.q.value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      send(form.dataset.stock, 'POST', JSON.stringify({ filter: { name: { $regex: typed, $options: 'i' } } }), outputOf(form));
    });
  });

  // A report is whatever pipeline is in the box.
  document.querySelectorAll('form[data-report]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      send(form.dataset.report, 'POST', '{"pipeline": ' + form.elements.pipeline.value + '}', outputOf(form));
    });
  });
  document.querySelectorAll('[data-presets] button').forEach(function (button) {
    button.addEventListener('click', function () {
      const box = document.querySelector('form[data-report] textarea');
      box.value = button.dataset.pipeline;
      box.focus();
    });
  });
})();
