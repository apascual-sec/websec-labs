// Members directory: filter the cards as you type.
(function () {
  var box = document.getElementById('member-filter');
  if (!box) return;
  box.addEventListener('input', function () {
    var wanted = box.value.trim().toLowerCase();
    document.querySelectorAll('#member-list .member-card').forEach(function (card) {
      card.hidden = wanted !== '' && card.textContent.toLowerCase().indexOf(wanted) === -1;
    });
  });
})();
