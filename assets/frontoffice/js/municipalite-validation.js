(() => {
  'use strict';

  let errorId = 0;

  function validationMessage(field) {
    if (field.disabled || field.type === 'hidden' || field.closest('.d-none, [hidden]')) return '';

    const value = field.value.trim();
    const rules = (field.dataset.validate || '').split('|');
    if ((field.required || rules.includes('required')) && !value) {
      return 'Veuillez renseigner ce champ.';
    }
    if (!value) return '';

    if (field.type === 'tel') {
      let digits = value.replace(/\D/g, '');
      if (digits.startsWith('216') && digits.length === 11) digits = digits.slice(3);
      if (!/^\+?[0-9 () .-]+$/.test(value) || !/^[2-9][0-9]{7}$/.test(digits)) {
        return 'Saisissez un numéro tunisien de 8 chiffres, par exemple 20123456.';
      }
      return '';
    }
    for (const rule of rules) {
      if (rule === 'text' && !Number.isNaN(Number(value))) return 'Saisissez un texte, pas un nombre.';
      if (rule.startsWith('min:') && value.length < Number(rule.slice(4))) {
        return 'Saisissez au moins ' + rule.slice(4) + ' caractères.';
      }
    }
    if (field.validity.badInput || field.validity.typeMismatch) return 'La valeur saisie est invalide.';
    if (field.validity.rangeUnderflow || field.validity.rangeOverflow) return 'Choisissez une valeur dans la plage autorisée.';
    if (field.validity.stepMismatch) return 'Vérifiez le format du nombre.';
    if (field.validity.tooLong) return 'Le texte dépasse la longueur autorisée.';
    if (field.validity.patternMismatch) return 'Vérifiez le format de ce champ.';
    return '';
  }

  function displayMessage(field, message) {
    let error = field._municipaliteError;
    if (!error) {
      error = document.createElement('p');
      error.id = 'municipalite-error-' + (++errorId);
      error.className = 'field-error text-danger small js-municipalite-error';
      error.setAttribute('aria-live', 'polite');
      error.hidden = true;
      field.insertAdjacentElement('afterend', error);
      field._municipaliteError = error;
    }
    error.textContent = message;
    error.hidden = !message;
    field.classList.toggle('is-invalid', Boolean(message));
    if (message) {
      field.setAttribute('aria-invalid', 'true');
      const ids = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
      ids.add(error.id);
      field.setAttribute('aria-describedby', Array.from(ids).join(' '));
    } else {
      field.removeAttribute('aria-invalid');
      const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== error.id);
      if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
      else field.removeAttribute('aria-describedby');
    }
  }

  function initialize() {
    document.querySelectorAll('[data-municipalite-confirm]').forEach(button => {
      button.addEventListener('click', event => {
        if (!window.confirm(button.dataset.municipaliteConfirm)) event.preventDefault();
      });
    });
    document.querySelectorAll('form[data-municipalite-validation]').forEach(form => {
      // Les messages sont affichés par JavaScript sous les champs.
      form.noValidate = true;
      const fields = () => Array.from(form.querySelectorAll('input:not([type="hidden"]), select, textarea'));
      form.addEventListener('submit', event => {
        let firstInvalid = null;
        fields().forEach(field => {
          const message = validationMessage(field);
          displayMessage(field, message);
          if (message && !firstInvalid) firstInvalid = field;
        });
        if (firstInvalid) {
          event.preventDefault();
          firstInvalid.focus();
        }
      });
      ['input', 'change'].forEach(type => form.addEventListener(type, event => {
        const field = event.target;
        if (field._municipaliteError && !field._municipaliteError.hidden) displayMessage(field, validationMessage(field));
      }));
      form.addEventListener('focusout', event => {
        const field = event.target;
        if (field.matches('input:not([type="hidden"]), select, textarea')) displayMessage(field, validationMessage(field));
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
  else initialize();
})();
