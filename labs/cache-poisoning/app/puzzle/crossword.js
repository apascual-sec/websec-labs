// The Thursday crossword. Squares take one letter, move on by themselves and say when the grid is right.
(function () {
  var squares = Array.prototype.slice.call(document.querySelectorAll('#grid input'));
  squares.forEach(function (square, index) {
    square.addEventListener('input', function () {
      square.value = square.value.toUpperCase().replace(/[^A-Z]/g, '');
      if (square.value && squares[index + 1]) { squares[index + 1].focus(); }
      var right = squares.every(function (each) { return each.value === each.dataset.letter; });
      document.getElementById('solved').textContent = right ? 'That is this week’s grid. The answers are printed on Thursday.' : '';
    });
  });
})();
