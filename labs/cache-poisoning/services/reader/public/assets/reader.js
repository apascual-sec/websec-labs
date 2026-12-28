// The Reader. The pass lives in this browser and goes with every request, in a header.
(function () {
  var app = document.getElementById('app');
  var pass = null;
  try { pass = localStorage.getItem('le_pass'); } catch (problem) { /* no storage: no pass */ }

  function api(path, options) {
    options = options || {};
    options.headers = Object.assign({ 'X-Reader-Pass': pass || '' }, options.headers || {});
    return fetch('/api/' + path, options).then(function (reply) {
      return reply.json().then(function (data) { return { ok: reply.ok, data: data }; });
    });
  }

  function element(tag, text, parent) {
    var made = document.createElement(tag);
    made.textContent = text || '';
    (parent || app).appendChild(made);
    return made;
  }

  function clear() { app.textContent = ''; }

  function askForPass() {
    clear();
    element('h1', 'Your reader’s pass');
    element('p', 'The Reader keeps a pass in this browser instead of signing you in. Tell us your name and it makes one.');
    var form = element('form');
    var label = element('label', 'Name', form);
    var name = element('input', '', label);
    name.required = true;
    name.maxLength = 40;
    element('button', 'Make my pass', form);
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      api('pass', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ name: name.value }) }).then(function (reply) {
        if (reply.ok) {
          localStorage.setItem('le_pass', reply.data.pass);
          location.reload();
        }
      });
    });
  }

  function showIssue(id) {
    api('issues/' + id).then(function (reply) {
      clear();
      if (!reply.ok || !reply.data.pages) {
        element('h1', 'No such issue');
        element('p', 'The Reader has no issue called ' + id + '.');
      } else {
        element('p', reply.data.date).className = 'kicker';
        element('h1', reply.data.title);
        var list = element('ol');
        reply.data.pages.forEach(function (page) { element('li', page, list); });
      }
      var back = element('a', 'All issues', element('p'));
      back.href = '/';
    });
  }

  function showShelf() {
    api('issues').then(function (reply) {
      clear();
      if (!reply.ok) { return askForPass(); }
      element('h1', 'This month’s papers');
      var list = element('ul');
      list.className = 'shelf';
      reply.data.forEach(function (issue) {
        var link = element('a', issue.title, element('li', '', list));
        link.href = '/read?issue=' + encodeURIComponent(issue.id);
        element('span', issue.date, link.parentNode);
      });
    });
    api('me').then(function (reply) {
      if (reply.ok) {
        document.getElementById('who').textContent = reply.data.name + ' · pass ' + reply.data.number + ' · letterbox code ' + reply.data.letterbox;
      }
    });
  }

  if (!pass) {
    askForPass();
  } else if (location.pathname === '/read') {
    showIssue(new URLSearchParams(location.search).get('issue') || '');
  } else {
    showShelf();
  }
})();
