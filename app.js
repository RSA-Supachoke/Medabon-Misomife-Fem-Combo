/* ==========================================================================
   Medabon / Misomife-Fem A4 Single-Page Handout — Interactive Logic
   ========================================================================== */

(function () {
  'use strict';

  const printBtn = document.getElementById('print-pdf-btn');
  const saveImageBtn = document.getElementById('save-image-btn');
  const resetBtn = document.getElementById('reset-fields-btn');
  const a4Sheet = document.querySelector('.a4-sheet');
  const imageModal = document.getElementById('image-modal');
  const closeImageModalBtn = document.getElementById('close-image-modal');
  const exportedPreviewImg = document.getElementById('exported-preview-img');
  const modalDownloadLink = document.getElementById('modal-download-link');
  const customPhotoInput = document.getElementById('custom-photo-input');
  const medabonPhoto = document.getElementById('medabon-photo');
  const misomifePhoto = document.getElementById('misomife-photo');
  const figMedabon = document.getElementById('fig-medabon');
  const figMisomife = document.getElementById('fig-misomife');
  const sheetMainTitle = document.getElementById('sheet-main-title');
  const packBoxTitle = document.getElementById('pack-box-title');
  const packSwitchBtns = document.querySelectorAll('[data-pack-mode]');

  const dose1Date = document.getElementById('dose1-date');
  const dose1Time = document.getElementById('dose1-time');
  const dose2Date = document.getElementById('dose2-date');
  const dose2Time = document.getElementById('dose2-time');
  const followup7dDate = document.getElementById('followup-7d-date');
  const followup14dDate = document.getElementById('followup-14d-date');

  const dose1DateDisplay = document.getElementById('dose1-date-display');
  const dose1TimeDisplay = document.getElementById('dose1-time-display');
  const dose2DateDisplay = document.getElementById('dose2-date-display');
  const dose2TimeDisplay = document.getElementById('dose2-time-display');
  const followup7dDateDisplay = document.getElementById('followup-7d-date-display');
  const followup14dDateDisplay = document.getElementById('followup-14d-date-display');

  const dose1Print = document.getElementById('dose1-print');
  const dose2Print = document.getElementById('dose2-print');
  const followup7dPrint = document.getElementById('followup-7d-print');
  const followup14dPrint = document.getElementById('followup-14d-print');
  const patientNameInput = document.getElementById('patient-name-input');
  const patientNamePrint = document.getElementById('patient-name-print');

  const textInputs = document.querySelectorAll('[data-field]');
  const methodCheckboxes = document.querySelectorAll('[data-check]');
  const step2PickBtns = document.querySelectorAll('[data-pick-method]');
  const methodPlaceholder = document.getElementById('method-placeholder');
  const cardSublingual = document.getElementById('card-m_sublingual');
  const cardVaginal = document.getElementById('card-m_vaginal');
  const linePickBtns = document.querySelectorAll('[data-line-id]');
  const clinicLinePrint = document.getElementById('clinic-line-print');

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function toDateStr(d) {
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  }

  function formatThaiDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-').map(Number);
    if (!y || !m || !d) return '';
    const dt = new Date(y, m - 1, d);
    return new Intl.DateTimeFormat('th-TH', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(dt);
  }

  function setDisplayBadge(el, text, placeholder) {
    if (!el) return;
    if (text) {
      el.textContent = text;
      el.classList.remove('is-empty');
    } else {
      el.textContent = placeholder;
      el.classList.add('is-empty');
    }
  }

  function syncPrintDisplays() {
    if (patientNamePrint) {
      const nameVal = patientNameInput?.value?.trim();
      patientNamePrint.textContent = nameVal || '........................................';
    }

    const d1Thai = formatThaiDate(dose1Date?.value);
    const t1Val = dose1Time?.value;
    setDisplayBadge(dose1DateDisplay, d1Thai, 'เลือกวันที่');
    setDisplayBadge(dose1TimeDisplay, t1Val ? `${t1Val} น.` : '', 'เลือกเวลา');

    const d2Thai = formatThaiDate(dose2Date?.value);
    const t2Val = dose2Time?.value;
    setDisplayBadge(dose2DateDisplay, d2Thai, 'เลือกวันที่');
    setDisplayBadge(dose2TimeDisplay, t2Val ? `${t2Val} น.` : '', 'เลือกเวลา');

    const f7Thai = formatThaiDate(followup7dDate?.value);
    const f14Thai = formatThaiDate(followup14dDate?.value);
    setDisplayBadge(followup7dDateDisplay, f7Thai, 'เลือกวันที่');
    setDisplayBadge(followup14dDateDisplay, f14Thai, 'เลือกวันที่');

    if (dose1Print) {
      if (d1Thai || t1Val) {
        dose1Print.textContent = `${d1Thai || 'วันที่ ..............'} เวลา ${t1Val ? t1Val + ' น.' : '........ น.'}`;
      } else {
        dose1Print.textContent = 'วันที่ .................. เวลา ........ น.';
      }
    }

    if (dose2Print) {
      if (d2Thai || t2Val) {
        dose2Print.textContent = `${d2Thai || 'วันที่ ..............'} เวลา ${t2Val ? t2Val + ' น.' : '........ น.'}`;
      } else {
        dose2Print.textContent = 'วันที่ .................. เวลา ........ น.';
      }
    }

    if (followup7dPrint) {
      followup7dPrint.textContent = f7Thai || '................................................';
    }

    if (followup14dPrint) {
      followup14dPrint.textContent = f14Thai || '................................................';
    }
  }

  // Ensure clicking anywhere on a Thai date/time wrapper opens the native picker smoothly
  document.querySelectorAll('.thai-picker-wrap').forEach((wrap) => {
    wrap.addEventListener('click', () => {
      const inp = wrap.querySelector('.thai-picker-native');
      if (inp && typeof inp.showPicker === 'function') {
        try {
          inp.showPicker();
        } catch {
          inp.focus();
        }
      }
    });
  });

  // Automatically calculate Follow-up 1 (+7 days) & Follow-up 2 (+14 days) dates from Dose 2 date
  function updateFollowupFromDose2() {
    if (dose2Date?.value) {
      const [y, m, d] = dose2Date.value.split('-').map(Number);
      if (y && m && d) {
        const f7 = new Date(y, m - 1, d + 7);
        const f14 = new Date(y, m - 1, d + 14);
        if (followup7dDate) followup7dDate.value = toDateStr(f7);
        if (followup14dDate) followup14dDate.value = toDateStr(f14);
      }
    }
    syncPrintDisplays();
  }

  if (patientNameInput) {
    patientNameInput.addEventListener('input', syncPrintDisplays);
    patientNameInput.addEventListener('change', syncPrintDisplays);
  }
  if (dose1Date) {
    dose1Date.addEventListener('input', syncPrintDisplays);
    dose1Date.addEventListener('change', syncPrintDisplays);
  }
  if (dose1Time) {
    dose1Time.addEventListener('input', syncPrintDisplays);
    dose1Time.addEventListener('change', syncPrintDisplays);
  }
  if (dose2Date) {
    dose2Date.addEventListener('input', updateFollowupFromDose2);
    dose2Date.addEventListener('change', updateFollowupFromDose2);
  }
  if (dose2Time) {
    dose2Time.addEventListener('input', syncPrintDisplays);
    dose2Time.addEventListener('change', syncPrintDisplays);
  }
  [followup7dDate, followup14dDate].forEach((el) => {
    if (el) {
      el.addEventListener('input', syncPrintDisplays);
      el.addEventListener('change', syncPrintDisplays);
    }
  });

  // Switch between Medabon and Misomife-Fem
  let currentPackMode = 'medabon';
  function setPackMode(mode) {
    currentPackMode = mode === 'misomife' ? 'misomife' : 'medabon';
    packSwitchBtns.forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.packMode === currentPackMode);
    });
    if (figMedabon) figMedabon.hidden = currentPackMode !== 'medabon';
    if (figMisomife) figMisomife.hidden = currentPackMode !== 'misomife';

    if (sheetMainTitle) {
      sheetMainTitle.textContent =
        currentPackMode === 'misomife'
          ? 'วิธีใช้ชุดยา Misomife-Fem Combo'
          : 'วิธีใช้ชุดยา Medabon (เมดาบอน)';
    }
    if (packBoxTitle) {
      packBoxTitle.textContent =
        currentPackMode === 'misomife'
          ? 'ส่วนประกอบในแผงยา Misomife-Fem (5 เม็ด)'
          : 'ส่วนประกอบในแผงยา Medabon (5 เม็ด)';
    }
  }

  packSwitchBtns.forEach((btn) => {
    btn.addEventListener('click', () => setPackMode(btn.dataset.packMode));
  });

  // Reveal ONLY the selected Step 2 method (sublingual OR vaginal)
  let selectedMethod = null;

  function setSelectedMethod(methodKey) {
    selectedMethod = methodKey;
    methodCheckboxes.forEach((cb) => {
      cb.checked = cb.dataset.check === methodKey;
    });
    step2PickBtns.forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.pickMethod === methodKey);
    });
    if (methodPlaceholder) methodPlaceholder.hidden = Boolean(methodKey);
    if (cardSublingual) cardSublingual.hidden = methodKey !== 'm_sublingual';
    if (cardVaginal) cardVaginal.hidden = methodKey !== 'm_vaginal';
  }

  methodCheckboxes.forEach((cb) => {
    cb.addEventListener('change', () => {
      setSelectedMethod(cb.checked ? cb.dataset.check : null);
    });
  });

  step2PickBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const key = btn.dataset.pickMethod;
      setSelectedMethod(selectedMethod === key ? null : key);
    });
  });

  // Selectable clinic LINE ID (@166oouft or @591ufnto)
  function setSelectedLineId(lineId) {
    linePickBtns.forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.lineId === lineId);
    });
    if (clinicLinePrint) {
      clinicLinePrint.textContent = lineId;
    }
  }

  linePickBtns.forEach((btn) => {
    btn.addEventListener('click', () => setSelectedLineId(btn.dataset.lineId));
  });

  // Allow replacing the currently displayed pack photo with a custom photo
  if (customPhotoInput && medabonPhoto) {
    customPhotoInput.addEventListener('change', (e) => {
      const file = e.target.files?.[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (ev) => {
        if (typeof ev.target?.result === 'string') {
          const targetImg = currentPackMode === 'misomife' && misomifePhoto ? misomifePhoto : medabonPhoto;
          targetImg.src = ev.target.result;
        }
      };
      reader.readAsDataURL(file);
    });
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

  if (saveImageBtn && a4Sheet) {
    saveImageBtn.addEventListener('click', async () => {
      if (typeof window.html2canvas !== 'function') {
        alert('ไม่พบไลบรารีสำหรับบันทึกภาพ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่อีกครั้ง');
        return;
      }

      const origHTML = saveImageBtn.innerHTML;
      saveImageBtn.disabled = true;
      saveImageBtn.textContent = 'กำลังสร้างรูปภาพ...';

      syncPrintDisplays();
      a4Sheet.classList.add('export-mode');

      try {
        await new Promise((r) => setTimeout(r, 100));
        const canvas = await window.html2canvas(a4Sheet, {
          scale: 2.5,
          width: 794,
          height: 1122,
          windowWidth: 1200,
          backgroundColor: '#FFFFFF',
          useCORS: true,
          logging: false,
        });

        const fileName =
          currentPackMode === 'misomife'
            ? 'misomife-fem-guide-A4.png'
            : 'medabon-guide-A4.png';

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png', 1.0));
        const dataUrl = canvas.toDataURL('image/png', 1.0);

        // On iPhone / Android: open native Share Sheet so user can tap "Save Image" to Photos or send via LINE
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
              // If user cancelled share sheet, don't force an extra popup
              if (shareErr?.name === 'AbortError') return;
            }
          }
        }

        // Mobile fallback: show preview modal so user can long-press -> "Save to Photos"
        if (isMobileDevice() && imageModal && exportedPreviewImg && modalDownloadLink) {
          exportedPreviewImg.src = dataUrl;
          modalDownloadLink.href = dataUrl;
          modalDownloadLink.download = fileName;
          imageModal.hidden = false;
          return;
        }

        // Desktop: instant PNG download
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
        a4Sheet.classList.remove('export-mode');
        saveImageBtn.disabled = false;
        saveImageBtn.innerHTML = origHTML;
      }
    });
  }

  if (printBtn) {
    printBtn.addEventListener('click', () => {
      syncPrintDisplays();
      window.print();
    });
  }

  if (resetBtn) {
    resetBtn.addEventListener('click', () => {
      [dose1Date, dose1Time, dose2Date, dose2Time, followup7dDate, followup14dDate].forEach((el) => {
        if (el) el.value = '';
      });
      textInputs.forEach((inp) => { inp.value = ''; });
      setSelectedMethod(null);
      syncPrintDisplays();
    });
  }

  setPackMode('medabon');
  syncPrintDisplays();
})();
