// Lite: the token comes back after the # and never leaves this page.
(function () {
  'use strict';
  const idp = document.body.dataset.idp;
  const app = document.body.dataset.app;
  const esc = function (text) {
    return String(text === null || text === undefined ? '' : text).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  document.getElementById('lite-connect').addEventListener('click', function () {
    location.href = idp + '/authorize?' + new URLSearchParams({
      response_type: 'token', client_id: 'fieldbook-lite', redirect_uri: app + '/lite', scope: 'sightings:read', state: Math.random().toString(36).slice(2),
    });
  });

  const answer = new URLSearchParams(location.hash.slice(1));
  const token = answer.get('access_token');
  if (!token) {
    if (answer.get('error')) {
      document.getElementById('lite-status').textContent = 'Aviary ID said no: ' + (answer.get('error_description') || answer.get('error'));
    }
    return;
  }
  history.replaceState(null, '', location.pathname);
  fetch(idp + '/api/sightings', { headers: { Authorization: 'Bearer ' + token } }).then(function (reply) { return reply.json(); }).then(function (data) {
    document.getElementById('lite-status').textContent = 'Connected. ' + data.sightings.length + ' sightings.';
    document.getElementById('lite-table').hidden = false;
    document.getElementById('lite-rows').innerHTML = data.sightings.map(function (sighting) {
      return '<tr><td>' + esc(sighting.day) + '</td><td>' + esc(sighting.species) + '</td><td>' + esc(sighting.place) + '</td><td>' + esc(sighting.note) + '</td></tr>';
    }).join('');
  });
})();
