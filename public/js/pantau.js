/* Pemantauan ujian langsung untuk guru. */
(() => {
  'use strict';
  const root = document.querySelector('[data-monitor]');
  if (!root) return;
  const total = root.dataset.questions;
  async function poll() {
    if (document.hidden) return;
    try {
      const res = await fetch(root.dataset.monitor, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      let changed = false;
      for (const r of data.rows) {
        const tr = root.querySelector(`[data-student="${r.student}"]`);
        if (!tr) { changed = true; continue; }
        if (tr.querySelector('[data-status]').dataset.status !== r.status) changed = true;
        if (r.status !== 'belum') tr.querySelector('[data-answered]').textContent = `${r.answered}/${total}`;
      }
      if (changed && !document.querySelector('dialog[open], details[open]') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) location.reload();
    } catch { /* dicoba lagi pada putaran berikutnya */ }
  }
  setInterval(poll, 6000);
})();
