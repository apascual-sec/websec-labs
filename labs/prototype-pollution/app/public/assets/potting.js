// Potting notes. The note comes from the address (?note=...) and may carry a little HTML,
// cleaned here before it is shown. The layout comes from what follows the #.
(function () {
  // "#layout[columns]=2" becomes { layout: { columns: '2' } }. __proto__ is skipped: we have read about it.
  function fragment(text) {
    var out = {};
    text.split('&').forEach(function (pair) {
      if (!pair) { return; }
      var cut = pair.indexOf('=');
      var names = decodeURIComponent(cut < 0 ? pair : pair.slice(0, cut)).replace(/\]/g, '').split('[');
      var value = cut < 0 ? '' : decodeURIComponent(pair.slice(cut + 1));
      if (names.indexOf('__proto__') >= 0) { return; }
      var at = out;
      names.slice(0, -1).forEach(function (step) {
        if (at[step] === undefined) { at[step] = {}; }
        at = at[step];
      });
      at[names[names.length - 1]] = value;
    });
    return out;
  }

  var TAGS = { B: true, I: true, EM: true, STRONG: true, P: true, BR: true, A: true, IMG: true };
  var ATTRIBUTES = { href: true, src: true, alt: true, title: true };

  // Keeps the tags and the attributes on the lists, and throws the rest away.
  function clean(html) {
    var box = document.createElement('template');
    box.innerHTML = html;
    Array.prototype.slice.call(box.content.querySelectorAll('*')).forEach(function (element) {
      if (!TAGS[element.tagName]) {
        element.remove();
        return;
      }
      Array.prototype.slice.call(element.attributes).forEach(function (attribute) {
        if (!ATTRIBUTES[attribute.name] || /^\s*javascript:/i.test(attribute.value)) {
          element.removeAttribute(attribute.name);
        }
      });
    });
    return box.innerHTML;
  }

  var layout = fragment(location.hash.slice(1)).layout || {};
  var written = new URLSearchParams(location.search).get('note') || 'Sow <b>thinly</b>.';
  var note = document.getElementById('note');
  document.querySelector('input[name=note]').value = written;
  note.style.columnCount = Number(layout.columns) || 1;
  note.innerHTML = clean(written);
})();
