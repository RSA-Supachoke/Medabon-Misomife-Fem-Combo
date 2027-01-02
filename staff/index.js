// Front page: copy the blank OPD link, or one patient's own link to finish their form.
(function () {
  'use strict';
  const msg = document.getElementById('copy-msg');
  function say(text, bad) {
    msg.textContent = text;
    msg.className = bad ? 'err' : 'ok';
    msg.hidden = false;
  }
  async function copy(text, done) {
    try { await navigator.clipboard.writeText(text); say(done); }
    catch { prompt('คัดลอกลิงก์นี้', text); }
  }
  const form = new URL('../intake/', location.href);
  document.getElementById('btn-blank').addEventListener('click', () => copy(form.toString(), 'คัดลอกลิงก์ OPD แล้ว วางส่งให้คนไข้ในแชท LINE'));
  document.querySelectorAll('[data-copy-intake]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      try {
        const res = await fetch('intake.php?id=' + btn.dataset.copyIntake, { method: 'POST', body: new URLSearchParams({ csrf: btn.dataset.csrf, do: 'link' }) });
        const { token } = await res.json();
        if (!token) throw new Error('session');
        const url = new URL(form);
        url.hash = 'e=' + token;
        await copy(url.toString(), 'คัดลอกลิงก์ของคนไข้รายนี้แล้ว คนไข้เปิดด้วยเลขบัตรประชาชน');
      } catch { say('คัดลอกไม่สำเร็จ กรุณาเปิดหน้านี้ใหม่แล้วลองอีกครั้ง', true); }
      btn.disabled = false;
    });
  });
})();
