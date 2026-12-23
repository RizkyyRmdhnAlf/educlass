/* Absensi siswa: pindai QR dengan kamera browser, atau kirim kode. */
(() => {
  'use strict';
  const root = document.querySelector('[data-checkin]');
  if (!root) return;
  const $ = (s) => root.querySelector(s);
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const LETTER = { hadir: 'H', terlambat: 'T', izin: 'I', sakit: 'S', alpa: 'A' };
  const errorBox = $('[data-error]'), result = $('[data-result]'), forms = $('[data-forms]');
  let busy = false;

  const showError = (message) => { errorBox.textContent = message; errorBox.hidden = !message; };

  async function send(payload) {
    if (busy) return false;
    busy = true; showError('');
    try {
      const res = await fetch(root.dataset.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(payload) });
      const body = await res.json().catch(() => ({}));
      if (res.ok && body.ok) { success(body); return true; }
      if (res.status === 419 || res.status === 401) showError('Sesi masukmu berakhir. Muat ulang halaman, masuk lagi, lalu absen kembali.');
      else showError((body.errors && Object.values(body.errors).flat()[0]) || body.message || 'Server sedang bermasalah. Absensi belum tercatat; coba lagi.');
      return false;
    } catch {
      showError('Tidak ada koneksi. Absensi belum tercatat; periksa internet lalu coba lagi.');
      return false;
    } finally { busy = false; }
  }

  function success(body) {
    stop();
    result.replaceChildren();
    const mark = document.createElement('span'); mark.className = 'mark ' + body.status; mark.textContent = LETTER[body.status] || '';
    mark.setAttribute('aria-hidden', 'true');
    const text = document.createElement('p'); text.className = 'strong'; text.textContent = body.message;
    result.append(mark, text);
    result.hidden = false; forms.hidden = true;
    navigator.vibrate?.(80);
  }

  // --- Tautan QR yang dibuka dari kamera bawaan ponsel
  const tokenForm = $('[data-token-form]');
  if (tokenForm) {
    tokenForm.addEventListener('submit', (e) => { e.preventDefault(); e.stopImmediatePropagation(); send({ token: root.dataset.token }); });
    send({ token: root.dataset.token });
  }

  // --- Kode
  const codeForm = $('[data-code-form]');
  codeForm?.addEventListener('submit', (e) => { e.preventDefault(); e.stopImmediatePropagation(); send({ code: codeForm.elements.code.value }); });

  // --- Kamera
  const scanBtn = $('[data-scan]'), stopBtn = $('[data-stop]'), box = $('[data-scanner]'), video = box?.querySelector('video');
  let stream = null, timer = null, last = '';

  function stop() {
    clearTimeout(timer);
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    if (box) { box.hidden = true; scanBtn.hidden = false; stopBtn.hidden = true; }
  }

  async function detector() {
    if ('BarcodeDetector' in window) {
      try {
        if ((await BarcodeDetector.getSupportedFormats()).includes('qr_code')) {
          const d = new BarcodeDetector({ formats: ['qr_code'] });
          return async () => (await d.detect(video))[0]?.rawValue;
        }
      } catch { /* pakai jsQR */ }
    }
    const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
    return async () => {
      const scale = Math.min(1, 640 / Math.max(video.videoWidth, video.videoHeight));
      canvas.width = Math.round(video.videoWidth * scale); canvas.height = Math.round(video.videoHeight * scale);
      if (!canvas.width) return null;
      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
      return window.jsQR?.(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' })?.data;
    };
  }

  scanBtn?.addEventListener('click', async () => {
    showError('');
    if (!navigator.mediaDevices?.getUserMedia) return showError(window.isSecureContext ? 'Browser ini tidak bisa membuka kamera. Ketik kode sesi saja.' : 'Kamera hanya bisa dibuka lewat alamat HTTPS. Ketik kode sesi saja.');
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false });
    } catch (e) {
      return showError(e.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau ketik kode sesi.' : 'Kamera tidak bisa dibuka. Ketik kode sesi saja.');
    }
    box.hidden = false; scanBtn.hidden = true; stopBtn.hidden = false;
    video.srcObject = stream;
    await video.play().catch(() => {});
    const read = await detector();
    const loop = async () => {
      if (!stream) return;
      const raw = await read().catch(() => null);
      if (raw && raw !== last && !busy) {
        last = raw;
        const token = raw.match(/\/a\/([\w.-]+)$/)?.[1];
        if (token) { if (await send({ token })) return; } else showError('Ini bukan QR absensi. Arahkan kamera ke QR di layar guru.');
      }
      timer = setTimeout(loop, 140);
    };
    loop();
  });
  stopBtn?.addEventListener('click', stop);
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
})();
