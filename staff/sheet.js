// Connects the shared A4 sheet (../app.js) to the patient database.
(function () {
  'use strict';
  const $ = (id) => document.getElementById(id);
  const panel = $('staff-panel');
  const saveBtn = $('staff-save');
  const linkBtn = $('open-link-modal-btn');
  const inputs = {
    n: $('patient-name-input'), d1d: $('dose1-date'), d1t: $('dose1-time'), d2d: $('dose2-date'), d2t: $('dose2-time'),
    f7: $('followup-7d-date'), f14: $('followup-14d-date'), id: $('staff-id'), ph: $('staff-ph'), note: $('staff-note'),
  };

  // Fill the sheet. Order matters: dose 2 recalculates the follow-up dates, which are then restored.
  const rec = JSON.parse(panel.dataset.record);
  for (const k of Object.keys(inputs)) {
    inputs[k].value = rec[k];
    inputs[k].dispatchEvent(new Event('change'));
  }
  document.querySelector(`[data-pack-mode="${rec.pk}"]`).click();
  if (rec.m) document.querySelector(`[data-pick-method="${rec.m}"]`).click();
  document.querySelector(`[data-line-id="${rec.ln}"]`).click();

  const active = (attr) => document.querySelector(`[data-${attr}].active`);
  function collect() {
    const out = {};
    for (const k of Object.keys(inputs)) out[k] = inputs[k].value.trim();
    out.pk = active('pack-mode').dataset.packMode;
    out.m = active('pick-method')?.dataset.pickMethod || '';
    out.ln = active('line-id').dataset.lineId;
    return out;
  }
  let saved = JSON.stringify(collect());
  const dirty = () => JSON.stringify(collect()) !== saved;
  window.addEventListener('beforeunload', (e) => { if (dirty()) e.preventDefault(); });

  function say(text, bad) {
    const m = $('staff-msg');
    m.textContent = text;
    m.classList.toggle('bad', Boolean(bad));
    m.hidden = false;
    if (bad) panel.scrollIntoView({ block: 'center' });
  }

  async function send(url, data) {
    for (let attempt = 0; attempt < 2; attempt++) {
      const res = await fetch(url, { method: 'POST', body: new URLSearchParams({ ...data, csrf: panel.dataset.csrf }) });
      if ((res.headers.get('content-type') || '').includes('json')) return res.json();
      // Signed in again in another tab: pick up the new form token and retry once.
      const page = new DOMParser().parseFromString(await (await fetch('edit.php')).text(), 'text/html');
      const token = page.getElementById('staff-panel')?.dataset.csrf;
      if (!token) break;
      panel.dataset.csrf = token;
    }
    throw new Error('session');
  }

  async function save() {
    const data = collect();
    const r = await send('edit.php' + (panel.dataset.id ? '?id=' + panel.dataset.id : ''), { ...data, intake: panel.dataset.intake || '' });
    if (r.error) { say(r.error, true); return false; }
    saved = JSON.stringify(data);
    panel.dataset.id = r.id;
    history.replaceState(null, '', 'edit.php?id=' + r.id);
    $('staff-title').textContent = 'แก้ไขข้อมูลคนไข้';
    return true;
  }

  // What the patient wrote in the intake form that matters before giving the medicine
  function showInfo(r) {
    const box = $('intake-info');
    const head = document.createElement('p');
    const link = document.createElement('a');
    link.href = 'intake.php?id=' + r.id;
    link.target = '_blank';
    link.textContent = 'เปิดแบบฟอร์มของคนไข้';
    head.append(link, r.ga ? ' · อายุครรภ์ ' + r.ga : '');
    box.replaceChildren(head);
    const lines = r.alerts.concat(r.reviewed ? [] : ['แพทย์ยังไม่ได้ตรวจแบบฟอร์มนี้'],r.missing.length ? ['แบบฟอร์มยังไม่ครบ ขาดส่วนที่ ' + r.missing.join(', ')] : []);
    if (lines.length) {
      const ul = document.createElement('ul');
      ul.append(...lines.map((t) => Object.assign(document.createElement('li'), { textContent: t })));
      box.append(ul);
    }
    box.hidden = false;
  }
  if (panel.dataset.info) showInfo(JSON.parse(panel.dataset.info));
  else if (!panel.dataset.pick) {
    $('intake-info').append(Object.assign(document.createElement('p'), { textContent: 'ยังไม่มีแบบฟอร์ม OPD ให้ตรวจอายุครรภ์ การแพ้ยา และข้อห้ามใช้ยาก่อนให้ยา' }));
    $('intake-info').hidden = false;
  }

  // Called by picker.js, or on load from edit.php?intake=
  window.staffPick = async (id) => {
    try {
      const r = await send('intake.php?id=' + id, { do: 'pick' });
      if (r.error) throw new Error(r.error);
      if (r.linked) { say('แบบฟอร์มนี้มีเอกสารแล้ว กรุณาเปิดจากหน้าคนไข้', true); return; }
      for (const [k, v] of Object.entries({ n: r.n, id: r.idn, ph: r.ph })) {
        inputs[k].value = v;
        inputs[k].dispatchEvent(new Event('input'));
        inputs[k].dispatchEvent(new Event('change'));
      }
      panel.dataset.intake = r.id;
      showInfo(r);
    } catch (err) {
      say(err.message === 'session' ? 'หมดเวลาเข้าสู่ระบบ กรุณาเข้าสู่ระบบใหม่' : err.message, true);
    }
  };
  if (panel.dataset.pick) window.staffPick(panel.dataset.pick);

  async function busy(fn) {
    if (saveBtn.disabled) return;
    saveBtn.disabled = linkBtn.disabled = true;
    try { await fn(); }
    catch { say('บันทึกไม่สำเร็จ ข้อมูลยังอยู่ในหน้านี้ ให้เข้าสู่ระบบในแท็บใหม่ แล้วกดอีกครั้ง', true); }
    saveBtn.disabled = linkBtn.disabled = false;
  }

  saveBtn.addEventListener('click', () => busy(async () => { if (await save()) say('บันทึกแล้ว'); }));

  // A link is always made from what is stored: save first, log it, then let app.js encrypt it.
  const modalId = $('clinic-patient-id');
  const modalPhone = $('clinic-patient-phone');
  modalId.readOnly = modalPhone.readOnly = true;
  window.addEventListener('click', (e) => {
    if (!linkBtn.contains(e.target)) return;
    e.stopImmediatePropagation();
    busy(async () => {
      if ((dirty() || !panel.dataset.id) && !(await save())) return;
      const r = await send('view.php?id=' + panel.dataset.id, { do: 'link' });
      say('บันทึกแล้ว');
      modalId.value = r.id;
      modalPhone.value = r.ph;
      $('generated-link-box').hidden = true;
      $('link-modal').hidden = false;
      $('patient-link-form').requestSubmit();
    });
  }, true);
})();
