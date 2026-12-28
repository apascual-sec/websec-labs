// The cashier's till. Its line wants three things: the staff cookie, to be opened from Paddle
// itself, and a ticket, which is asked for first and is good once, for thirty seconds.
(function () {
  var shown = document.getElementById('float');
  fetch('/till/ticket').then(function (reply) { return reply.json(); }).then(function (issued) {
    var line = new WebSocket((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/ws/till');
    line.onopen = function () { line.send(JSON.stringify({type: 'ticket', ticket: issued.ticket})); };
    line.onmessage = function (event) {
      var m = JSON.parse(event.data);
      if (m.type === 'open') { line.send(JSON.stringify({type: 'float'})); }
      if (m.type === 'float') { shown.textContent = m.float + ' · strong room: ' + m.strong_room; }
      if (m.type === 'error') { shown.textContent = m.error; }
    };
  });
})();
