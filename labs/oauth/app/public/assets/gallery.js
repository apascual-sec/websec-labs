// Gallery: the token comes back after the # and never leaves this page.
(function () {
  'use strict';
  const idp = document.body.dataset.idp;
  const app = document.body.dataset.app;
  const esc = function (text) {
    return String(text === null || text === undefined ? '' : text).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  document.getElementById('gallery-connect').addEventListener('click', function () {
    location.href = idp + '/authorize?' + new URLSearchParams({
      response_type: 'token', client_id: 'fieldbook-gallery', redirect_uri: app + '/gallery', scope: 'albums:read', state: Math.random().toString(36).slice(2),
    });
  });

  const answer = new URLSearchParams(location.hash.slice(1));
  const token = answer.get('access_token');
  if (!token) {
    if (answer.get('error')) {
      document.getElementById('gallery-status').textContent = 'Aviary ID said no: ' + (answer.get('error_description') || answer.get('error'));
    }
    return;
  }
  history.replaceState(null, '', location.pathname);
  fetch(idp + '/api/albums', { headers: { Authorization: 'Bearer ' + token } }).then(function (reply) { return reply.json(); }).then(function (data) {
    document.getElementById('gallery-status').textContent = 'Connected. ' + data.albums.length + ' albums.';
    document.getElementById('gallery-wall').innerHTML = data.albums.map(function (album) {
      return '<article><h2>' + esc(album.title) + '</h2><p>' + esc(album.photos) + ' photographs' + (album.private ? ' · private' : '') + '</p><p>' + esc(album.caption) + '</p></article>';
    }).join('');
  });
})();
