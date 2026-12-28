// The password form gets its anti-CSRF token from /account/session.js (window.TENNER).
(function () {
  var field = document.getElementById('password-csrf');
  if (field && window.TENNER) { field.value = window.TENNER.csrf; }
})();
