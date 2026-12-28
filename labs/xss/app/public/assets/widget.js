// The shelf widget. The list arrives through JSONP; the heading and the accent colour can be
// set by whoever embedded or opened the widget.
function showShelf(zines) {
  var list = document.getElementById('shelf-list');
  list.textContent = '';
  zines.forEach(function (zine) {
    var item = document.createElement('li');
    var link = document.createElement('a');
    link.href = '/zine/' + zine.id;
    link.textContent = zine.title;
    item.append(link, ' by ' + zine.maker);
    list.append(item);
  });
}

window.addEventListener('message', function (event) {
  var data = event.data || {};
  if (data.kind === 'shelf-title') {
    document.getElementById('shelf-title').innerHTML = data.title;
  }
  if (data.kind === 'shelf-accent') {
    document.documentElement.style.setProperty('--pink', String(data.colour));
  }
});
