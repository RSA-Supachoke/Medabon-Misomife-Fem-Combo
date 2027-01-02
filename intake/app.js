(function () {
  'use strict';

  const CONFIG = window.CLINIC_CONFIG || {};
  // staff/intake.php serves this same form with a #intake-boot element
  const BOOT = document.getElementById('intake-boot');
  const STAFF = Boolean(BOOT);

  // The saved form being edited. The ID number is kept in memory only.
  const session = { token: '', id: '', ver: 0, ref: '', sent: '', edited: '' };
  const changedPhotos = new Set();
  const savedSigs = { 5: '', 6: '' };
  let dirty = false;

  const THAI_MONTHS = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
  ];

  // Store compressed base64 images in memory only (never in localStorage for privacy)
  const uploadedPhotos = {
    1: null,
    2: null,
    3: null,
    4: null
  };

  let patientSigPad = null;
  let guardianSigPad = null;

  /* ========================================================================
     Helpers
  ======================================================================== */
  function $(id) {
    return document.getElementById(id);
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(msg, durationMs = 3400) {
    const toast = $('toast');
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('show');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
      toast.classList.remove('show');
    }, durationMs);
  }

  function formatThaiDate(dateObj) {
    const d = String(dateObj.getDate()).padStart(2, '0');
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const yBE = dateObj.getFullYear() + 543;
    return `${d}/${m}/${yBE}`;
  }

  function formatThaiDateLong(dateObj) {
    return `${dateObj.getDate()} ${THAI_MONTHS[dateObj.getMonth()]} ${dateObj.getFullYear() + 543}`;
  }

  function isValidCalendarDate(yearCE, month1to12, day) {
    const dt = new Date(yearCE, month1to12 - 1, day);
    return (
      dt.getFullYear() === yearCE &&
      dt.getMonth() === month1to12 - 1 &&
      dt.getDate() === day
    );
  }

  function validateThaiNationalId(raw) {
    const digits = (raw || '').replace(/\D/g, '');
    if (digits.length !== 13) return false;
    let sum = 0;
    for (let i = 0; i < 12; i++) {
      sum += parseInt(digits.charAt(i), 10) * (13 - i);
    }
    const check = (11 - (sum % 11)) % 10;
    return check === parseInt(digits.charAt(12), 10);
  }

  function formatThaiIdInput(val) {
    const d = val.replace(/\D/g, '').slice(0, 13);
    if (d.length <= 1) return d;
    if (d.length <= 5) return `${d.slice(0, 1)}-${d.slice(1)}`;
    if (d.length <= 10) return `${d.slice(0, 1)}-${d.slice(1, 5)}-${d.slice(5)}`;
    if (d.length <= 12) return `${d.slice(0, 1)}-${d.slice(1, 5)}-${d.slice(5, 10)}-${d.slice(10)}`;
    return `${d.slice(0, 1)}-${d.slice(1, 5)}-${d.slice(5, 10)}-${d.slice(10, 12)}-${d.slice(12)}`;
  }

  function getRadioValue(name) {
    const el = document.querySelector(`input[name="${name}"]:checked`);
    return el ? el.value : '';
  }

  function getCheckboxValues(name) {
    return Array.from(document.querySelectorAll(`input[name="${name}"]:checked`)).map((el) => el.value);
  }

  /* ========================================================================
     Initialize Clinic Metadata & Date Dropdowns
  ======================================================================== */
  function initClinicConfig() {
    if (CONFIG.clinicName) {
      $('nav-clinic-name').textContent = CONFIG.clinicName;
      $('hdr-clinic-name').textContent = CONFIG.clinicName;
    }
    const addrParts = [];
    if (CONFIG.clinicAddress) addrParts.push(`ที่อยู่: ${CONFIG.clinicAddress}`);
    if (CONFIG.clinicPhone) addrParts.push(`โทร. ${CONFIG.clinicPhone}`);
    if (CONFIG.clinicLine) addrParts.push(`LINE: ${CONFIG.clinicLine}`);
    if (addrParts.length > 0) {
      $('hdr-clinic-address').textContent = addrParts.join(' · ');
    }
    if (CONFIG.serviceCode9) $('service_code_9').value = CONFIG.serviceCode9;
    if (CONFIG.dohDrugReg) $('doh_drug_reg').value = CONFIG.dohDrugReg;

    $('request_date').value = formatThaiDate(new Date());
  }

  function populateDateSelectors() {
    const now = new Date();
    const currentYearBE = now.getFullYear() + 543;

    // Days 1-31
    ['dob_day', 'lmp_day'].forEach((id) => {
      const sel = $(id);
      for (let d = 1; d <= 31; d++) {
        const opt = document.createElement('option');
        opt.value = String(d);
        opt.textContent = String(d);
        sel.appendChild(opt);
      }
    });

    // Months 1-12 (Thai)
    ['dob_month', 'lmp_month'].forEach((id) => {
      const sel = $(id);
      THAI_MONTHS.forEach((mName, idx) => {
        const opt = document.createElement('option');
        opt.value = String(idx + 1);
        opt.textContent = `${idx + 1} - ${mName}`;
        sel.appendChild(opt);
      });
    });

    // DOB Years (currentYearBE - 10 down to currentYearBE - 60)
    const dobYearSel = $('dob_year_be');
    for (let y = currentYearBE - 10; y >= currentYearBE - 60; y--) {
      const opt = document.createElement('option');
      opt.value = String(y);
      opt.textContent = `พ.ศ. ${y}`;
      dobYearSel.appendChild(opt);
    }

    // LMP Years (currentYearBE and previous year)
    const lmpYearSel = $('lmp_year_be');
    for (let y = currentYearBE; y >= currentYearBE - 1; y--) {
      const opt = document.createElement('option');
      opt.value = String(y);
      opt.textContent = `พ.ศ. ${y}`;
      lmpYearSel.appendChild(opt);
    }
  }

  /* ========================================================================
     Auto-Calculations: Age, GA from LMP, BMI
  ======================================================================== */
  function calculateAge() {
    const d = parseInt($('dob_day').value, 10);
    const m = parseInt($('dob_month').value, 10);
    const yBE = parseInt($('dob_year_be').value, 10);
    const ageDisplay = $('age_display');
    const ageTag = $('age_status_tag');
    const ageHidden = $('age_years');
    const dobIso = $('dob_iso');

    if (!d || !m || !yBE) {
      ageDisplay.textContent = '— ปี';
      ageTag.textContent = 'รอเลือกวันเกิด';
      ageTag.className = 'calc-tag';
      ageHidden.value = '';
      dobIso.value = '';
      toggleUnder15UI(false);
      return;
    }

    const yCE = yBE - 543;
    if (!isValidCalendarDate(yCE, m, d)) {
      ageDisplay.textContent = 'วันที่ไม่ถูกต้อง';
      ageTag.textContent = 'กรุณาตรวจสอบวันเกิด';
      ageTag.className = 'calc-tag tag-danger';
      ageHidden.value = '';
      dobIso.value = '';
      toggleUnder15UI(false);
      return;
    }

    const today = new Date();
    let age = today.getFullYear() - yCE;
    const monthDiff = today.getMonth() - (m - 1);
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < d)) {
      age--;
    }

    if (age < 0 || age > 90) {
      ageDisplay.textContent = 'ไม่ถูกต้อง';
      ageTag.textContent = 'ตรวจสอบปีเกิด';
      ageTag.className = 'calc-tag tag-danger';
      ageHidden.value = '';
      return;
    }

    const iso = `${yCE}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    dobIso.value = iso;
    ageHidden.value = String(age);
    ageDisplay.textContent = `${age} ปี`;

    if (age < 15) {
      ageTag.textContent = 'อายุต่ำกว่า 15 ปี (ต้องมีผู้ปกครอง)';
      ageTag.className = 'calc-tag tag-warn';
      toggleUnder15UI(true);
    } else {
      ageTag.textContent = 'คำนวณอัตโนมัติแล้ว';
      ageTag.className = 'calc-tag tag-ok';
      toggleUnder15UI(false);
    }
  }

  function toggleUnder15UI(isUnder15) {
    $('under15-alert').hidden = !isUnder15;
    $('guardian-sig-section').hidden = !isUnder15;

    if (isUnder15 && guardianSigPad) {
      requestAnimationFrame(() => guardianSigPad.resize());
    }
  }

  function calculateGA() {
    const lmpDay = $('lmp_day');
    const lmpMonth = $('lmp_month');
    const lmpYear = $('lmp_year_be');
    const gaDisplay = $('ga_display');
    const gaTag = $('ga_status_tag');
    const over12Alert = $('ga-over12-alert');

    const d = parseInt(lmpDay.value, 10);
    const m = parseInt(lmpMonth.value, 10);
    const yBE = parseInt(lmpYear.value, 10);

    if (!d || !m || !yBE) {
      $('lmp_iso').value = '';
      $('ga_weeks').value = '';
      $('ga_days').value = '';
      gaDisplay.textContent = '— สัปดาห์ — วัน';
      gaTag.textContent = 'รอเลือก LMP';
      gaTag.className = 'calc-tag';
      over12Alert.hidden = true;
      return;
    }

    const yCE = yBE - 543;
    if (!isValidCalendarDate(yCE, m, d)) {
      gaDisplay.textContent = 'วันที่ไม่ถูกต้อง';
      gaTag.textContent = 'ตรวจสอบวันที่ LMP';
      gaTag.className = 'calc-tag tag-danger';
      $('lmp_iso').value = '';
      over12Alert.hidden = true;
      return;
    }

    const lmpDate = new Date(yCE, m - 1, d);
    const now = new Date();
    const todayMidnight = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const diffDays = Math.floor((todayMidnight - lmpDate) / (1000 * 60 * 60 * 24));

    if (diffDays < 0) {
      gaDisplay.textContent = 'วันที่อยู่ในอนาคต';
      gaTag.textContent = 'กรุณาตรวจสอบวันที่';
      gaTag.className = 'calc-tag tag-danger';
      $('lmp_iso').value = '';
      over12Alert.hidden = true;
      return;
    }

    if (diffDays > 300) {
      gaDisplay.textContent = 'เกิน 42 สัปดาห์';
      gaTag.textContent = 'กรุณาตรวจสอบปี พ.ศ.';
      gaTag.className = 'calc-tag tag-danger';
      $('lmp_iso').value = '';
      over12Alert.hidden = true;
      return;
    }

    const weeks = Math.floor(diffDays / 7);
    const days = diffDays % 7;

    $('lmp_iso').value = `${yCE}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    $('ga_weeks').value = String(weeks);
    $('ga_days').value = String(days);
    gaDisplay.textContent = `${weeks} สัปดาห์ ${days} วัน`;

    if (weeks > 12 || (weeks === 12 && days > 0)) {
      gaTag.textContent = 'เกิน 12 สัปดาห์';
      gaTag.className = 'calc-tag tag-danger';
      over12Alert.hidden = false;
    } else if (weeks >= 9) {
      gaTag.textContent = '9–12 สัปดาห์ (แพทย์ประเมินใกล้ชิด)';
      gaTag.className = 'calc-tag tag-warn';
      over12Alert.hidden = true;
    } else {
      gaTag.textContent = 'ไม่เกิน 9 สัปดาห์';
      gaTag.className = 'calc-tag tag-ok';
      over12Alert.hidden = true;
    }
  }

  function calculateBMI() {
    const w = parseFloat($('weight_kg').value);
    const h = parseFloat($('height_cm').value);
    const display = $('bmi_display');
    const tag = $('bmi_status_tag');
    const hidden = $('bmi_value');

    if (!w || !h || w < 20 || h < 80) {
      display.textContent = '—';
      tag.textContent = 'รอกรอกน้ำหนัก/ส่วนสูง';
      tag.className = 'calc-tag';
      hidden.value = '';
      return;
    }

    const hMeters = h / 100;
    const bmi = w / (hMeters * hMeters);
    const bmiStr = bmi.toFixed(1);
    hidden.value = bmiStr;
    display.textContent = `${bmiStr} kg/m²`;

    if (bmi < 18.5) {
      tag.textContent = 'น้ำหนักน้อย';
      tag.className = 'calc-tag tag-warn';
    } else if (bmi < 23) {
      tag.textContent = 'ปกติ (สมส่วน)';
      tag.className = 'calc-tag tag-ok';
    } else if (bmi < 25) {
      tag.textContent = 'น้ำหนักเกิน (ท้วม)';
      tag.className = 'calc-tag tag-warn';
    } else if (bmi < 30) {
      tag.textContent = 'อ้วนระดับ 1';
      tag.className = 'calc-tag tag-warn';
    } else {
      tag.textContent = 'อ้วนระดับ 2';
      tag.className = 'calc-tag tag-danger';
    }
  }

  /* ========================================================================
     Conditional Fields, Exclusive Checkboxes & Screening Sync
  ======================================================================== */
  function setupConditionalLogic() {
    // Live preview of patient name & phone in Informed Consent
    function syncConsentPreview() {
      const prefix = $('title_prefix').value;
      const name = $('full_name').value.trim();
      const phone = $('phone').value.trim();
      $('consent-name-preview').textContent = name ? `${prefix}${name}` : '[ ชื่อ–นามสกุลผู้รับบริการ ]';
      $('consent-phone-preview').textContent = phone || '[ เบอร์โทร ]';
    }
    ['title_prefix', 'full_name', 'phone'].forEach((id) => {
      $(id).addEventListener('input', syncConsentPreview);
      $(id).addEventListener('change', syncConsentPreview);
    });

    // ID Type formatting
    $('id_type').addEventListener('change', () => {
      const isThai = $('id_type').value === 'thai_id';
      const input = $('id_number');
      input.inputMode = isThai ? 'numeric' : 'text';
      input.placeholder = isThai ? 'กรอกเลข 13 หลัก' : 'กรอกเลข Passport / บัตรต่างด้าว';
      $('id_hint').textContent = isThai
        ? 'ระบบช่วยตรวจสอบความถูกต้องของเลขบัตรประชาชน 13 หลักอัตโนมัติ'
        : 'ระบุหมายเลข Passport หรือเลขประจำตัวบุคคลไม่มีสถานะทางทะเบียน';
    });

    $('id_number').addEventListener('input', (e) => {
      if ($('id_type').value === 'thai_id') {
        e.target.value = formatThaiIdInput(e.target.value);
      }
    });

    // Health right "อื่นๆ"
    document.querySelectorAll('input[name="health_right"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_health_right_other').hidden = getRadioValue('health_right') !== 'อื่นๆ';
      });
    });

    // Counseling result "ตั้งครรภ์ต่อ"
    document.querySelectorAll('input[name="counseling_result"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('continue-preg-alert').hidden = getRadioValue('counseling_result') !== 'ตั้งครรภ์ต่อ';
      });
    });

    // Reason "อื่นๆ"
    $('chk_reason_other').addEventListener('change', (e) => {
      $('box_reason_other').hidden = !e.target.checked;
    });

    // Pregnancy context "ถูกกระทำความผิดเกี่ยวกับเพศ"
    document.querySelectorAll('input[name="pregnancy_context"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_sexual_offense').hidden = getRadioValue('pregnancy_context') !== 'ถูกกระทำความผิดเกี่ยวกับเพศ';
      });
    });

    // Attempted this pregnancy
    document.querySelectorAll('input[name="attempted_this_preg"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_attempted_detail').hidden = getRadioValue('attempted_this_preg') !== 'มี';
      });
    });

    // Contraception "อื่นๆ"
    $('chk_contra_other').addEventListener('change', (e) => {
      $('box_contra_other').hidden = !e.target.checked;
    });

    // Surgery CS & "อื่นๆ"
    $('chk_cs').addEventListener('change', (e) => {
      $('box_cs_count').hidden = !e.target.checked;
    });
    $('chk_surgery_other').addEventListener('change', (e) => {
      $('box_surgery_other').hidden = !e.target.checked;
    });

    // Disease "มี (ระบุ)"
    document.querySelectorAll('input[name="has_disease"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_disease_detail').hidden = getRadioValue('has_disease') !== 'มี';
      });
    });

    // Regular meds & Drug allergy
    document.querySelectorAll('input[name="regular_meds"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_regular_meds_detail').hidden = getRadioValue('regular_meds') !== 'มี';
      });
    });
    document.querySelectorAll('input[name="drug_allergy"]').forEach((r) => {
      r.addEventListener('change', () => {
        $('box_drug_allergy_detail').hidden = getRadioValue('drug_allergy') !== 'แพ้';
      });
    });

    // Smoke qty
    $('chk_smoke').addEventListener('change', (e) => {
      $('box_smoke_qty').hidden = !e.target.checked;
    });

    // Ultrasound >12 wks alert
    $('us_ga_weeks').addEventListener('input', checkUsGaAlert);
    $('us_ga_days').addEventListener('input', checkUsGaAlert);

    function checkUsGaAlert() {
      const w = parseInt($('us_ga_weeks').value, 10);
      const d = parseInt($('us_ga_days').value, 10) || 0;
      $('us-over12-alert').hidden = !(w > 12 || (w === 12 && d > 0));
    }

    // Exclusive "ไม่มี" / "ไม่เคย" checkboxes
    document.querySelectorAll('[data-exclusive-group]').forEach((group) => {
      const boxes = Array.from(group.querySelectorAll('input[type="checkbox"]'));
      const noneBox = boxes.find((b) => b.dataset.exclusive === 'none');
      if (!noneBox) return;

      boxes.forEach((box) => {
        box.addEventListener('change', () => {
          if (box === noneBox && noneBox.checked) {
            boxes.forEach((other) => {
              if (other !== noneBox && other.checked) {
                other.checked = false;
                other.dispatchEvent(new Event('change'));
              }
            });
          } else if (box !== noneBox && box.checked && noneBox.checked) {
            noneBox.checked = false;
          }
        });
      });
    });

    // Screening alerts (Section 4)
    const contraNames = ['scr_ckd', 'scr_ectopic'];
    const precautionNames = ['scr_iud_in_situ', 'scr_steroid_asthma', 'scr_bleeding_anemia'];
    function evaluateScreeningAlerts() {
      const hasContra = contraNames.some((n) => getRadioValue(n) === 'มี');
      const hasPrecaution = precautionNames.some((n) => getRadioValue(n) === 'มี');
      $('screening-contra-alert').hidden = !hasContra;
      $('screening-precaution-alert').hidden = !hasPrecaution;
    }
    [...contraNames, ...precautionNames].forEach((name) => {
      document.querySelectorAll(`input[name="${name}"]`).forEach((r) => {
        r.addEventListener('change', evaluateScreeningAlerts);
      });
    });
  }

  /* ========================================================================
     4-Photo Uploader with Client-Side Image Compression
  ======================================================================== */
  function compressImage(file) {
    return new Promise((resolve, reject) => {
      const maxDim = CONFIG.imageMaxDimension || 1400;
      const quality = CONFIG.imageJpegQuality || 0.82;

      const reader = new FileReader();
      reader.onerror = () => reject(new Error('ไม่สามารถอ่านไฟล์ภาพได้'));
      reader.onload = (ev) => {
        const img = new Image();
        img.onerror = () => reject(new Error('ไฟล์นี้ไม่ใช่รูปภาพที่รองรับ'));
        img.onload = () => {
          let { width, height } = img;
          if (width > maxDim || height > maxDim) {
            const ratio = Math.min(maxDim / width, maxDim / height);
            width = Math.round(width * ratio);
            height = Math.round(height * ratio);
          }

          const canvas = document.createElement('canvas');
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext('2d');
          ctx.fillStyle = '#FFFFFF';
          ctx.fillRect(0, 0, width, height);
          ctx.drawImage(img, 0, 0, width, height);

          const dataUrl = canvas.toDataURL('image/jpeg', quality);
          const approxKB = Math.round((dataUrl.length * 3) / 4 / 1024);
          resolve({
            dataUrl,
            mimeType: 'image/jpeg',
            sizeKB: approxKB,
            originalName: file.name || 'photo.jpg'
          });
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function setupPhotoUploaders() {
    for (let i = 1; i <= 4; i++) {
      const input = $(`file-photo-${i}`);
      const card = $(`photo-card-${i}`);
      const preview = $(`preview-photo-${i}`);
      const status = $(`status-photo-${i}`);

      input.addEventListener('change', async (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;

        status.textContent = 'กำลังปรับขนาดภาพ...';
        try {
          const compressed = await compressImage(file);
          uploadedPhotos[i] = compressed;
          changedPhotos.add(i);
          dirty = true;
          preview.src = compressed.dataUrl;
          card.classList.add('has-file');
          card.classList.remove('has-error');
          status.textContent = `แนบแล้ว (${compressed.sizeKB} KB)`;
          updateProgress();
        } catch (err) {
          uploadedPhotos[i] = null;
          status.textContent = err.message;
          showToast(err.message);
        }
      });
    }

    document.querySelectorAll('[data-remove-photo]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const idx = btn.dataset.removePhoto;
        uploadedPhotos[idx] = null;
        changedPhotos.add(Number(idx));
        dirty = true;
        $(`file-photo-${idx}`).value = '';
        $(`preview-photo-${idx}`).removeAttribute('src');
        $(`photo-card-${idx}`).classList.remove('has-file');
        $(`status-photo-${idx}`).textContent = idx === '4' ? 'ไม่บังคับแนบ' : 'ยังไม่ได้แนบไฟล์';
        updateProgress();
      });
    });

    // Example photo lightbox modal
    const modal = $('example-modal');
    const modalImg = $('example-modal-img');
    const modalTitle = $('example-modal-title');
    const modalTip = $('example-modal-tip');
    const closeModal = () => {
      modal.hidden = true;
    };

    document.querySelectorAll('[data-example-img]').forEach((el) => {
      const openModal = () => {
        modalImg.src = el.dataset.exampleImg;
        modalTitle.textContent = el.dataset.exampleTitle || 'ตัวอย่างภาพที่ถูกต้อง';
        modalTip.textContent = el.dataset.exampleTip || '';
        modal.hidden = false;
      };
      el.addEventListener('click', openModal);
      el.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter' || ev.key === ' ') {
          ev.preventDefault();
          openModal();
        }
      });
    });

    $('example-modal-close').addEventListener('click', closeModal);
    modal.addEventListener('click', (ev) => {
      if (ev.target === modal) closeModal();
    });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && !modal.hidden) closeModal();
    });
  }

  /* ========================================================================
     HiDPI Touch & Mouse Signature Pad
  ======================================================================== */
  class SignaturePad {
    constructor(canvas, clearBtn) {
      this.canvas = canvas;
      this.ctx = canvas.getContext('2d');
      this.drawing = false;
      this.hasStroke = false;
      this.lastPoint = null;

      this.resize();
      this.bindEvents();
      if (clearBtn) {
        clearBtn.addEventListener('click', () => this.clear());
      }
      window.addEventListener('resize', () => this.resizeKeepContent());
    }

    resize() {
      const rect = this.canvas.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      const dpr = window.devicePixelRatio || 1;
      this.canvas.width = Math.round(rect.width * dpr);
      this.canvas.height = Math.round(rect.height * dpr);
      this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      this.ctx.lineCap = 'round';
      this.ctx.lineJoin = 'round';
      this.ctx.lineWidth = 2.4;
      this.ctx.strokeStyle = '#103A38';
    }

    resizeKeepContent() {
      const snapshot = this.hasStroke ? this.canvas.toDataURL('image/png') : null;
      this.resize();
      if (snapshot) {
        const img = new Image();
        img.onload = () => {
          const rect = this.canvas.getBoundingClientRect();
          this.ctx.drawImage(img, 0, 0, rect.width, rect.height);
        };
        img.src = snapshot;
      }
    }

    getPoint(e) {
      const rect = this.canvas.getBoundingClientRect();
      return {
        x: e.clientX - rect.left,
        y: e.clientY - rect.top
      };
    }

    bindEvents() {
      this.canvas.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        this.canvas.setPointerCapture(e.pointerId);
        this.drawing = true;
        this.hasStroke = true;
        dirty = true;
        this.lastPoint = this.getPoint(e);
        this.ctx.beginPath();
        this.ctx.arc(this.lastPoint.x, this.lastPoint.y, 1.2, 0, Math.PI * 2);
        this.ctx.fillStyle = '#103A38';
        this.ctx.fill();
        this.canvas.closest('.field')?.classList.remove('has-error');
        updateProgress();
      });

      this.canvas.addEventListener('pointermove', (e) => {
        if (!this.drawing) return;
        e.preventDefault();
        const pt = this.getPoint(e);
        this.ctx.beginPath();
        this.ctx.moveTo(this.lastPoint.x, this.lastPoint.y);
        this.ctx.lineTo(pt.x, pt.y);
        this.ctx.stroke();
        this.lastPoint = pt;
      });

      const endDraw = () => {
        this.drawing = false;
        this.lastPoint = null;
      };
      this.canvas.addEventListener('pointerup', endDraw);
      this.canvas.addEventListener('pointercancel', endDraw);
    }

    clear() {
      const rect = this.canvas.getBoundingClientRect();
      this.ctx.clearRect(0, 0, rect.width || this.canvas.width, rect.height || this.canvas.height);
      this.hasStroke = false;
      updateProgress();
    }

    toDataURL() {
      return this.hasStroke ? this.canvas.toDataURL('image/png') : '';
    }
  }

  /* ========================================================================
     Progress Bar & Scroll Spy
  ======================================================================== */
  function updateProgress() {
    const checks = [
      Boolean($('full_name').value.trim()),
      Boolean($('age_years').value),
      Boolean($('id_number').value.trim()),
      Boolean(getRadioValue('health_right')),
      Boolean($('shipping_address').value.trim() && $('phone').value.trim()),
      Boolean($('guardian_name').value.trim() && $('guardian_relation').value.trim() && $('guardian_phone').value.trim()),
      Boolean(getRadioValue('counseling_result')),
      Boolean(getCheckboxValues('unprepared_reasons').length > 0),
      Boolean($('gravida').value && $('lmp_iso').value),
      Boolean(getRadioValue('has_disease')),
      Boolean(getRadioValue('scr_ckd') && getRadioValue('scr_ectopic') && getRadioValue('scr_iud_in_situ')),
      Boolean($('weight_kg').value && $('height_cm').value && $('us_ga_weeks').value),
      Boolean(uploadedPhotos[1] && uploadedPhotos[2] && uploadedPhotos[3]),
      Boolean($('consent_method_med').checked && $('consent_agreed').checked && (patientSigPad?.hasStroke || savedSigs[5]))
    ];

    const done = checks.filter(Boolean).length;
    const pct = Math.round((done / checks.length) * 100);
    $('progress-fill').style.width = `${pct}%`;
  }

  function setupScrollSpy() {
    const pills = Array.from(document.querySelectorAll('.step-pill'));
    const sections = pills.map((p) => document.querySelector(p.getAttribute('href'))).filter(Boolean);

    if ('IntersectionObserver' in window) {
      const obs = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              const id = `#${entry.target.id}`;
              pills.forEach((p) => p.classList.toggle('active', p.getAttribute('href') === id));
            }
          });
        },
        { rootMargin: '-25% 0px -60% 0px' }
      );
      sections.forEach((s) => obs.observe(s));
    }
  }

  /* ========================================================================
     The Answers as One Object (what is stored, and how it is put back)
  ======================================================================== */
  function collectFields() {
    const data = {};
    $('intake-form').querySelectorAll('input, select, textarea').forEach((el) => {
      if (el.type === 'file' || el.type === 'hidden') return;
      if (el.type === 'radio') {
        if (el.checked) data[`radio:${el.name}`] = el.value;
      } else if (el.type === 'checkbox') {
        data[`chk:${el.id || `${el.name}:${el.value}`}`] = el.checked;
      } else if (el.id) {
        data[`val:${el.id}`] = el.value;
      }
    });
    META_FIELDS.forEach((id) => { data[`val:${id}`] = $(id).value; });
    return data;
  }

  const META_FIELDS = ['request_date', 'hn_cn', 'service_code_9', 'doh_drug_reg'];

  function fillFields(data) {
    META_FIELDS.forEach((id) => { if (data[`val:${id}`]) $(id).value = data[`val:${id}`]; });
    const els = Array.from($('intake-form').querySelectorAll('input, select, textarea'));
    els.forEach((el) => {
      if (el.type === 'file' || el.type === 'hidden') return;
      if (el.type === 'radio') {
        el.checked = data[`radio:${el.name}`] === el.value;
      } else if (el.type === 'checkbox') {
        el.checked = data[`chk:${el.id || `${el.name}:${el.value}`}`] === true;
      } else if (el.id && `val:${el.id}` in data) {
        const value = data[`val:${el.id}`];
        // An older form can hold a year that is no longer in the list
        if (el.tagName === 'SELECT' && value && !Array.from(el.options).some((o) => o.value === value)) el.add(new Option(value, value));
        el.value = value;
      }
    });
    // Only after everything is set, so "none" boxes cannot clear other answers
    els.forEach((el) => {
      if (el.type === 'file' || el.type === 'hidden') return;
      if (el.type === 'radio' || el.type === 'checkbox') {
        if (el.type === 'radio' ? el.checked : true) el.dispatchEvent(new Event('change'));
      } else {
        el.dispatchEvent(new Event('input'));
        el.dispatchEvent(new Event('change'));
      }
    });
    calculateAge();
    calculateGA();
    calculateBMI();
    updateProgress();
  }

  /* ========================================================================
     Saving to the Clinic's Database
  ======================================================================== */
  async function call(data) {
    const body = new FormData();
    const auth = STAFF ? { csrf: BOOT.dataset.csrf } : { token: session.token, id: session.id };
    Object.entries({ ...auth, ver: session.ver, ...data }).forEach(([k, v]) => body.append(k, v));
    let res;
    try {
      res = await fetch(STAFF ? `intake.php?id=${BOOT.dataset.id}` : 'api.php', { method: 'POST', body });
    } catch (_) {
      throw new Error('เชื่อมต่ออินเทอร์เน็ตไม่ได้ ข้อมูลยังอยู่ในหน้านี้ กรุณาลองใหม่');
    }
    if (!(res.headers.get('content-type') || '').includes('json')) {
      throw new Error(STAFF ? 'หมดเวลาเข้าสู่ระบบ ให้เข้าสู่ระบบในแท็บใหม่แล้วเปิดแบบฟอร์มนี้อีกครั้ง' : 'ระบบขัดข้อง ข้อมูลยังอยู่ในหน้านี้ กรุณาลองใหม่');
    }
    const out = await res.json();
    if (out.error) throw new Error(out.error);
    return out;
  }

  function editLink() {
    return `${location.origin}${location.pathname}#e=${session.token}`;
  }

  function showLink() {
    document.querySelectorAll('[data-edit-link]').forEach((el) => { el.value = editLink(); });
  }

  // Stores the answers and changed photos; with send, also the signatures, then hands the form to the clinic.
  async function store(send) {
    const f = JSON.stringify(collectFields());
    if (!STAFF && !session.token) {
      const r = await call({ do: 'new', f });
      Object.assign(session, { token: r.token, ver: r.ver, ref: r.ref });
      history.replaceState(null, '', `#e=${session.token}`); // a reload asks for the ID number instead of losing the form
      showLink();
    } else {
      session.ver = (await call({ do: 'save', f })).ver;
    }
    session.id = $('id_number').value.trim();
    for (const slot of Array.from(changedPhotos)) {
      await call({ do: 'file', slot, u: uploadedPhotos[slot] ? uploadedPhotos[slot].dataUrl : '' });
      changedPhotos.delete(slot);
    }
    if (!send) { dirty = Boolean(patientSigPad.hasStroke); return null; }
    for (const [slot, pad] of [[5, patientSigPad], [6, guardianSigPad]]) {
      if (!pad.hasStroke) continue;
      const u = pad.toDataURL();
      await call({ do: 'file', slot, u });
      if (STAFF) { showSavedSig(slot, u); pad.clear(); }
    }
    const r = await call({ do: 'submit' });
    session.ver = r.ver;
    dirty = false;
    return r;
  }

  function showSavedSig(slot, u) {
    savedSigs[slot] = u;
    const img = $(`saved-sig-${slot}`);
    img.hidden = !u;
    if (u) img.src = u;
  }

  async function loadSaved(state) {
    Object.assign(session, { ver: state.ver, ref: state.ref, sent: state.sent, edited: state.edited });
    fillFields(state.f);
    $('intake-form').hidden = false;
    $('unlock-panel').hidden = true;
    document.body.classList.remove('locked');
    patientSigPad.resize();
    guardianSigPad.resize();
    dirty = false;
    for (const slot of state.slots) {
      if (slot > 4 && !STAFF) continue; // patients sign again when they send
      if (slot <= 4) $(`status-photo-${slot}`).textContent = 'กำลังโหลดรูป...';
      let u = '';
      try { u = (await call({ do: 'getfile', slot })).u; } catch (_) { /* shown below */ }
      if (slot > 4) { showSavedSig(slot, u); continue; }
      if (changedPhotos.has(slot)) continue; // replaced while loading
      if (!u) { $(`status-photo-${slot}`).textContent = 'โหลดรูปไม่สำเร็จ กรุณาเปิดหน้านี้ใหม่'; continue; }
      uploadedPhotos[slot] = { dataUrl: u };
      $(`preview-photo-${slot}`).src = u;
      $(`photo-card-${slot}`).classList.add('has-file');
      $(`status-photo-${slot}`).textContent = 'แนบไว้แล้ว';
    }
    updateProgress();
    if (!STAFF && state.status === 'submitted') showToast('ส่งให้คลินิกแล้ว ถ้าแก้ไข ให้เซ็นชื่อและกดส่งอีกครั้ง', 8000);
  }

  function idProblem() {
    const raw = $('id_number').value.trim();
    return $('id_type').value === 'thai_id' ? !validateThaiNationalId(raw) : raw.replace(/[^A-Za-z0-9]/g, '').length < 5;
  }

  async function busy(fn) {
    const btns = ['btn-submit', 'btn-save-draft', 'btn-save-draft-2', 'unlock-btn'].map($);
    if (btns[0].disabled) return;
    btns.forEach((b) => { b.disabled = true; });
    const label = $('submit-label').textContent;
    $('submit-label').textContent = 'กำลังบันทึก กรุณารอสักครู่';
    try { await fn(); } catch (err) { showToast(err.message, 8000); }
    $('submit-label').textContent = label;
    btns.forEach((b) => { b.disabled = false; });
  }

  function saveDraft() {
    if (idProblem()) {
      const field = $('id_number').closest('.field');
      field.classList.add('has-error');
      field.scrollIntoView({ behavior: 'smooth', block: 'center' });
      showToast('กรุณาใส่เลขบัตรประชาชนให้ถูกต้องก่อนบันทึก เพราะใช้เปิดแบบฟอร์มภายหลัง', 6000);
      return;
    }
    busy(async () => {
      await store(false);
      $('link-modal').hidden = false;
    });
  }

  /* ========================================================================
     Collect Structured Payload & Validate Form
  ======================================================================== */
  function collectPayload() {
    const title = $('title_prefix').value;
    const name = $('full_name').value.trim();
    const healthRight = getRadioValue('health_right');
    const reasons = getCheckboxValues('unprepared_reasons');
    const contraList = getCheckboxValues('contraception');
    const surgeryList = getCheckboxValues('surgery_history');
    const hasDisease = getRadioValue('has_disease');
    const behaviorList = getCheckboxValues('health_behaviors');

    const dobBE = $('dob_day').value && $('dob_month').value && $('dob_year_be').value
      ? `${String($('dob_day').value).padStart(2, '0')}/${String($('dob_month').value).padStart(2, '0')}/${$('dob_year_be').value}`
      : '';

    const lmpBE = $('lmp_day').value && $('lmp_month').value && $('lmp_year_be').value
      ? `${String($('lmp_day').value).padStart(2, '0')}/${String($('lmp_month').value).padStart(2, '0')}/${$('lmp_year_be').value}`
      : '';

    const gaText = $('ga_weeks').value !== ''
      ? `${$('ga_weeks').value} สัปดาห์ ${$('ga_days').value || 0} วัน`
      : '';

    const gaNote = gaText ? `${gaText} (นับถึง ${formatThaiDate(new Date())})` : '';
    const usStatus = $('us_status').value;
    const usGaText = `${$('us_ga_weeks').value || '-'} สัปดาห์${$('us_ga_days').value ? ` ${$('us_ga_days').value} วัน` : ''}`;

    return {
      refCode: session.ref || '-',
      submittedAtThai: session.sent || 'ยังไม่ได้ส่ง',
      editedAtThai: session.edited,
      clinic: {
        name: CONFIG.clinicName || '',
        address: CONFIG.clinicAddress || '',
        serviceCode9: $('service_code_9').value.trim(),
        dohDrugReg: $('doh_drug_reg').value.trim(),
        hnCn: $('hn_cn').value.trim(),
        requestDate: $('request_date').value
      },
      section1: {
        titlePrefix: title,
        fullName: name,
        displayName: `${title}${name}`,
        dobBE,
        dobISO: $('dob_iso').value,
        ageYears: $('age_years').value,
        idType: $('id_type').value,
        idNumber: $('id_number').value.trim(),
        maritalStatus: getRadioValue('marital_status'),
        healthRight: healthRight === 'อื่นๆ' ? `อื่นๆ (${$('health_right_other').value.trim()})` : healthRight,
        shippingAddress: $('shipping_address').value.trim(),
        phone: $('phone').value.trim(),
        lineId: $('line_id').value.trim(),
        callbackConsent: $('callback_consent').checked ? 'โทร/Line ติดตามผลได้' : 'ไม่ยินยอม',
        guardian: {
          name: $('guardian_name').value.trim(),
          relation: $('guardian_relation').value.trim(),
          phone: $('guardian_phone').value.trim()
        }
      },
      section2: {
        counselingResult: getRadioValue('counseling_result'),
        unpreparedReasons: reasons.map((r) => (r === 'อื่นๆ' && $('reason_other_text').value.trim() ? `อื่นๆ (${$('reason_other_text').value.trim()})` : r)),
        pregnancyContext: getRadioValue('pregnancy_context'),
        sexualOffenseConfirmed: $('confirm_sexual_offense').checked,
        sexualOffenseDetail: $('sexual_offense_detail').value.trim()
      },
      section3: {
        gravida: $('gravida').value,
        miscarriageCount: $('miscarriage_count').value || '0',
        priorAbortionCount: $('prior_abortion_count').value || '0',
        lastChildAge: $('last_child_age').value.trim() || 'ไม่มีบุตร',
        menstrualRegularity: getRadioValue('menstrual_regularity'),
        lmpBE,
        lmpISO: $('lmp_iso').value,
        gaByLmpText: gaNote,
        gaWeeks: $('ga_weeks').value,
        gaDays: $('ga_days').value,
        attemptedThisPreg: getRadioValue('attempted_this_preg'),
        attemptedDetail: $('attempted_detail').value.trim(),
        contraception: contraList.map((c) => (c === 'อื่นๆ' && $('contra_other_text').value.trim() ? `อื่นๆ (${$('contra_other_text').value.trim()})` : c)),
        surgeryHistory: surgeryList.map((s) => {
          if (s === 'ผ่าคลอด' && $('cs_count').value) return `ผ่าคลอด (${$('cs_count').value} ครั้ง)`;
          if (s === 'อื่นๆ' && $('surgery_other_text').value.trim()) return `อื่นๆ (${$('surgery_other_text').value.trim()})`;
          return s;
        }),
        diseases: hasDisease === 'มี' ? `มี (${$('disease_detail').value.trim() || 'ไม่ระบุ'})` : hasDisease,
        regularMeds: getRadioValue('regular_meds') === 'มี' ? `มี (${$('regular_meds_detail').value.trim() || 'ไม่ระบุชื่อยา'})` : getRadioValue('regular_meds'),
        drugAllergy: getRadioValue('drug_allergy') === 'แพ้' ? `แพ้ (${$('drug_allergy_detail').value.trim() || 'ไม่ระบุ'})` : getRadioValue('drug_allergy'),
        anemiaTransfusion: getRadioValue('anemia_transfusion'),
        heartLungHistory: getRadioValue('heart_lung_history'),
        healthBehaviors: behaviorList.map((b) => (b === 'สูบบุหรี่' && $('smoke_per_day').value ? `สูบบุหรี่ (${$('smoke_per_day').value} มวน/วัน)` : b))
      },
      section4: {
        ckd: getRadioValue('scr_ckd'),
        ectopic: getRadioValue('scr_ectopic'),
        iudInSitu: getRadioValue('scr_iud_in_situ'),
        steroidAsthma: getRadioValue('scr_steroid_asthma'),
        bleedingAnemia: getRadioValue('scr_bleeding_anemia')
      },
      section5: {
        weightKg: $('weight_kg').value,
        heightCm: $('height_cm').value,
        bmi: $('bmi_value').value,
        bmiCategory: $('bmi_status_tag').textContent,
        temp: $('vs_temp').value.trim(),
        pulse: $('vs_pulse').value.trim(),
        resp: $('vs_resp').value.trim(),
        bp: $('vs_bp').value.trim(),
        ultrasoundStatus: usStatus,
        ultrasoundGaText: usGaText
      },
      section6Photos: {
        photo1_idCard: uploadedPhotos[1] ? uploadedPhotos[1].dataUrl : '',
        photo2_selfieWithId: uploadedPhotos[2] ? uploadedPhotos[2].dataUrl : '',
        photo3_ultrasoundOrCert: uploadedPhotos[3] ? uploadedPhotos[3].dataUrl : '',
        photo4_other: uploadedPhotos[4] ? uploadedPhotos[4].dataUrl : ''
      },
      section7Consent: {
        method: $('consent_method_med').checked ? $('consent_method_med').value : '',
        agreed: $('consent_agreed').checked,
        patientSignature: (patientSigPad && patientSigPad.toDataURL()) || savedSigs[5],
        guardianSignature: (guardianSigPad && guardianSigPad.toDataURL()) || savedSigs[6]
      }
    };
  }

  function validateForm() {
    document.querySelectorAll('.has-error').forEach((el) => el.classList.remove('has-error'));
    let firstErrorEl = null;

    function markError(el, customMsg) {
      if (!el) return;
      const container = el.closest('.field') || el.closest('.photo-card') || el;
      container.classList.add('has-error');
      if (customMsg) {
        const errSpan = container.querySelector('.field-error');
        if (errSpan) errSpan.textContent = customMsg;
      }
      if (!firstErrorEl) firstErrorEl = container;
    }

    // Section 1
    if (!$('title_prefix').value) markError($('title_prefix'));
    if (!$('full_name').value.trim()) markError($('full_name'));
    if (!$('age_years').value) markError($('dob_day'), 'กรุณาเลือกวัน/เดือน/ปีเกิด (พ.ศ.) ที่ถูกต้อง');

    const idNum = $('id_number').value.trim();
    if ($('id_type').value === 'thai_id') {
      if (!validateThaiNationalId(idNum)) {
        markError($('id_number'), 'เลขบัตรประจำตัวประชาชน 13 หลักไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง');
      }
    } else if (idNum.length < 5) {
      markError($('id_number'), 'กรุณาระบุเลข Passport ให้ถูกต้อง');
    }

    if (!getRadioValue('marital_status')) markError(document.querySelector('input[name="marital_status"]'));
    if (!getRadioValue('health_right')) markError(document.querySelector('input[name="health_right"]'));
    if (!$('shipping_address').value.trim()) markError($('shipping_address'));
    if ($('phone').value.replace(/\D/g, '').length < 9) markError($('phone'), 'กรุณาระบุเบอร์โทรศัพท์ 9–10 หลัก');
    if (!$('callback_consent').checked) markError($('callback_consent'));

    if (!$('guardian_name').value.trim()) markError($('guardian_name'));
    if (!$('guardian_relation').value.trim()) markError($('guardian_relation'));
    if ($('guardian_phone').value.replace(/\D/g, '').length < 9) {
      markError($('guardian_phone'), 'กรุณาระบุเบอร์โทรผู้ปกครอง/ผู้ติดต่อฉุกเฉิน 9–10 หลัก');
    }

    const ageVal = parseInt($('age_years').value, 10);

    // Section 2
    if (!getRadioValue('counseling_result')) markError(document.querySelector('input[name="counseling_result"]'));
    if (getCheckboxValues('unprepared_reasons').length === 0) markError($('reasons-group'));
    if (!getRadioValue('pregnancy_context')) markError(document.querySelector('input[name="pregnancy_context"]'));

    // Section 3
    if (!$('gravida').value) markError($('gravida'));
    if (!getRadioValue('menstrual_regularity')) markError(document.querySelector('input[name="menstrual_regularity"]'));
    if (!getRadioValue('attempted_this_preg')) markError(document.querySelector('input[name="attempted_this_preg"]'));
    if (!$('lmp_iso').value) markError($('lmp_day'));
    if (getCheckboxValues('contraception').length === 0) markError($('err-contraception'));
    if (getCheckboxValues('surgery_history').length === 0) markError($('err-surgery'));
    if (!getRadioValue('has_disease')) markError($('err-diseases'));
    if (!getRadioValue('regular_meds')) markError(document.querySelector('input[name="regular_meds"]'));
    if (!getRadioValue('drug_allergy')) markError(document.querySelector('input[name="drug_allergy"]'));
    if (!getRadioValue('anemia_transfusion')) markError(document.querySelector('input[name="anemia_transfusion"]'));
    if (!getRadioValue('heart_lung_history')) markError(document.querySelector('input[name="heart_lung_history"]'));
    if (getCheckboxValues('health_behaviors').length === 0) markError($('err-behaviors'));

    // Section 4
    const screenNames = [
      'scr_ckd', 'scr_ectopic',
      'scr_iud_in_situ', 'scr_steroid_asthma', 'scr_bleeding_anemia'
    ];
    if (screenNames.some((n) => !getRadioValue(n))) {
      const sec4Body = $('sec-4').querySelector('.card-body');
      sec4Body.classList.add('has-error');
      if (!firstErrorEl) firstErrorEl = $('sec-4');
    }

    // Section 5
    if (!$('weight_kg').value) markError($('weight_kg'));
    if (!$('height_cm').value) markError($('height_cm'));
    if (!$('us_ga_weeks').value) markError($('us_ga_weeks'));

    // Section 6 (Photos 1-3 required)
    [1, 2, 3].forEach((idx) => {
      if (!uploadedPhotos[idx]) {
        markError($(`photo-card-${idx}`));
      }
    });

    // Section 7
    if (!$('consent_method_med').checked || !$('consent_agreed').checked) {
      const consentBox = $('err-consent').closest('.consent-statement');
      consentBox.classList.add('has-error');
      if (!firstErrorEl) firstErrorEl = consentBox;
    }
    if (!patientSigPad || !patientSigPad.hasStroke) {
      markError($('patient-sig-wrap'));
    }
    if (ageVal && ageVal < 15 && (!guardianSigPad || !guardianSigPad.hasStroke)) {
      markError($('guardian-sig-wrap'));
    }

    if (firstErrorEl) {
      firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      showToast('กรุณากรอกข้อมูลในช่องที่ทำเครื่องหมายสีแดงให้ครบถ้วน', 4000);
      return false;
    }
    return true;
  }

  /* ========================================================================
     Build Printable A4 OPD Card Summary
  ======================================================================== */
  function renderPrintableOpd(data) {
    const s1 = data.section1;
    const s2 = data.section2;
    const s3 = data.section3;
    const s4 = data.section4;
    const s5 = data.section5;
    const p = data.section6Photos;
    const c = data.section7Consent;

    const contraFlags = [];
    if (s4.ckd === 'มี') contraFlags.push('ไตวายเรื้อรังรุนแรง');
    if (s4.ectopic === 'มี') contraFlags.push('สงสัยท้องนอกมดลูก');

    const precautionFlags = [];
    if (s4.iudInSitu === 'มี') precautionFlags.push('ใส่ห่วงอนามัย IUD อยู่');
    if (s4.steroidAsthma === 'มี') precautionFlags.push('ใช้สเตียรอยด์ระยะยาว/หอบหืดคุมไม่ได้');
    if (s4.bleedingAnemia === 'มี') precautionFlags.push('เลือดออกผิดปกติ/ยาละลายลิ่มเลือด/ซีดรุนแรง');

    const photoItems = [
      { label: '1. รูปบัตรประจำตัวประชาชน', src: p.photo1_idCard },
      { label: '2. รูปหน้าตรงถือบัตรประชาชนไว้กลางหน้าอก', src: p.photo2_selfieWithId },
      { label: '3. รูปอัลตราซาวด์คู่บัตรประชาชน / ใบรับรองแพทย์', src: p.photo3_ultrasoundOrCert },
      { label: '4. ภาพอื่นๆ', src: p.photo4_other }
    ];

    $('print-opd-sheet').innerHTML = `
      <div class="opd-p-header">
        <div>
          <div class="opd-p-title">${escapeHtml(data.clinic.name)}</div>
          <div>${escapeHtml(data.clinic.address)} ${CONFIG.clinicLine ? `· LINE: ${escapeHtml(CONFIG.clinicLine)}` : ''}</div>
          <div><strong>เวชระเบียนผู้ป่วยนอก (OPD CARD) บริการยุติการตั้งครรภ์ที่ปลอดภัยแบบองค์รวม</strong></div>
          <div style="font-size:10.5px; color:#555;">ตาม พ.ร.บ. แก้ไขเพิ่มเติมประมวลกฎหมายอาญา (ฉบับที่ 28) พ.ศ. 2564 และข้อบังคับแพทยสภา</div>
        </div>
        <div style="text-align:right; font-size:11px;">
          <div style="color:#B83227; font-weight:700;">CONFIDENTIAL</div>
          <div>รหัสอ้างอิง: <strong>${escapeHtml(data.refCode)}</strong></div>
          <div>วันที่ขอรับบริการ: ${escapeHtml(data.clinic.requestDate)}</div>
          <div>HN/CN: ${escapeHtml(data.clinic.hnCn || '...................')}</div>
          <div>รหัสหน่วย 9 หลัก: ${escapeHtml(data.clinic.serviceCode9 || '.............')}</div>
        </div>
      </div>

      <div class="opd-p-sec">ส่วนที่ 1 ข้อมูลทั่วไปผู้รับบริการและสิทธิการรักษา</div>
      <table class="opd-p-table">
        <tr>
          <td class="opd-p-lbl">ชื่อ–สกุล</td>
          <td><strong>${escapeHtml(s1.displayName)}</strong></td>
          <td class="opd-p-lbl">วันเกิด / อายุ</td>
          <td>${escapeHtml(s1.dobBE || '-')} (<strong>${escapeHtml(s1.ageYears || '-')} ปี</strong>)</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">เลขบัตร/Passport</td>
          <td>${escapeHtml(s1.idNumber)}</td>
          <td class="opd-p-lbl">สถานภาพ / สิทธิ</td>
          <td>${escapeHtml(s1.maritalStatus)} / ${escapeHtml(s1.healthRight)}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">ที่อยู่ส่งยา</td>
          <td colspan="3">${escapeHtml(s1.shippingAddress)}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">โทร. / Line ID</td>
          <td>${escapeHtml(s1.phone)} / ${escapeHtml(s1.lineId)}</td>
          <td class="opd-p-lbl">ยินยอมติดต่อกลับ</td>
          <td>${escapeHtml(s1.callbackConsent)}</td>
        </tr>
        ${s1.guardian.name ? `
        <tr>
          <td class="opd-p-lbl">ผู้ปกครอง/ฉุกเฉิน</td>
          <td colspan="3">${escapeHtml(s1.guardian.name)} (${escapeHtml(s1.guardian.relation || '-')}) โทร. ${escapeHtml(s1.guardian.phone || '-')}</td>
        </tr>` : ''}
      </table>

      <div class="opd-p-sec">ส่วนที่ 2 การปรึกษาทางเลือกและจิตสังคม</div>
      <table class="opd-p-table">
        <tr>
          <td class="opd-p-lbl">ผลการปรึกษา</td>
          <td><strong>${escapeHtml(s2.counselingResult)}</strong></td>
          <td class="opd-p-lbl">ลักษณะการตั้งครรภ์</td>
          <td>${escapeHtml(s2.pregnancyContext)}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">เหตุผลความไม่พร้อม</td>
          <td colspan="3">${escapeHtml(s2.unpreparedReasons.join(', '))}</td>
        </tr>
        ${s2.pregnancyContext === 'ถูกกระทำความผิดเกี่ยวกับเพศ' ? `
        <tr>
          <td class="opd-p-lbl">ยืนยัน ม.305(3)</td>
          <td colspan="3">${s2.sexualOffenseConfirmed ? 'ยืนยันว่าตั้งครรภ์จากการกระทำความผิดทางเพศจริง' : '-'} ${escapeHtml(s2.sexualOffenseDetail)}</td>
        </tr>` : ''}
      </table>

      <div class="opd-p-sec">ส่วนที่ 3 ประวัติสูติ–นรีเวช การคุมกำเนิด และสุขภาพ</div>
      <table class="opd-p-table">
        <tr>
          <td class="opd-p-lbl">ประวัติครรภ์</td>
          <td>ครรภ์ที่ ${escapeHtml(s3.gravida)} | เคยแท้งเอง ${escapeHtml(s3.miscarriageCount)} | เคยยุติฯ ${escapeHtml(s3.priorAbortionCount)} | ลูกคนสุดท้ายอายุ ${escapeHtml(s3.lastChildAge)}</td>
          <td class="opd-p-lbl">รอบเดือน</td>
          <td>${escapeHtml(s3.menstrualRegularity)}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">LMP / อายุครรภ์</td>
          <td>LMP: ${escapeHtml(s3.lmpBE)} → <strong>${escapeHtml(s3.gaByLmpText)}</strong></td>
          <td class="opd-p-lbl">เคยพยายามยุติฯ ครรภ์นี้</td>
          <td>${escapeHtml(s3.attemptedThisPreg)} ${s3.attemptedDetail ? `(${escapeHtml(s3.attemptedDetail)})` : ''}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">การคุมกำเนิด</td>
          <td>${escapeHtml(s3.contraception.join(', '))}</td>
          <td class="opd-p-lbl">ประวัติผ่าตัด</td>
          <td>${escapeHtml(s3.surgeryHistory.join(', '))}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">โรคประจำตัว</td>
          <td colspan="3">${escapeHtml(s3.diseases || '-')}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">ยาประจำ / แพ้ยา</td>
          <td>ยาประจำ: ${escapeHtml(s3.regularMeds)} | แพ้ยา: <strong>${escapeHtml(s3.drugAllergy)}</strong></td>
          <td class="opd-p-lbl">ซีดรับเลือด / หัวใจ-ปอด</td>
          <td>ซีด/รับเลือด: ${escapeHtml(s3.anemiaTransfusion)} | หัวใจ/ปอด: ${escapeHtml(s3.heartLungHistory)}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">พฤติกรรมสุขภาพ</td>
          <td colspan="3">${escapeHtml(s3.healthBehaviors.join(', '))}</td>
        </tr>
      </table>

      <div class="opd-p-sec">ส่วนที่ 4–5 คัดกรองความปลอดภัย การตรวจร่างกาย และอัลตราซาวด์</div>
      <table class="opd-p-table">
        <tr>
          <td class="opd-p-lbl">ข้อห้ามใช้ยา</td>
          <td>${contraFlags.length ? `<strong style="color:#B83227;">พบ: ${escapeHtml(contraFlags.join(', '))}</strong>` : 'ไม่พบข้อห้ามใช้ยา'}</td>
          <td class="opd-p-lbl">ข้อควรระวัง</td>
          <td>${precautionFlags.length ? `<strong style="color:#744D09;">พบ: ${escapeHtml(precautionFlags.join(', '))}</strong>` : 'ไม่พบข้อควรระวัง'}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">น้ำหนัก/ส่วนสูง/BMI</td>
          <td>${escapeHtml(s5.weightKg)} กก. / ${escapeHtml(s5.heightCm)} ซม. / <strong>BMI ${escapeHtml(s5.bmi)}</strong> (${escapeHtml(s5.bmiCategory)})</td>
          <td class="opd-p-lbl">Vital Signs</td>
          <td>T ${escapeHtml(s5.temp || '-')}°C | P ${escapeHtml(s5.pulse || '-')}/m | R ${escapeHtml(s5.resp || '-')}/m | BP ${escapeHtml(s5.bp || '-')}</td>
        </tr>
        <tr>
          <td class="opd-p-lbl">Ultrasound</td>
          <td colspan="3"><strong>${escapeHtml(s5.ultrasoundStatus)}</strong> ${s5.ultrasoundStatus === 'ตรวจแล้ว - ตั้งครรภ์ในมดลูก' ? `— อายุครรภ์ ${escapeHtml(s5.ultrasoundGaText)}` : ''}</td>
        </tr>
      </table>

      <div class="opd-p-sec">ส่วนที่ 6 ใบยินยอมรับการยุติการตั้งครรภ์ (Informed Consent)</div>
      <table class="opd-p-table">
        <tr>
          <td colspan="2">
            ข้าพเจ้า <strong>${escapeHtml(s1.displayName)}</strong> โทร. <strong>${escapeHtml(s1.phone)}</strong>
            สมัครใจรับบริการยุติการตั้งครรภ์โดยวิธี <strong>${escapeHtml(c.method || '-')}</strong>
            ได้รับทราบข้อมูลก่อนยินยอม วิธีใช้ยา ประสิทธิภาพ อาการข้างเคียง ความเสี่ยง สัญญาณอันตราย การตรวจติดตามผล และการคุมกำเนิดครบถ้วนแล้ว
            (ลงนามและส่งเมื่อ: ${escapeHtml(data.submittedAtThai)})${data.editedAtThai ? `<br>เจ้าหน้าที่แก้ไขข้อมูลล่าสุด: ${escapeHtml(data.editedAtThai)}` : ''}
          </td>
        </tr>
        <tr>
          <td style="width:50%; text-align:center;">
            ${c.patientSignature ? `<img src="${c.patientSignature}" class="opd-p-sig-img" alt="ลายเซ็นผู้รับบริการ" />` : '<div style="height:55px;"></div>'}
            <div>ลงชื่อผู้รับบริการ (${escapeHtml(s1.displayName)})</div>
          </td>
          <td style="width:50%; text-align:center;">
            ${c.guardianSignature ? `<img src="${c.guardianSignature}" class="opd-p-sig-img" alt="ลายเซ็นผู้ปกครอง" />` : '<div style="height:55px;"></div>'}
            <div>ลงชื่อผู้ปกครอง ${s1.guardian.name ? `(${escapeHtml(s1.guardian.name)})` : '(กรณีอายุ < 15 ปี)'}</div>
          </td>
        </tr>
      </table>

      <div class="opd-p-sec" style="page-break-before: always; break-before: page;">ส่วนที่ 7 หลักฐานภาพถ่ายแนบประกอบเวชระเบียน</div>
      <div class="opd-p-photos">
        ${photoItems.map((item) => `
          <div class="opd-p-photo-box">
            <div style="font-weight:700; font-size:11px;">${escapeHtml(item.label)}</div>
            ${item.src ? `<img src="${item.src}" alt="${escapeHtml(item.label)}" />` : '<div style="padding:30px 0; color:#888;">ไม่ได้แนบภาพ</div>'}
          </div>
        `).join('')}
      </div>
    `;
  }

  /* ========================================================================
     Submit Handler
  ======================================================================== */
  function handleSubmit(e) {
    e.preventDefault();
    if (STAFF) {
      if (idProblem()) { showToast('เลขบัตรไม่ถูกต้อง'); $('id_number').focus(); return; }
      busy(async () => {
        await store(true);
        location.reload(); // shows the saved state, alerts and what is still missing
      });
      return;
    }
    if (!validateForm()) return;
    busy(async () => {
      await store(true);
      const now = new Date();
      session.sent = `${formatThaiDateLong(now)} เวลา ${now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' })} น.`;
      renderPrintableOpd(collectPayload());
      $('success-title').textContent = 'ส่งข้อมูลให้คลินิกเรียบร้อยแล้ว';
      $('success-ref').textContent = `รหัสอ้างอิง: ${session.ref}`;
      $('intake-form').hidden = true;
      $('success-panel').hidden = false;
      document.body.classList.add('sent'); // saving a draft now would take the sent form back
      $('success-panel').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  }

  async function copyLink(btn) {
    const box = btn.parentElement.querySelector('[data-edit-link]');
    try {
      await navigator.clipboard.writeText(box.value);
    } catch (_) { // some in-app browsers block the clipboard API
      box.focus();
      box.select();
      if (!document.execCommand('copy')) { showToast('กดค้างที่ลิงก์เพื่อคัดลอก', 5000); return; }
    }
    showToast('คัดลอกแล้ว ต่อไปวางลิงก์ในแชท LINE แล้วกดส่ง', 5000);
  }

  /* ========================================================================
     Bootstrap
  ======================================================================== */
  document.addEventListener('DOMContentLoaded', () => {
    initClinicConfig();
    populateDateSelectors();
    setupConditionalLogic();
    setupPhotoUploaders();
    setupScrollSpy();

    patientSigPad = new SignaturePad($('patient-sig-canvas'), $('clear-patient-sig'));
    guardianSigPad = new SignaturePad($('guardian-sig-canvas'), $('clear-guardian-sig'));

    // Auto-calc listeners
    ['dob_day', 'dob_month', 'dob_year_be'].forEach((id) => {
      $(id).addEventListener('change', calculateAge);
    });
    ['lmp_day', 'lmp_month', 'lmp_year_be'].forEach((id) => {
      $(id).addEventListener('change', calculateGA);
    });
    ['weight_kg', 'height_cm'].forEach((id) => {
      $(id).addEventListener('input', calculateBMI);
    });

    // Track unsaved changes & update progress
    const form = $('intake-form');
    ['input', 'change'].forEach((type) => {
      form.addEventListener(type, () => {
        dirty = true;
        updateProgress();
      });
    });
    META_FIELDS.forEach((id) => $(id).addEventListener('input', () => { dirty = true; }));
    window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });
    form.addEventListener('submit', handleSubmit);

    // Preview / Print OPD A4 button
    $('btn-preview-print').addEventListener('click', () => {
      const payload = collectPayload();
      renderPrintableOpd(payload);
      window.print();
    });

    $('btn-print-opd').addEventListener('click', () => {
      window.print();
    });

    $('btn-back-edit').addEventListener('click', () => {
      $('success-panel').hidden = true;
      $('intake-form').hidden = false;
      document.body.classList.remove('sent');
      // The signature belongs to what was just sent; a change needs a new one
      patientSigPad.clear();
      guardianSigPad.clear();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    $('btn-reset-form').addEventListener('click', () => {
      if (!confirm('ล้างหน้านี้และเริ่มแบบฟอร์มเปล่าใช่หรือไม่? แบบฟอร์มที่บันทึกไว้แล้วจะไม่ถูกลบ')) return;
      dirty = false;
      location.replace(location.pathname);
    });

    $('btn-save-draft').addEventListener('click', saveDraft);
    $('btn-save-draft-2').addEventListener('click', saveDraft);
    $('link-modal-close').addEventListener('click', () => { $('link-modal').hidden = true; });
    document.querySelectorAll('[data-copy-link]').forEach((btn) => btn.addEventListener('click', () => copyLink(btn)));

    // Section pills scroll without touching the address, which holds the private link
    document.querySelectorAll('.step-pill').forEach((p) => {
      p.addEventListener('click', (e) => {
        e.preventDefault();
        document.querySelector(p.getAttribute('href')).scrollIntoView({ behavior: 'smooth' });
      });
    });

    if (STAFF) {
      document.body.classList.add('staff');
      $('submit-label').textContent = 'บันทึกการแก้ไข';
      busy(async () => loadSaved(await call({ do: 'open' })));
      return;
    }
    const linkToken = () => (location.hash.match(/[#&]e=([0-9a-f]+)/) || [])[1] || '';
    window.addEventListener('hashchange', () => { if (linkToken() && linkToken() !== session.token) location.reload(); });
    session.token = linkToken();
    if (session.token) {
      showLink();
      $('intake-form').hidden = true;
      $('unlock-panel').hidden = false;
      document.body.classList.add('locked');
      $('unlock-form').addEventListener('submit', (e) => {
        e.preventDefault();
        busy(async () => {
          session.id = $('unlock-id').value.trim();
          $('unlock-error').hidden = true;
          let state;
          try {
            state = await call({ do: 'open' });
          } catch (err) {
            $('unlock-error').textContent = err.message;
            $('unlock-error').hidden = false;
            return;
          }
          // Not awaited: the answers show at once and the photos follow
          loadSaved(state);
        });
      });
      // "./" keeps the same page, so the browser would only drop the private link
      $('unlock-new').addEventListener('click', (e) => { e.preventDefault(); location.replace(location.pathname); });
    }
    updateProgress();
  });
})();
