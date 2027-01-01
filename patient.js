/* ==========================================================================
   Patient-Only Locked Viewer (Decrypts URL #p= token with ID Card + Phone)
   ========================================================================== */

(function () {
  'use strict';

  const lockScreen = document.getElementById('lock-screen');
  const patientView = document.getElementById('patient-view');
  const unlockForm = document.getElementById('unlock-form');
  const unlockIdInput = document.getElementById('unlock-id');
  const unlockPhoneInput = document.getElementById('unlock-phone');
  const unlockError = document.getElementById('unlock-error');
  const unlockBtn = document.getElementById('unlock-btn');
  const lockAgainBtn = document.getElementById('lock-again-btn');

  const pMainTitle = document.getElementById('p-main-title');
  const pPackTitle = document.getElementById('p-pack-title');
  const pFigMedabon = document.getElementById('p-fig-medabon');
  const pFigMisomife = document.getElementById('p-fig-misomife');
  const pPatientName = document.getElementById('p-patient-name');
  const pDose1 = document.getElementById('p-dose1');
  const pDose2 = document.getElementById('p-dose2');
  const pMethodLabel = document.getElementById('p-method-label');
  const pCardSublingual = document.getElementById('p-card-sublingual');
  const pCardVaginal = document.getElementById('p-card-vaginal');
  const pFollowup7d = document.getElementById('p-followup-7d');
  const pFollowup14d = document.getElementById('p-followup-14d');
  const pClinicLine = document.getElementById('p-clinic-line');

  const saveImageBtn = document.getElementById('save-image-btn');
  const printPdfBtn = document.getElementById('print-pdf-btn');
  const patientA4Sheet = document.getElementById('patient-a4-sheet');
  const imageModal = document.getElementById('image-modal');
  const closeImageModalBtn = document.getElementById('close-image-modal');
  const exportedPreviewImg = document.getElementById('exported-preview-img');
  const modalDownloadLink = document.getElementById('modal-download-link');

  let activePackMode = 'medabon';

  function getTokenFromHash() {
    const hash = window.location.hash || '';
    const match = hash.match(/[#&]p=([^&]+)/);
    return match ? decodeURIComponent(match[1]) : '';
  }

  function showError(msg) {
    if (!unlockError) return;
    unlockError.textContent = msg;
    unlockError.hidden = !msg;
  }

  function formatThaiDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-').map(Number);
    if (!y || !m || !d) return '';
    return new Intl.DateTimeFormat('th-TH', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(new Date(y, m - 1, d));
  }

  function formatThaiDateTime(dateStr, timeStr) {
    const dThai = formatThaiDate(dateStr);
    if (!dThai && !timeStr) return 'วันที่ .................. เวลา ........ น.';
    return `${dThai || 'วันที่ ..............'} เวลา ${timeStr ? timeStr + ' น.' : '........ น.'}`;
  }

  function renderPatientData(data) {
    activePackMode = data.pk === 'misomife' ? 'misomife' : 'medabon';

    if (pMainTitle) {
      pMainTitle.textContent =
        activePackMode === 'misomife'
          ? 'วิธีใช้ชุดยา Misomife-Fem Combo'
          : 'วิธีใช้ชุดยา Medabon (เมดาบอน)';
    }
    if (pPackTitle) {
      pPackTitle.textContent =
        activePackMode === 'misomife'
          ? 'ส่วนประกอบในแผงยา Misomife-Fem (5 เม็ด)'
          : 'ส่วนประกอบในแผงยา Medabon (5 เม็ด)';
    }
    if (pFigMedabon) pFigMedabon.hidden = activePackMode !== 'medabon';
    if (pFigMisomife) pFigMisomife.hidden = activePackMode !== 'misomife';

    if (pPatientName) pPatientName.textContent = data.n || '........................................';
    if (pDose1) pDose1.textContent = formatThaiDateTime(data.d1d, data.d1t);
    if (pDose2) pDose2.textContent = formatThaiDateTime(data.d2d, data.d2t);

    if (pCardSublingual) pCardSublingual.hidden = data.m !== 'm_sublingual';
    if (pCardVaginal) pCardVaginal.hidden = data.m !== 'm_vaginal';
    if (pMethodLabel) {
      if (data.m === 'm_sublingual') pMethodLabel.textContent = 'อมใต้ลิ้น (4 เม็ด)';
      else if (data.m === 'm_vaginal') pMethodLabel.textContent = 'สอดช่องคลอด (4 เม็ด)';
      else pMethodLabel.textContent = 'ตามคำแนะนำแพทย์';
    }

    if (pFollowup7d) pFollowup7d.textContent = formatThaiDate(data.f7) || '................................................';
    if (pFollowup14d) pFollowup14d.textContent = formatThaiDate(data.f14) || '................................................';
    // Highlight only the dates that are filled in
    pDose1?.classList.toggle('has-date', Boolean(data.d1d || data.d1t));
    pDose2?.classList.toggle('has-date', Boolean(data.d2d || data.d2t));
    pFollowup7d?.classList.toggle('has-date', Boolean(data.f7));
    pFollowup14d?.classList.toggle('has-date', Boolean(data.f14));
    if (pClinicLine) pClinicLine.textContent = data.ln || '@166oouft';
    renderReportButtons(data);
  }

  // Report buttons: open the clinic's LINE chat with the message already typed
  const reportLinks = document.querySelectorAll('[data-report]');
  // Always the account the staff system uses (LINE_OA in staff/inc/line.php), whichever contact the link shows
  const REPORT_LINE = '@591ufnto';
  let reportName = '';

  function reportUrl(what) {
    const when = new Intl.DateTimeFormat('th-TH', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date());
    const text = [what, reportName && `ชื่อ: ${reportName}`, `กดแจ้งเมื่อ: ${when} น.`].filter(Boolean).join('\n');
    return `https://line.me/R/oaMessage/${encodeURIComponent(REPORT_LINE)}/?${encodeURIComponent(text)}`;
  }

  function renderReportButtons(data) {
    reportName = data.n || '';
    reportLinks.forEach((a) => { a.href = reportUrl(a.dataset.report); });
  }

  // Refresh the time in the message at the moment of pressing
  reportLinks.forEach((a) => {
    a.addEventListener('click', () => { a.href = reportUrl(a.dataset.report); });
  });

  const token = getTokenFromHash();
  if (!token) {
    showError('ลิงก์ไม่ถูกต้องหรือไม่ครบถ้วน กรุณาขอลิงก์ใหม่จากคลินิกหมอศุภโชค แก้งคร้อ');
    if (unlockBtn) unlockBtn.disabled = true;
  }

  if (unlockForm) {
    unlockForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      showError('');

      if (!token) {
        showError('ไม่พบข้อมูลเอกสารในลิงก์นี้ กรุณาติดต่อคลินิกหมอศุภโชค แก้งคร้อ');
        return;
      }

      const rawId = unlockIdInput?.value || '';
      const rawPhone = unlockPhoneInput?.value || '';

      const origText = unlockBtn.textContent;
      unlockBtn.disabled = true;
      unlockBtn.textContent = 'กำลังตรวจสอบข้อมูล...';

      try {
        const data = await window.PatientLinkCrypto.decryptPatientPayload(token, rawId, rawPhone);
        renderPatientData(data);
        if (lockScreen) lockScreen.hidden = true;
        if (patientView) patientView.hidden = false;
        window.scrollTo({ top: 0, behavior: 'instant' });
      } catch (err) {
        if (err?.message === 'SECURE_CONTEXT_REQUIRED') {
          showError('กรุณาเปิดลิงก์ผ่านเบราว์เซอร์ปกติ (HTTPS) เพื่อยืนยันตัวตน');
        } else {
          showError('เลขบัตรประชาชนหรือเบอร์โทรศัพท์ไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง หรือติดต่อคลินิกหมอศุภโชค แก้งคร้อ');
        }
      } finally {
        unlockBtn.disabled = false;
        unlockBtn.textContent = origText;
      }
    });
  }

  if (lockAgainBtn) {
    lockAgainBtn.addEventListener('click', () => {
      if (unlockIdInput) unlockIdInput.value = '';
      if (unlockPhoneInput) unlockPhoneInput.value = '';
      if (patientView) patientView.hidden = true;
      if (lockScreen) lockScreen.hidden = false;
      showError('');
    });
  }

  if (printPdfBtn) {
    printPdfBtn.addEventListener('click', () => window.print());
  }

  if (closeImageModalBtn && imageModal) {
    closeImageModalBtn.addEventListener('click', () => {
      imageModal.hidden = true;
    });
    imageModal.addEventListener('click', (e) => {
      if (e.target === imageModal) imageModal.hidden = true;
    });
  }

  function isMobileDevice() {
    return /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
  }

  if (saveImageBtn && patientA4Sheet) {
    saveImageBtn.addEventListener('click', async () => {
      if (typeof window.html2canvas !== 'function') {
        alert('ไม่พบไลบรารีสำหรับบันทึกภาพ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่อีกครั้ง');
        return;
      }
      const origHTML = saveImageBtn.innerHTML;
      saveImageBtn.disabled = true;
      saveImageBtn.textContent = 'กำลังสร้างรูปภาพ...';
      patientA4Sheet.classList.add('export-mode');

      try {
        await new Promise((r) => setTimeout(r, 100));
        const canvas = await window.html2canvas(patientA4Sheet, {
          scale: 2.5,
          width: 794,
          height: Math.max(1122, patientA4Sheet.offsetHeight),
          windowWidth: 1200,
          backgroundColor: '#FFFFFF',
          useCORS: true,
          logging: false,
        });

        const fileName =
          activePackMode === 'misomife'
            ? 'misomife-fem-guide-A4.png'
            : 'medabon-guide-A4.png';

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png', 1.0));
        const dataUrl = canvas.toDataURL('image/png', 1.0);

        if (isMobileDevice() && blob && navigator.canShare) {
          const pngFile = new File([blob], fileName, { type: 'image/png' });
          if (navigator.canShare({ files: [pngFile] })) {
            try {
              await navigator.share({
                files: [pngFile],
                title: 'คำแนะนำการใช้ยา คลินิกหมอศุภโชค แก้งคร้อ',
              });
              return;
            } catch (shareErr) {
              if (shareErr?.name === 'AbortError') return;
            }
          }
        }

        if (isMobileDevice() && imageModal && exportedPreviewImg && modalDownloadLink) {
          exportedPreviewImg.src = dataUrl;
          modalDownloadLink.href = dataUrl;
          modalDownloadLink.download = fileName;
          imageModal.hidden = false;
          return;
        }

        const link = document.createElement('a');
        link.download = fileName;
        link.href = dataUrl;
        document.body.appendChild(link);
        link.click();
        link.remove();
      } catch (err) {
        console.error('Export PNG failed:', err);
        alert('เกิดข้อผิดพลาดในการสร้างรูปภาพ กรุณาลองใหม่อีกครั้ง');
      } finally {
        patientA4Sheet.classList.remove('export-mode');
        saveImageBtn.disabled = false;
        saveImageBtn.innerHTML = origHTML;
      }
    });
  }
})();
