(function () {
  'use strict';
  const box = document.getElementById('blank-link');
  box.value = new URL('../intake/', location.href).toString();
  document.getElementById('btn-blank').addEventListener('click', async () => {
    const msg = document.getElementById('blank-msg');
    try { await navigator.clipboard.writeText(box.value); msg.textContent = 'คัดลอกแล้ว'; }
    catch { box.select(); msg.textContent = 'กด Ctrl+C หรือ Cmd+C เพื่อคัดลอก'; }
  });
})();
