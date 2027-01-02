// Staff bar above the patient's form (the form itself is ../intake/app.js).
(function () {
  'use strict';
  const boot = document.getElementById('intake-boot');
  const copy = document.getElementById('staff-copy-link');
  const msg = document.getElementById('staff-link-msg');
  const del = document.getElementById('staff-delete');
  if (del) del.addEventListener('submit', (e) => { if (!confirm('ลบแบบฟอร์มของคนไข้รายนี้?')) e.preventDefault(); });
  const review = document.getElementById('staff-review');
  if (review) review.addEventListener('submit', (e) => {
    const n = Number(review.dataset.alerts);
    if (n && !confirm(`มีข้อควรระวัง ${n} ข้อ ยืนยันว่าแพทย์ตรวจแล้วและใช้ยาได้?`)) e.preventDefault();
  });
  if (copy) copy.addEventListener('click', async () => {
    try {
      const res = await fetch('intake.php?id=' + boot.dataset.id, { method: 'POST', body: new URLSearchParams({ csrf: boot.dataset.csrf, do: 'link' }) });
      const url = new URL('../intake/', location.href);
      url.hash = 'e=' + (await res.json()).token;
      await navigator.clipboard.writeText(url.toString());
      msg.textContent = 'คัดลอกลิงก์แล้ว คนไข้เปิดด้วยเลขบัตรประชาชน';
    } catch {
      msg.textContent = 'คัดลอกไม่สำเร็จ กรุณาเปิดหน้านี้ใหม่แล้วลองอีกครั้ง';
    }
  });
})();
