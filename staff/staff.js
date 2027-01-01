(function () {
  'use strict';
  const $ = (id) => document.getElementById(id);

  document.querySelectorAll('form[data-confirm]').forEach((f) => {
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
  });

  // Follow-up page: fetch a phone number on request (each one is audit-logged).
  document.querySelectorAll('[data-phone]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try {
        const body = new URLSearchParams({ csrf: btn.form.elements.csrf.value, do: 'reveal' });
        const res = await fetch('view.php?id=' + btn.dataset.phone, { method: 'POST', body });
        if (!res.ok || !(res.headers.get('content-type') || '').includes('json')) throw new Error('session');
        const a = document.createElement('a');
        a.className = 'btn ghost';
        a.textContent = (await res.json()).ph;
        a.href = 'tel:' + a.textContent;
        btn.replaceWith(a);
      } catch {
        $('fu-msg').textContent = 'ดูเบอร์ไม่สำเร็จ กรุณาเข้าสู่ระบบใหม่แล้วลองอีกครั้ง';
        $('fu-msg').hidden = false;
        btn.disabled = false;
      }
    });
  });

  const record = $('record');
  if (!record) return;

  async function ask(action) {
    const body = new URLSearchParams({ csrf: record.dataset.csrf, do: action });
    const res = await fetch(location.href, { method: 'POST', body });
    if (!res.ok || !(res.headers.get('content-type') || '').includes('json')) throw new Error('session');
    return res.json();
  }
  function guard(btn, fn) {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      $('msg').textContent = '';
      try { await fn(); } catch { $('msg').textContent = 'ทำรายการไม่สำเร็จ กรุณาเข้าสู่ระบบใหม่แล้วลองอีกครั้ง'; }
      btn.disabled = false;
    });
  }

  guard($('btn-reveal'), async () => {
    const r = await ask('reveal');
    $('v-id').textContent = r.id;
    $('v-ph').textContent = r.ph;
  });
  guard($('btn-link'), async () => {
    const r = await ask('link');
    const token = await window.PatientLinkCrypto.encryptPatientPayload(r.payload, r.id, r.ph);
    const url = new URL('../patient.html', location.href);
    url.hash = 'p=' + token;
    $('link-out').value = url.toString();
    $('link-box').hidden = false;
  });
  guard($('btn-copy'), async () => {
    await navigator.clipboard.writeText($('link-out').value);
    $('msg').textContent = 'คัดลอกลิงก์แล้ว';
  });
})();
