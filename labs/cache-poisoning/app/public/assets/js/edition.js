// The front page's one piece of script: the week's lead says how long ago the page was printed.
(function () {
  var printed = document.getElementById('printed');
  var byline = document.querySelector('.lead .byline');
  if (!printed || !byline) { return; }
  var mark = document.createElement('span');
  mark.textContent = ' · this edition was printed at ' + printed.textContent;
  byline.appendChild(mark);
})();
