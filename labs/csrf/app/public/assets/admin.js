// Operator console: the role buttons in the members table.
document.querySelectorAll('button[data-member]').forEach(function (button) {
  button.addEventListener('click', function () {
    location = '/admin/members/role?member=' + encodeURIComponent(button.dataset.member)
             + '&role=' + encodeURIComponent(button.dataset.role);
  });
});
