// Pocket: signs in with Aviary ID in the browser, then tells the server who it is.
(function () {
  'use strict';
  const idp = document.body.dataset.idp;
  const app = document.body.dataset.app;
  const status = document.getElementById('m-status');

  document.getElementById('m-signin').addEventListener('click', function () {
    location.href = idp + '/authorize?' + new URLSearchParams({
      response_type: 'token', client_id: 'fieldbook-mobile', redirect_uri: app + '/m', scope: 'openid email profile', state: Math.random().toString(36).slice(2),
    });
  });

  const answer = new URLSearchParams(location.hash.slice(1));
  const token = answer.get('access_token');
  if (!token) {
    return;
  }
  history.replaceState(null, '', location.pathname);
  status.textContent = 'Signing in…';
  fetch(idp + '/userinfo', { headers: { Authorization: 'Bearer ' + token } }).then(function (reply) { return reply.json(); }).then(function (person) {
    return fetch('/m/authenticate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: person.email, token: token }),
    });
  }).then(function (reply) { return reply.json(); }).then(function (result) {
    if (result.ok) {
      location.href = result.go;
    } else {
      status.textContent = result.error;
    }
  });
})();
