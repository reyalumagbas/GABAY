// toggle-password.js
// Reusable show/hide toggle for password fields.
// Works with any <button class="toggle-visibility" data-target="fieldId">
// next to a <input type="password" id="fieldId">.

document.querySelectorAll('.toggle-visibility').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var input = document.getElementById(btn.dataset.target);
    if (!input) return;

    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
  });
});