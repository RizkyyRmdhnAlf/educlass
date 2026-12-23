/* Layar ujian.
   - Batas waktu berasal dari server; jam perangkat tidak dipakai.
   - Setiap perubahan diberi nomor urut (rev), ditulis ke perangkat, lalu dikirim. Gagal kirim = dicoba lagi.
   - Status "tersimpan" hanya muncul setelah server mengonfirmasi. */
(() => {
  'use strict';
  const root = document.querySelector('[data-exam]');
  if (!root) return;
  const cfg = JSON.parse(document.getElementById('exam-data').textContent);
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const $ = (s, el = root) => el.querySelector(s), $$ = (s, el = root) => [...el.querySelectorAll(s)];
  const STORE = 'educlass.percobaan.' + cfg.attempt;
  const qs = cfg.questions;
  const letters = 'ABCDEFGHIJ';

  // ---------------------------------------------------------------- Keadaan
  const local = readLocal();
  const answers = new Map(qs.map((q) => {
    const a = { option: q.answer.option, text: q.answer.text || '', rev: q.answer.rev, savedRev: q.answer.rev };
    const mine = local.answers[q.id];
    if (mine && mine.rev > a.rev) Object.assign(a, { option: mine.option, text: mine.text, rev: mine.rev }); // belum sempat terkirim
    return [q.id, a];
  }));
  const flags = new Set(local.flags);
  let current = Math.min(local.current, qs.length - 1);
  let inflight = null, timer = null, dropped = 0, backoff = 0, finished = false, online = true;

  function readLocal() {
    try { const v = JSON.parse(localStorage.getItem(STORE)); if (v) return { answers: v.answers || {}, flags: v.flags || [], current: v.current || 0 }; } catch { /* penyimpanan tidak tersedia */ }
    return { answers: {}, flags: [], current: 0 };
  }
  function writeLocal() {
    const pending = {};
    answers.forEach((a, id) => { if (a.rev > a.savedRev) pending[id] = { option: a.option, text: a.text, rev: a.rev }; });
    try { localStorage.setItem(STORE, JSON.stringify({ answers: pending, flags: [...flags], current })); } catch { /* abaikan */ }
  }
  const dirty = () => [...answers].filter(([, a]) => a.rev > a.savedRev);
  const answered = (id) => { const a = answers.get(id); return a.option !== null || a.text.trim() !== ''; };
  const payload = () => dirty().map(([q, a]) => ({ q, option: a.option, text: a.text === '' ? null : a.text, rev: a.rev }));

  // ---------------------------------------------------------------- Waktu
  let base = cfg.now, mark = performance.now(), deadline = cfg.deadline;
  const serverNow = () => base + (performance.now() - mark);
  const syncClock = (b) => { if (b.now) { base = b.now; mark = performance.now(); } if (b.deadline) deadline = b.deadline; };
  const timerBox = $('[data-timer]');
  let announced = false;

  function tick() {
    if (finished) return;
    const left = Math.max(0, Math.ceil((deadline - serverNow()) / 1000));
    const h = Math.floor(left / 3600), m = Math.floor(left % 3600 / 60), s = left % 60, two = (n) => String(n).padStart(2, '0');
    timerBox.textContent = (h ? h + '.' : '') + two(m) + '.' + two(s);
    timerBox.classList.toggle('low', left <= 300);
    if (left <= 300 && left > 0 && !announced) { announced = true; const live = document.createElement('p'); live.className = 'sr'; live.setAttribute('role', 'alert'); live.textContent = 'Sisa waktu kurang dari 5 menit.'; root.append(live); }
    if (left <= 12 && dirty().length && !inflight) flush();
    if (left === 0) { finished = true; finish(true); }
  }

  // ---------------------------------------------------------------- Penyimpanan
  const saveBox = $('[data-save]');
  function paintSave() {
    const n = dirty().length;
    saveBox.classList.toggle('bad', !online && n > 0 || !online);
    saveBox.textContent = !online ? (n ? `${n} jawaban belum tersimpan. Menunggu koneksi…` : 'Koneksi terputus. Menyambung lagi…') : n || inflight ? 'Menyimpan…' : 'Jawaban tersimpan';
  }

  async function post(url, body) {
    const ctl = new AbortController(), t = setTimeout(() => ctl.abort(), 15000);
    try {
      return await fetch(url, { method: 'POST', signal: ctl.signal, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) });
    } finally { clearTimeout(t); }
  }

  function schedule(ms) { clearTimeout(timer); timer = setTimeout(flush, ms); }

  function flush() {
    if (inflight) return inflight;
    if (finished) return Promise.resolve();
    clearTimeout(timer);
    const sent = payload();
    inflight = (async () => {
      try {
        const res = await post(cfg.saveUrl, { answers: sent, dropped });
        const body = await res.json().catch(() => ({}));
        if (res.ok) {
          online = true; backoff = 0; dropped = 0; syncClock(body);
          for (const [id, rev] of Object.entries(body.saved || {})) { const a = answers.get(Number(id)); if (a) a.savedRev = Math.max(a.savedRev, rev); }
          // Ada versi lebih baru di server (mis. dari tab lain): jawaban di layar ini dikirim ulang sebagai yang terbaru.
          for (const [id, s] of Object.entries(body.stale || {})) { const a = answers.get(Number(id)); if (a) { a.savedRev = s.rev; a.rev = s.rev + 1; } }
        } else if (res.status === 409) {
          finished = true; clearLocal(); location.replace(cfg.doneUrl); return;
        } else if (res.status === 401 || res.status === 419) {
          online = false; saveBox.classList.add('bad');
          saveBox.textContent = 'Sesi masuk berakhir. Buka tab baru, masuk lagi, lalu muat ulang halaman ini. Jawaban aman di perangkat.';
          return;
        } else throw new Error('server ' + res.status);
      } catch {
        online = false; dropped++; backoff = Math.min(15000, (backoff || 1500) * 1.7);
      } finally {
        inflight = null; writeLocal();
      }
      paintSave();
      if (!online) schedule(backoff); else if (dirty().length) schedule(300);
    })();
    paintSave();
    return inflight;
  }

  function change(id, patch, wait) {
    const a = answers.get(id);
    Object.assign(a, patch); a.rev = Math.max(a.rev, a.savedRev) + 1;
    writeLocal(); paintSave(); paintSheet();
    if (online) schedule(wait);
  }

  function clearLocal() { try { localStorage.removeItem(STORE); } catch { /* abaikan */ } }

  // ---------------------------------------------------------------- Tampilan soal
  const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; };
  const box = $('[data-question]');

  function paintQuestion(focus) {
    const q = qs[current], a = answers.get(q.id);
    const head = el('div', 'row between');
    head.append(el('h2', null, `Soal ${current + 1} dari ${qs.length}`), el('span', 'muted small', `${String(q.points).replace('.', ',')} poin`));
    const parts = [head, el('div', 'body', q.body)];
    if (q.image) { const img = el('img'); img.src = q.image; img.alt = `Gambar soal ${current + 1}`; parts.push(img); }

    if (q.type === 'pilihan') {
      const set = el('fieldset', 'options'), legend = el('legend', 'sr', `Pilihan jawaban soal ${current + 1}`);
      set.append(legend);
      q.options.forEach((o, i) => {
        const label = el('label', 'option'), input = el('input');
        input.type = 'radio'; input.name = 'q' + q.id; input.checked = a.option === o.id;
        input.addEventListener('change', () => { change(q.id, { option: o.id }, 350); clear.hidden = false; });
        label.append(input, el('span', 'bubble', letters[i]), el('span', 'text', o.body));
        set.append(label);
      });
      const clear = el('button', 'link-btn', 'Hapus jawaban'); clear.type = 'button'; clear.hidden = a.option === null;
      clear.addEventListener('click', () => { change(q.id, { option: null }, 350); $$('input', set).forEach((r) => { r.checked = false; }); clear.hidden = true; });
      const wrap = el('div'); wrap.append(clear);
      parts.push(set, wrap);
    } else {
      const field = el('div', 'field'), label = el('label', null, 'Jawabanmu'), area = el('textarea', 'input');
      area.id = 'esai'; label.htmlFor = 'esai'; area.rows = 10; area.maxLength = 20000; area.value = a.text;
      area.addEventListener('input', () => change(q.id, { text: area.value }, 1500));
      area.addEventListener('blur', () => { if (dirty().length && online) flush(); });
      field.append(label, area); parts.push(field);
    }
    box.replaceChildren(...parts);
    $('[data-prev]').disabled = current === 0;
    $('[data-next]').disabled = current === qs.length - 1;
    $('[data-flag]').setAttribute('aria-pressed', flags.has(q.id));
    if (focus) { box.focus({ preventScroll: true }); window.scrollTo({ top: 0 }); }
  }

  // --- Lembar jawaban (LJK)
  const rows = $('[data-rows]');
  const sheet = qs.map((q, i) => {
    const row = el('button', 'ljk-row'); row.type = 'button';
    const dots = el('span', 'dots'); dots.setAttribute('aria-hidden', 'true');
    if (q.type === 'pilihan') q.options.forEach((_, k) => dots.append(el('i', null, letters[k]))); else dots.append(el('em', null, 'Esai'));
    const sr = el('span', 'sr'), flag = el('span', 'flag'); flag.setAttribute('aria-hidden', 'true');
    row.append(el('b', null, String(i + 1)), dots, flag, sr);
    row.addEventListener('click', () => { go(i); togglePanel(false); });
    rows.append(row);
    return { row, dots, sr, flag, q };
  });
  function paintSheet() {
    sheet.forEach(({ row, dots, sr, flag, q }, i) => {
      const a = answers.get(q.id), pick = q.options.findIndex((o) => o.id === a.option);
      if (q.type === 'pilihan') [...dots.children].forEach((d, k) => d.classList.toggle('on', k === pick));
      else { dots.firstChild.classList.toggle('on', answered(q.id)); dots.firstChild.textContent = answered(q.id) ? 'Esai terisi' : 'Esai'; }
      flag.textContent = flags.has(q.id) ? '⚑' : '';
      sr.textContent = (answered(q.id) ? (pick >= 0 ? `dijawab ${letters[pick]}` : 'dijawab') : 'belum dijawab') + (flags.has(q.id) ? ', ragu-ragu' : '');
      i === current ? row.setAttribute('aria-current', 'true') : row.removeAttribute('aria-current');
    });
    const n = qs.filter((q) => answered(q.id)).length;
    $$('[data-count]').forEach((c) => { c.textContent = `${n} dari ${qs.length} terjawab`; });
  }

  function go(i) { current = Math.max(0, Math.min(qs.length - 1, i)); writeLocal(); paintQuestion(true); paintSheet(); sheet[current].row.scrollIntoView({ block: 'nearest' }); }
  $('[data-prev]').addEventListener('click', () => go(current - 1));
  $('[data-next]').addEventListener('click', () => go(current + 1));
  $('[data-flag]').addEventListener('click', (e) => {
    const id = qs[current].id; flags.has(id) ? flags.delete(id) : flags.add(id);
    e.currentTarget.setAttribute('aria-pressed', flags.has(id)); writeLocal(); paintSheet();
  });
  const panel = $('[data-panel]'), toggle = $('[data-toggle-panel]');
  function togglePanel(open) { panel.classList.toggle('open', open); toggle.setAttribute('aria-expanded', open); }
  toggle.addEventListener('click', () => togglePanel(true));
  panel.addEventListener('click', (e) => { if (e.target === panel) togglePanel(false); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') togglePanel(false); });

  // ---------------------------------------------------------------- Pengiriman
  const dialog = document.getElementById('kirim'), sendBtn = $('[data-submit]', dialog), sendErr = $('[data-submit-error]', dialog);
  $('[data-finish]').addEventListener('click', () => {
    const blank = qs.map((q, i) => answered(q.id) ? 0 : i + 1).filter(Boolean), doubt = qs.map((q, i) => flags.has(q.id) ? i + 1 : 0).filter(Boolean);
    const summary = $('[data-summary]', dialog);
    summary.replaceChildren(el('p', null, `${qs.length - blank.length} dari ${qs.length} soal terjawab.`));
    if (blank.length) summary.append(el('p', 'error', `Belum dijawab: nomor ${blank.join(', ')}.`));
    if (doubt.length) summary.append(el('p', null, `Ditandai ragu-ragu: nomor ${doubt.join(', ')}.`));
    sendErr.hidden = true; togglePanel(false); dialog.showModal();
    if (dirty().length) flush();
  });
  sendBtn.addEventListener('click', () => finish(false));

  let sending = false;
  async function finish(auto) {
    if (sending) return;
    sending = true; finished = auto;
    sendBtn.setAttribute('aria-busy', 'true');
    if (auto) {
      if (dialog.open) dialog.close();
      box.replaceChildren(el('h2', null, 'Waktu habis'), el('p', null, 'Jawaban yang tersimpan sedang dikumpulkan. Jangan tutup halaman ini.'));
      $('.exam-nav').hidden = true; saveBox.textContent = 'Mengumpulkan…';
    }
    if (inflight) await inflight.catch(() => {});
    for (let wait = 1500; ; wait = Math.min(12000, wait * 1.6)) {
      try {
        const res = await post(cfg.submitUrl, { answers: auto ? [] : payload() });
        const body = await res.json().catch(() => ({}));
        if (res.ok) { finished = true; clearLocal(); location.replace(body.redirect); return; }
        if (res.status === 409) { finished = true; clearLocal(); location.replace(cfg.doneUrl); return; }
        if (res.status === 401 || res.status === 419) { fail('Sesi masuk berakhir. Masuk lagi di tab baru, lalu muat ulang halaman ini dan kirim ulang.'); return; }
        if (res.status === 422) { fail(body.message || 'Kiriman ditolak. Muat ulang halaman lalu coba lagi.'); return; }
        throw new Error('server');
      } catch {
        // Aman diulang: server hanya memproses satu pengiriman.
        const message = 'Belum terkirim karena koneksi. Dicoba lagi otomatis; jangan tutup halaman ini.';
        if (auto) saveBox.textContent = message; else { sendErr.textContent = message; sendErr.hidden = false; }
        saveBox.classList.add('bad');
        await new Promise((r) => setTimeout(r, wait));
      }
    }
  }
  function fail(message) { sending = false; finished = false; sendBtn.removeAttribute('aria-busy'); sendErr.textContent = message; sendErr.hidden = false; if (!dialog.open) dialog.showModal(); }

  // ---------------------------------------------------------------- Mulai
  window.addEventListener('online', () => { if (!finished) flush(); });
  document.addEventListener('visibilitychange', () => { if (!finished) flush(); }); // sinkronkan jam setelah layar terkunci
  window.addEventListener('beforeunload', (e) => { if (!finished && dirty().length) e.preventDefault(); });
  setInterval(tick, 500);
  setInterval(() => { if (dirty().length && online && !inflight) flush(); }, cfg.autosave);
  setInterval(() => { if (!dirty().length && !inflight && !document.hidden) flush(); }, 60000); // detak: cek koneksi dan jam
  paintQuestion(false); paintSheet(); paintSave(); tick();
  if (dirty().length) flush();
})();
