/* Perilaku umum: menu, dialog, konfirmasi, cegah kirim ganda, unggahan dengan progres. */
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  // --- Menu samping di layar kecil
  const menuBtn = $('[data-menu]'), side = $('#menu');
  if (menuBtn && side) {
    let scrim;
    const toggle = (open) => {
      side.classList.toggle('open', open);
      menuBtn.setAttribute('aria-expanded', open);
      if (open) {
        scrim = document.createElement('div');
        scrim.className = 'scrim';
        scrim.addEventListener('click', () => toggle(false));
        document.body.append(scrim);
        $('a', side)?.focus();
      } else { scrim?.remove(); menuBtn.focus(); }
    };
    menuBtn.addEventListener('click', () => toggle(true));
    side.addEventListener('keydown', (e) => { if (e.key === 'Escape' && side.classList.contains('open')) toggle(false); });
  }

  // --- Dialog
  document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-open]');
    if (open) {
      const dialog = document.getElementById(open.dataset.open);
      if (open.dataset.pickCourse) { const s = $('[data-course]', dialog); if (s) s.value = open.dataset.pickCourse; }
      if (open.dataset.edit) {
        const form = $('[data-edit-form]', dialog);
        form.action = open.dataset.edit;
        $('[data-edit-name]', dialog).textContent = open.dataset.name;
        $$('[name=status]', form).forEach((r) => { r.checked = r.value === open.dataset.current; });
        $('[name=reason]', form).value = '';
      }
      dialog.showModal();
    }
    if (e.target.closest('[data-close]') || e.target.matches('dialog')) e.target.closest('dialog')?.close();
    if (e.target.closest('[data-back]')) history.back();
  });

  // --- Konfirmasi dan pencegahan kirim ganda
  const confirmBox = document.createElement('dialog');
  confirmBox.setAttribute('aria-labelledby', 'tanya');
  confirmBox.innerHTML = '<form method="dialog" class="dialog-body"><p id="tanya" class="strong"></p><div class="form-actions"><button class="btn primary" value="ya"></button><button class="btn" value="">Batal</button></div></form>';

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.method === 'dialog' || e.defaultPrevented) return;
    if (form.dataset.confirm && !form.dataset.sure) {
      e.preventDefault();
      if (!confirmBox.isConnected) document.body.append(confirmBox);
      $('#tanya', confirmBox).textContent = form.dataset.confirm;
      const yes = $('[value=ya]', confirmBox), trigger = e.submitter;
      yes.textContent = trigger?.textContent.trim() || 'Lanjutkan';
      confirmBox.returnValue = '';
      confirmBox.onclose = () => { if (confirmBox.returnValue === 'ya') { form.dataset.sure = '1'; form.requestSubmit(trigger || undefined); } };
      confirmBox.showModal();
      return;
    }
    if (form.dataset.sending) { e.preventDefault(); return; }
    if (form.dataset.upload !== undefined) return upload(e, form);
    if (form.method === 'get' || form.dataset.download !== undefined) return;
    form.dataset.sending = '1';
    e.submitter?.setAttribute('aria-busy', 'true');
  });
  // Kembali lewat tombol "Back": formulir harus bisa dipakai lagi.
  window.addEventListener('pageshow', () => $$('form[data-sending]').forEach((f) => { delete f.dataset.sending; delete f.dataset.sure; $$('[aria-busy]', f).forEach((b) => b.removeAttribute('aria-busy')); }));

  // --- Unggahan: progres nyata, dan kegagalan jaringan tidak pernah terlihat seperti berhasil
  function upload(e, form) {
    const input = $('input[type=file]', form), files = input ? [...input.files] : [];
    if (!files.length || !window.FormData) { form.dataset.sending = '1'; e.submitter?.setAttribute('aria-busy', 'true'); return; }
    e.preventDefault();
    const box = $('[data-progress]', form), text = $('[data-progress-text]', form), bar = $('.meter i', form), button = e.submitter;
    const say = (message, bad) => { box.hidden = false; text.textContent = message; text.classList.toggle('error', !!bad); };
    const max = Number(input.dataset.maxMb || 0);
    const big = files.find((f) => max && f.size > max * 1048576);
    if (big) return say(`${big.name} lebih besar dari ${max} MB. Perkecil dulu, lalu pilih ulang.`, true);
    if (files.length > 5) return say('Maksimal 5 berkas sekali kirim.', true);

    const data = new FormData(form, button);
    const xhr = new XMLHttpRequest();
    form.dataset.sending = '1';
    button?.setAttribute('aria-busy', 'true');
    const fail = (message) => { delete form.dataset.sending; button?.removeAttribute('aria-busy'); say(message, true); };
    xhr.upload.onprogress = (ev) => {
      const p = ev.lengthComputable ? Math.round(ev.loaded / ev.total * 100) : 0;
      bar.style.width = p + '%';
      say(p < 100 ? `Mengunggah ${p}%` : 'Menyimpan di server…');
    };
    xhr.onload = () => {
      let body = {};
      try { body = JSON.parse(xhr.responseText); } catch { /* bukan JSON */ }
      if (xhr.status === 200 && body.redirect) { location.assign(body.redirect); return; }
      const first = body.errors ? Object.values(body.errors).flat()[0] : null;
      if (xhr.status === 401 || xhr.status === 419) return fail('Sesi masuk berakhir. Buka tab baru dan masuk lagi, lalu kirim ulang.');
      fail(first || (xhr.status < 500 && body.message) || (xhr.status === 413 ? 'Berkas terlalu besar untuk server.' : 'Server menolak kiriman ini. Belum ada yang tersimpan.'));
    };
    xhr.onerror = xhr.ontimeout = () => fail('Koneksi terputus. Belum ada yang tersimpan; coba kirim lagi.');
    xhr.open('POST', form.action);
    xhr.setRequestHeader('X-Upload', '1');
    xhr.setRequestHeader('Accept', 'application/json');
    say('Mengunggah…');
    xhr.send(data);
  }

  // --- Isian yang bergantung pada pilihan lain
  $$('[data-toggle-type]').forEach((select) => {
    const root = select.closest('form');
    const sync = () => $$('[data-type-block]', root).forEach((b) => { b.hidden = b.disabled = b.dataset.typeBlock !== select.value; });
    select.addEventListener('change', sync);
    sync();
  });

  // --- Saring daftar dan pilih semua
  $$('[data-filter]').forEach((input) => input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    $$(input.dataset.filter + ' .check').forEach((row) => { row.hidden = q !== '' && !row.textContent.toLowerCase().includes(q); });
  }));
  $$('[data-filter]').forEach((input) => input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); }));
  $$('[data-check-all]').forEach((all) => all.addEventListener('change', () =>
    $$(all.dataset.checkAll + ' .check:not([hidden]) input').forEach((c) => { c.checked = all.checked; })));

  // --- Halaman masuk: kolom nama LJK yang ikut terisi saat username diketik
  const grid = $('[data-name-grid]');
  if (grid) {
    const COLS = innerWidth < 420 ? 10 : 12, letters = [...'ABCDEFGHIJKLMNOPQRSTUVWXYZ'], cols = [];
    for (let c = 0; c < COLS; c++) {
      const col = document.createElement('div'); col.className = 'col';
      const head = document.createElement('b'); col.append(head);
      const dots = letters.map((l) => { const i = document.createElement('i'); i.textContent = l; col.append(i); return i; });
      grid.append(col); cols.push({ head, dots });
    }
    const fill = (word) => cols.forEach(({ head, dots }, c) => { const ch = word[c] || ''; head.textContent = ch; dots.forEach((d, i) => d.classList.toggle('on', letters[i] === ch)); });
    const source = $('[data-name-source]');
    const sync = () => fill((source?.value.split('@')[0].toUpperCase().replace(/[^A-Z]/g, '')) || grid.dataset.nameGrid);
    source?.addEventListener('input', sync);
    sync();
  }

  if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/sw.js').catch(() => {});
})();
