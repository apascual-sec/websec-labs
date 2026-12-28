// The seed finder. Everything happens in the browser: the catalogue is below, and the search
// reads its words and its view from the address of the page.
(function () {
  var SEEDS = [
    { name: 'Achocha', kind: 'cucurbit', year: 2023 },
    { name: 'Black Krim tomato', kind: 'tomato', year: 2019 },
    { name: 'Cherokee Trail of Tears bean', kind: 'bean', year: 2021 },
    { name: 'Crimson-flowered broad bean', kind: 'bean', year: 2018 },
    { name: 'Glass Gem maize', kind: 'maize', year: 2024 },
    { name: 'Painted Mountain maize', kind: 'maize', year: 2020 },
    { name: 'Red Russian kale', kind: 'kale', year: 2022 },
    { name: 'Uchiki Kuri squash', kind: 'squash', year: 2021 }
  ];

  // "q=bean&view[sort]=year" becomes { q: 'bean', view: { sort: 'year' } }
  function deparam(text) {
    var out = {};
    text.replace(/^\?/, '').split('&').forEach(function (pair) {
      if (!pair) { return; }
      var cut = pair.indexOf('=');
      var name = decodeURIComponent((cut < 0 ? pair : pair.slice(0, cut)).replace(/\+/g, ' '));
      var value = cut < 0 ? '' : decodeURIComponent(pair.slice(cut + 1).replace(/\+/g, ' '));
      var names = name.replace(/\]/g, '').split('[');
      var at = out;
      names.slice(0, -1).forEach(function (step) {
        if (at[step] === null || typeof at[step] !== 'object') { at[step] = {}; }
        at = at[step];
      });
      at[names[names.length - 1]] = value;
    });
    return out;
  }

  var asked = deparam(location.search);
  var view = asked.view || {};
  var words = String(asked.q || '').toLowerCase();

  // A seed bank that shares its list with us gives us a script that adds to the catalogue.
  // None has since 2022, so nothing sets this.
  var partner = {};
  if (partner.catalogue) {
    var script = document.createElement('script');
    script.src = partner.catalogue;
    document.head.appendChild(script);
  }

  // the form shows what was asked
  var form = document.querySelector('form.row');
  form.elements.q.value = String(asked.q || '');
  form.elements['view[sort]'].value = view.sort === 'year' ? 'year' : 'name';

  var found = SEEDS.filter(function (seed) { return (seed.name + ' ' + seed.kind).toLowerCase().indexOf(words) >= 0; });
  found.sort(function (a, b) { return view.sort === 'year' ? a.year - b.year : a.name.localeCompare(b.name); });
  var list = document.getElementById('results');
  found.forEach(function (seed) {
    var item = document.createElement('li');
    item.textContent = seed.name + ' · ' + seed.kind + ' · saved since ' + seed.year;
    list.appendChild(item);
  });
  if (!found.length) {
    list.textContent = 'Nothing in the bank by that name.';
  }
})();
