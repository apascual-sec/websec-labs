// Forms that speak JSON. <form data-json="/room/api/thing" data-method="PATCH"> sends its fields
// as one JSON object. With data-raw="field", what is typed in that field is sent as it is.
// The answer is written into the element named by data-show, or the page is loaded again.
document.querySelectorAll('form[data-json]').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var body;
    if (form.dataset.raw) {
      body = form.elements[form.dataset.raw].value;
    } else {
      var fields = {};
      new FormData(form).forEach(function (value, name) { fields[name] = value; });
      body = JSON.stringify(fields);
    }
    fetch(form.dataset.json, { method: form.dataset.method || 'POST', headers: { 'Content-Type': 'application/json' }, body: body })
      .then(function (reply) { return reply.text(); })
      .then(function (text) {
        if (form.dataset.show) {
          document.getElementById(form.dataset.show).textContent = text;
        } else {
          location.reload();
        }
      });
  });
});
