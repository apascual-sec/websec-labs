// The "done" slip walks you back to the page you came from.
(function () {
  var back = new URLSearchParams(location.search).get('back') || '/';
  if (back.charAt(0) !== '/' || back.charAt(1) === '/') { back = '/'; }
  setTimeout(function () { location = back; }, 1200);
})();
