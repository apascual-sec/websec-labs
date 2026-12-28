// Sends the tool's input to its service exactly as typed and shows what came back.
(function () {
  var form = document.getElementById('tool');
  var input = document.getElementById('input');
  var box = document.getElementById('answer');
  var status = document.getElementById('answer-status');
  var body = document.getElementById('answer-body');

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var kind = form.dataset.kind;
    var payload;
    if (kind === 'file') {
      payload = input.files[0];
      if (!payload) { return; }
    } else if (kind === 'form') {
      payload = 'note=' + encodeURIComponent(input.value);
    } else {
      payload = input.value;
    }
    fetch(form.dataset.endpoint, {method: 'POST', headers: {'Content-Type': form.dataset.type}, body: payload})
      .then(function (answer) {
        return answer.text().then(function (text) {
          box.hidden = false;
          status.textContent = 'Answer · HTTP ' + answer.status;
          body.textContent = text;
        });
      })
      .catch(function () {
        box.hidden = false;
        status.textContent = 'No answer';
        body.textContent = 'The request did not get through.';
      });
  });
})();
