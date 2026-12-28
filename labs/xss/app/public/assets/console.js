// Console helpers: click the key to select it.
(function () {
  var key = document.getElementById('console-key');
  if (!key) return;
  key.addEventListener('click', function () {
    var range = document.createRange();
    range.selectNodeContents(key);
    var selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
  });
})();
