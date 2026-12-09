/**
 * Contact form: inline validation + AJAX submit to the endpoint in the form's `action`
 * (site.json → form.endpoint, e.g. Formspree). Without JS the form posts normally.
 *
 * Error messages come from data-msg-* attributes rendered per language.
 * Preferred contact method (radio [data-method]): the chosen channel (phone / email) is required,
 * the other one optional.
 * Honeypot: if the hidden `_gotcha` field is filled, we pretend success and send nothing.
 */
const form = document.querySelector('[data-contact-form]');

if (form) {
  const success = document.querySelector('[data-form-success]');
  const alertBox = form.querySelector('[data-form-alert]');
  const submit = form.querySelector('[data-form-submit]');
  const submitLabel = form.querySelector('[data-submit-label]');
  const defaultLabel = submitLabel?.textContent;
  const fields = [...form.querySelectorAll('input:not([type="hidden"]):not([type="radio"]):not([name="_gotcha"]), select, textarea')];
  let submitted = false;

  const errorEl = (field) => document.getElementById(field.getAttribute('aria-describedby') || '');

  function messageFor(field) {
    const v = field.validity;
    if (v.valid) return '';
    if (v.valueMissing) return field.dataset.msgRequired || field.validationMessage;
    if (v.typeMismatch) return field.dataset.msgType || field.validationMessage;
    if (v.patternMismatch || v.tooShort) return field.dataset.msgPattern || field.validationMessage;
    return field.validationMessage;
  }

  function validate(field) {
    // Trim whitespace-only answers so "   " counts as empty
    if (field.type !== 'checkbox' && typeof field.value === 'string' && field.value.trim() === '' && field.value !== '') {
      field.value = '';
    }
    // Phone: require at least 8 digits regardless of formatting
    if (field.type === 'tel') {
      field.setCustomValidity('');
      const digits = field.value.replace(/\D/g, '').length;
      if (field.value && (digits < 8 || digits > 15)) field.setCustomValidity(field.dataset.msgPattern || 'Invalid');
    }
    const msg = field.validity.customError ? field.dataset.msgPattern : messageFor(field);
    const el = errorEl(field);
    if (msg) {
      field.setAttribute('aria-invalid', 'true');
      if (el) {
        el.textContent = msg;
        el.hidden = false;
      }
    } else {
      field.removeAttribute('aria-invalid');
      if (el) {
        el.textContent = '';
        el.hidden = true;
      }
    }
    return !msg;
  }

  /* Preferred contact method → which of phone / email is required */
  const channels = ['phone', 'email'];
  function applyMethod() {
    const method = form.querySelector('[data-method]:checked')?.dataset.method || 'phone';
    channels.forEach((name) => {
      const input = form.elements[name];
      const marker = form.querySelector(`[data-optional-for="${name}"]`);
      if (!input) return;
      input.required = name === method;
      if (marker) marker.hidden = input.required;
      if (submitted) validate(input);
    });
  }
  form.querySelectorAll('[data-method]').forEach((r) => r.addEventListener('change', applyMethod));
  applyMethod();

  // Validate on blur only after the first submit attempt (no nagging while typing)
  fields.forEach((field) => {
    const evt = field.type === 'checkbox' || field.tagName === 'SELECT' ? 'change' : 'input';
    field.addEventListener(evt, () => submitted && validate(field));
    field.addEventListener('blur', () => submitted && validate(field));
  });

  function showAlert(text) {
    alertBox.textContent = text;
    alertBox.hidden = !text;
  }

  function setBusy(busy) {
    submit.disabled = busy;
    submit.setAttribute('aria-busy', String(busy));
    submitLabel.textContent = busy ? form.dataset.labelSending : defaultLabel;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    submitted = true;
    showAlert('');

    const invalid = fields.filter((f) => !validate(f));
    if (invalid.length) {
      showAlert(form.dataset.msgSummary);
      invalid[0].focus();
      return;
    }

    const data = new FormData(form);
    const showSuccess = () => {
      form.hidden = true;
      success.hidden = false;
      success.focus();
    };

    if (data.get('_gotcha')) {
      showSuccess(); // bot — silently drop
      return;
    }

    if (/YOUR_FORM_ID/.test(form.action)) {
      console.warn('[form] Endpoint not configured: set form.endpoint in src/_data/site.json');
    }

    setBusy(true);
    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: data,
        headers: { Accept: 'application/json' },
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      form.reset();
      applyMethod();
      showSuccess();
    } catch (err) {
      console.error('[form]', err);
      showAlert(form.dataset.msgError);
    } finally {
      setBusy(false);
    }
  });

  /* Pre-select the service when arriving from a service section's "Discuss your project" link */
  const select = form.querySelector('select[name="service"]');
  document.querySelectorAll('[data-prefill-service]').forEach((link) =>
    link.addEventListener('click', () => {
      const opt = select?.querySelector(`option[data-slug="${link.dataset.prefillService}"]`);
      if (opt) {
        select.value = opt.value;
        if (submitted) validate(select);
      }
    })
  );
}
