// Site-wide helpers. Kept in a file so that pages with a strict policy can still load it.
(function () {
  // "Report this page" carries the address of the page you are on, fragment included.
  document.querySelectorAll('a[data-report]').forEach(function (link) {
    link.href = '/report?page=' + encodeURIComponent(location.href);
  });
})();
