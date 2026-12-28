// Wardens' console: Aviary ID sends an ID token back after the #, and the server checks it.
(function () {
  'use strict';
  const idp = document.body.dataset.idp;
  const app = document.body.dataset.app;
  const status = document.getElementById('console-status');

  document.getElementById('console-signin').addEventListener('click', function () {
    location.href = idp + '/authorize?' + new URLSearchParams({
      response_type: 'id_token', client_id: 'fieldbook-console', redirect_uri: app + '/console', scope: 'openid',
      state: Math.random().toString(36).slice(2), nonce: Math.random().toString(36).slice(2),
    });
  });

  const answer = new URLSearchParams(location.hash.slice(1));
  const idToken = answer.get('id_token');
  if (!idToken) {
    return;
  }
  history.replaceState(null, '', location.pathname);
  status.textContent = 'Checking…';
  fetch('/console/authenticate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id_token: idToken }),
  }).then(function (reply) { return reply.json(); }).then(function (result) {
    if (result.ok) {
      location.href = result.go;
    } else {
      status.textContent = result.error;
    }
  });
})();
