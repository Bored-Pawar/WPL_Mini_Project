/* validation.js — Basic form validation */

function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return false;

  let valid = true;

  // Clear previous errors
  form.querySelectorAll('.error-msg').forEach(el => el.classList.remove('visible'));
  form.querySelectorAll('input, select, textarea').forEach(el => el.style.borderColor = '');

  form.querySelectorAll('[data-required]').forEach(field => {
    const val = field.value.trim();
    const errId = field.dataset.errId;
    const errEl = errId ? document.getElementById(errId) : null;

    if (!val) {
      valid = false;
      field.style.borderColor = '#e74c3c';
      if (errEl) { errEl.textContent = 'This field is required.'; errEl.classList.add('visible'); }
    } else if (field.dataset.type === 'email' && !isValidEmail(val)) {
      valid = false;
      field.style.borderColor = '#e74c3c';
      if (errEl) { errEl.textContent = 'Enter a valid email address.'; errEl.classList.add('visible'); }
    } else if (field.dataset.type === 'minlen') {
      const min = parseInt(field.dataset.min || 6);
      if (val.length < min) {
        valid = false;
        field.style.borderColor = '#e74c3c';
        if (errEl) { errEl.textContent = `Minimum ${min} characters required.`; errEl.classList.add('visible'); }
      }
    }
  });

  return valid;
}

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Attach to all .validated-form elements on load
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.validated-form').forEach(form => {
    form.addEventListener('submit', e => {
      if (!validateForm(form.id)) {
        e.preventDefault();
      }
    });
  });
});
