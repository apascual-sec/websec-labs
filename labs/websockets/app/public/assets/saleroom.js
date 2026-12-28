// The saleroom: one line to the room, small JSON messages both ways.
(function () {
  var line = new WebSocket((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/ws');
  var say = function (message) { line.send(JSON.stringify(message)); };
  var $ = function (id) { return document.getElementById(id); };
  var lots = {}, watching = 0;
  // say({type: 'help'}) lists everything the room understands. Handy at the console.

  function note(text) {
    var item = document.createElement('li');
    item.textContent = text;
    $('feed').prepend(item);
    while ($('feed').children.length > 14) { $('feed').lastChild.remove(); }
  }

  function show(lot) {
    watching = lot.id;
    $('lot-title').textContent = 'Lot ' + lot.id + ' · ' + lot.title;
    $('lot-price').textContent = lot.price;
    $('lot-estimate').textContent = lot.estimate;
    $('lot-leader').textContent = lot.leader ? 'with paddle ' + lot.leader : 'with the room';
    $('lot-pick').value = lot.id;
  }

  var hears = {
    welcome: function (m) {
      $('state').textContent = m.you ? 'paddle ' + m.you.paddle : 'watching only';
      m.lots.forEach(function (lot) {
        lots[lot.id] = lot;
        var option = document.createElement('option');
        option.value = lot.id;
        option.textContent = lot.id;
        $('lot-pick').append(option);
      });
      say({type: 'watch', lot: m.lots[0].id});
    },
    lot: function (m) { lots[m.id] = m; show(m); },
    price: function (m) {
      if (lots[m.lot]) { lots[m.lot].price = m.price; lots[m.lot].leader = m.leader; }
      if (m.lot === watching) { show(lots[m.lot]); }
      note('Lot ' + m.lot + ': £' + m.price + (m.leader ? ', paddle ' + m.leader : ', in the room'));
    },
    found: function (m) {
      $('found').textContent = '';
      m.results.forEach(function (result) {
        var item = document.createElement('li');
        item.textContent = 'Lot ' + result[0] + ' · ' + result[1] + ' · ' + result[2];
        $('found').append(item);
      });
    },
    asked: function (m) { note(m.note); },
    error: function (m) { note(m.error); }
  };

  line.onopen = function () { say({type: 'hello', role: 'bidder'}); };
  line.onclose = function () { $('state').textContent = 'the line dropped: reload the page'; };
  line.onmessage = function (event) {
    var message = JSON.parse(event.data);
    if (hears[message.type]) { hears[message.type](message); }
  };

  $('bid').addEventListener('submit', function (event) {
    event.preventDefault();
    say({type: 'bid', lot: watching, amount: Number(this.elements.amount.value)});
    this.reset();
  });
  $('ask').addEventListener('submit', function (event) {
    event.preventDefault();
    say({type: 'ask', text: this.elements.text.value});
    this.reset();
  });
  $('lot-pick').addEventListener('change', function () { say({type: 'watch', lot: Number(this.value)}); });
  $('search').addEventListener('input', function () {
    if (this.value.length > 1) { say({type: 'search', q: this.value}); } else { $('found').textContent = ''; }
  });
})();
