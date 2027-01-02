// Adds a show/hide (eye) button to every password box on the page.
(function () {
  'use strict';
  const EYE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>';
  document.querySelectorAll('input[type="password"]').forEach((input) => {
    input.setAttribute('aria-label', input.closest('label').firstChild.textContent.trim());
    const box = document.createElement('span');
    box.className = 'pw';
    input.before(box);
    const btn = document.createElement('button');
    box.append(input, btn);
    btn.type = 'button';
    btn.innerHTML = EYE;
    const show = (on) => {
      input.type = on ? 'text' : 'password';
      btn.classList.toggle('on', on);
      btn.title = on ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน';
      btn.setAttribute('aria-label', btn.title);
    };
    show(false);
    btn.addEventListener('click', () => { show(input.type === 'password'); input.focus(); });
    // Hidden again before sending, so the browser treats it as a password.
    input.form.addEventListener('submit', () => show(false));
  });
})();
