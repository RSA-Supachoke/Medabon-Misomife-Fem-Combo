// Patient list under the name box of the A4 sheet. Typing a name by hand still works.
(function () {
  'use strict';
  const input = document.getElementById('patient-name-input');
  const panel = document.getElementById('staff-panel');
  if (!input || (panel && panel.dataset.id)) return; // a saved patient keeps their own name
  const list = document.createElement('ul');
  list.className = 'pick-list no-print';
  list.id = 'pick-list';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', 'คนไข้ที่กรอกแบบฟอร์ม');
  list.hidden = true;
  document.body.append(list);
  for (const [k, v] of Object.entries({ role: 'combobox', 'aria-expanded': 'false', 'aria-controls': 'pick-list', 'aria-autocomplete': 'list', autocomplete: 'off', placeholder: 'เลือกหรือพิมพ์ชื่อ' })) input.setAttribute(k, v);
  input.classList.add('pick-input');

  let people = null;
  let shown = [];
  let at = -1;

  function close() {
    list.hidden = true;
    at = -1;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
  }
  function note(text) {
    const li = document.createElement('li');
    li.className = 'pick-none';
    li.textContent = text;
    list.replaceChildren(li);
  }
  function draw() {
    const term = input.value.trim().toLowerCase();
    shown = people.filter((p) => !term || p.n.toLowerCase().includes(term) || p.last4.includes(term));
    at = -1;
    if (!shown.length) note(people.length ? 'ไม่พบชื่อนี้ในแบบฟอร์ม พิมพ์ชื่อเองได้' : 'ยังไม่มีแบบฟอร์มที่รอทำเอกสาร');
    else list.replaceChildren(...shown.map((p, i) => {
      const li = document.createElement('li');
      li.id = 'pick-' + i;
      li.setAttribute('role', 'option');
      const name = document.createElement('strong');
      name.textContent = p.n || '(ยังไม่ใส่ชื่อ)';
      const more = document.createElement('span');
      more.textContent = `บัตรลงท้าย ${p.last4} · ${p.date} · ${p.done ? 'ส่งแล้ว' : 'ยังไม่ส่ง'}`;
      li.append(name, more);
      li.addEventListener('pointerdown', (e) => e.preventDefault()); // keep focus so the click lands
      li.addEventListener('click', () => choose(p));
      return li;
    }));
    const r = input.getBoundingClientRect();
    const width = Math.min(Math.max(r.width, 280), document.documentElement.clientWidth - 16);
    list.style.width = width + 'px';
    list.style.left = Math.max(8, Math.min(r.left, document.documentElement.clientWidth - width - 8)) + window.scrollX + 'px';
    list.style.top = r.bottom + window.scrollY + 4 + 'px';
    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
  }
  async function open() {
    if (!people) {
      try {
        const res = await fetch('intakes.php?list=1');
        if (!(res.headers.get('content-type') || '').includes('json')) throw new Error('session');
        people = await res.json();
      } catch { return; } // the box still works as plain text
    }
    if (document.activeElement === input) draw();
  }
  function choose(p) {
    close();
    if (window.staffPick) window.staffPick(p.id);
    else location.href = 'edit.php?intake=' + p.id;
  }
  input.addEventListener('focus', open);
  input.addEventListener('click', () => { if (list.hidden) open(); });
  input.addEventListener('input', (e) => { if (e.isTrusted && people) draw(); });
  input.addEventListener('blur', close);
  input.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') return close();
    if (list.hidden) { if (e.key === 'ArrowDown') open(); return; }
    if (e.key === 'Enter' && at >= 0) { e.preventDefault(); return choose(shown[at]); }
    if ((e.key !== 'ArrowDown' && e.key !== 'ArrowUp') || !shown.length) return;
    e.preventDefault();
    at = (at + (e.key === 'ArrowDown' ? 1 : -1) + shown.length) % shown.length;
    [...list.children].forEach((li, i) => li.setAttribute('aria-selected', String(i === at)));
    list.children[at].scrollIntoView({ block: 'nearest' });
    input.setAttribute('aria-activedescendant', 'pick-' + at);
  });
})();
