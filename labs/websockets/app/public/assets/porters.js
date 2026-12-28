// The porters' board: a room of the saleroom line.
(function () {
  var line = new WebSocket((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/ws');
  var board = document.getElementById('board');
  line.onopen = function () { line.send(JSON.stringify({type: 'join', room: 'porters'})); };
  line.onmessage = function (event) {
    var m = JSON.parse(event.data);
    if (m.type !== 'joined') { return; }
    board.textContent = '';
    m.recent.forEach(function (entry) {
      var item = document.createElement('li');
      item.textContent = entry.at + ' · ' + entry.text;
      board.append(item);
    });
  };
})();
