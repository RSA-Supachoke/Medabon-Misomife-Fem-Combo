// Save as PNG and print for contraception.html.
(function () {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const sheet = $('cc-sheet');
  const btn = $('save-image-btn');
  const modal = $('image-modal');
  const fileName = 'contraception-guide-A4.png';

  $('print-pdf-btn').addEventListener('click', () => window.print());
  modal.addEventListener('click', (e) => { if (e.target === modal || e.target === $('close-image-modal')) modal.hidden = true; });

  btn.addEventListener('click', async () => {
    const label = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'กำลังสร้างรูปภาพ...';
    sheet.classList.add('export-mode');
    try {
      await new Promise((r) => setTimeout(r, 100));
      const canvas = await window.html2canvas(sheet, {
        scale: 2.5, width: 794, height: Math.max(1122, sheet.offsetHeight), windowWidth: 1200, backgroundColor: '#FFFFFF', logging: false,
      });
      const url = canvas.toDataURL('image/png');
      if (/iPhone|iPad|iPod|Android/i.test(navigator.userAgent)) {
        const blob = await new Promise((r) => canvas.toBlob(r, 'image/png'));
        const file = new File([blob], fileName, { type: 'image/png' });
        if (navigator.canShare?.({ files: [file] })) {
          try { await navigator.share({ files: [file] }); return; }
          catch (err) { if (err?.name === 'AbortError') return; }
        }
        $('exported-preview-img').src = url;
        $('modal-download-link').href = url;
        modal.hidden = false;
        return;
      }
      const a = document.createElement('a');
      a.download = fileName;
      a.href = url;
      a.click();
    } catch (err) {
      console.error('Export PNG failed:', err);
      alert('สร้างรูปภาพไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
    } finally {
      sheet.classList.remove('export-mode');
      btn.disabled = false;
      btn.textContent = label;
    }
  });
})();
