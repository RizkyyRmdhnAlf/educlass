/* Layar sesi guru: QR berganti otomatis dan daftar hadir diperbarui langsung. */
(() => {
  'use strict';
  const root = document.querySelector('[data-session]');
  if (!root) return;
  const $ = (s) => root.querySelector(s), $$ = (s) => [...root.querySelectorAll(s)];
  const state = root.dataset.state, total = Number(root.dataset.total);
  let url = null, failures = 0, qrTimer, meterTimer;

  // Saringan daftar siswa
  const filter = $('[data-roster-filter]');
  const applyFilter = () => $$('[data-student]').forEach((li) => { li.hidden = !!filter.value && li.dataset.status !== filter.value; });
  filter?.addEventListener('change', applyFilter);

  if (state === 'selesai') return;

  function drawQr(text) {
    const qr = window.qrcode(0, 'M');
    qr.addData(text); qr.make();
    const n = qr.getModuleCount(), quiet = 3, size = n + quiet * 2;
    let d = '';
    for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (qr.isDark(r, c)) d += `M${c + quiet} ${r + quiet}h1v1h-1z`;
    const ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', `0 0 ${size} ${size}`); svg.setAttribute('shape-rendering', 'crispEdges');
    const path = document.createElementNS(ns, 'path'); path.setAttribute('d', d); path.setAttribute('fill', '#000');
    svg.append(path);
    $('[data-qr]').replaceChildren(svg);
  }

  function update(data) {
    if (data.state !== state) { location.reload(); return; }
    if (data.url && data.url !== url) { url = data.url; drawQr(url); }
    if (data.code) { const boxes = $$('[data-code] span'); [...data.code].forEach((ch, i) => { if (boxes[i]) boxes[i].textContent = ch; }); }

    const counts = { none: total - data.records.length };
    for (const r of data.records) {
      counts[r.status] = (counts[r.status] || 0) + 1;
      const li = $(`[data-student="${r.student}"]`);
      if (!li || li.dataset.status === r.status) continue;
      li.dataset.status = r.status;
      const mark = li.querySelector('.mark'); mark.className = 'mark ' + r.status; mark.title = r.label;
      mark.firstElementChild.textContent = r.letter; mark.lastElementChild.textContent = r.label;
      li.querySelector('[data-info]').textContent = r.time ? `Pukul ${r.time}` : r.label;
      const btn = li.querySelector('[data-edit]'); btn.dataset.current = r.status; btn.firstChild.textContent = 'Ubah';
    }
    $$('[data-count]').forEach((b) => { b.textContent = counts[b.dataset.count] || 0; });
    const present = $('[data-present]'); if (present) present.textContent = data.records.length;
    if (filter?.value) applyFilter();

    // Ambil QR baru tepat saat yang lama berganti
    clearTimeout(qrTimer); qrTimer = setTimeout(poll, Math.max(1, data.next) * 1000 + 150);
    const meter = $('[data-qr-meter]');
    if (meter) {
      clearInterval(meterTimer);
      const end = performance.now() + data.next * 1000;
      const tick = () => { meter.style.width = Math.max(0, Math.min(100, (end - performance.now()) / 200)) + '%'; };
      tick(); meterTimer = setInterval(tick, 500);
    }
  }

  async function poll() {
    try {
      const res = await fetch(root.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (res.status === 401 || res.status === 419) { location.reload(); return; }
      if (!res.ok) throw new Error(res.status);
      failures = 0; update(await res.json());
    } catch { failures++; }
    const warn = $('[data-offline]'); if (warn) warn.hidden = failures < 2;
  }

  poll();
  setInterval(() => { if (!document.hidden) poll(); }, 3500);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });

  const full = $('[data-fullscreen]');
  if (full && !document.fullscreenEnabled) full.hidden = true;
  full?.addEventListener('click', () => $('[data-projector]').requestFullscreen().catch(() => {}));
})();
