// Filters the meets table by the city named in the address: /meets#city=Leeds
(function () {
  function show() {
    var city = new URLSearchParams(location.hash.slice(1)).get('city');
    var picked = document.getElementById('picked');
    var rows = document.querySelectorAll('tr[data-city]');
    if (!city) {
      picked.hidden = true;
      rows.forEach(function (row) { row.hidden = false; });
      return;
    }
    picked.hidden = false;
    picked.innerHTML = 'Meets in <strong>' + city + '</strong> · <a href="/meets#">show all</a>';
    rows.forEach(function (row) {
      row.hidden = row.dataset.city.toLowerCase() !== city.toLowerCase();
    });
  }
  window.addEventListener('hashchange', show);
  show();
})();
