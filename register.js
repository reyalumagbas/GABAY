// register.js
// Registration-page-only behavior. Password visibility toggling lives in
// toggle-password.js since login.php shares that same control.

document.addEventListener('DOMContentLoaded', function () {
  var form = document.querySelector('.form-card form');
  var password = document.getElementById('password');
  var confirmPassword = document.getElementById('confirmPassword');

  if (!form || !password || !confirmPassword) return;

  function checkMatch() {
    if (confirmPassword.value && confirmPassword.value !== password.value) {
      confirmPassword.setCustomValidity('Passwords do not match.');
    } else {
      confirmPassword.setCustomValidity('');
    }
  }

  password.addEventListener('input', checkMatch);
  confirmPassword.addEventListener('input', checkMatch);
});