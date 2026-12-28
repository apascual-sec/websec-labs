// My paddle: invoices and messages come over the same line as the bids.
(function () {
  var line = new WebSocket((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/ws');
  var say = function (message) { line.send(JSON.stringify(message)); };
  var invoices = document.getElementById('invoices'), inbox = document.getElementById('inbox');

  function put(list, text) {
    var item = document.createElement('li');
    item.textContent = text;
    list.append(item);
  }

  line.onopen = function () {
    invoices.textContent = '';
    say({type: 'hello', role: 'bidder'});
    invoices.dataset.numbers.split(',').filter(Boolean).forEach(function (number) { say({type: 'invoice', number: Number(number)}); });
    say({type: 'inbox'});
  };
  line.onmessage = function (event) {
    var m = JSON.parse(event.data);
    if (m.type === 'invoice') { put(invoices, 'No. ' + m.number + ' · ' + m.lot + ' · £' + m.amount + ' · ' + m.note); }
    if (m.type === 'inbox') {
      inbox.textContent = '';
      m.messages.forEach(function (message) { put(inbox, message.at + ' · ' + message.body); });
      if (!m.messages.length) { put(inbox, 'Nothing yet.'); }
    }
  };
})();
