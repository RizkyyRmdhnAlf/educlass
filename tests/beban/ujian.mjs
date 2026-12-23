// Uji beban: N siswa masuk, mulai ujian hampir bersamaan, menyimpan jawaban berkala, lalu mengirim.
// Pakai: php artisan educlass:data-uji-beban --siswa=300   lalu
//        node tests/beban/ujian.mjs http://127.0.0.1:8080 <id ujian> 300 [menit mengerjakan]
const [base, exam, countArg = '300', minutesArg = '2'] = process.argv.slice(2);
if (!base || !exam) { console.error('Pakai: node tests/beban/ujian.mjs <alamat> <id ujian> [jumlah siswa] [menit]'); process.exit(1); }
const N = Number(countArg), WORK = Number(minutesArg) * 60000;
const LOGIN_RAMP = N * 220, START_WINDOW = 10000, SUBMIT_WINDOW = 10000, SAVE_EVERY = 10000;
const stats = {}, sleep = (ms) => new Promise((r) => setTimeout(r, ms)), rand = (n) => Math.random() * n;

function record(name, ms, ok) { const s = (stats[name] ??= { t: [], fail: 0 }); s.t.push(ms); if (!ok) s.fail++; }

class Student {
  constructor(i) { this.i = i; this.jar = {}; }
  async req(name, path, { method = 'GET', body, json } = {}) {
    const headers = { Cookie: Object.entries(this.jar).map(([k, v]) => `${k}=${v}`).join('; '), Accept: json ? 'application/json' : 'text/html' };
    if (json) { headers['Content-Type'] = 'application/json'; headers['X-CSRF-TOKEN'] = this.csrf; }
    const t = performance.now();
    let res, text = '';
    try {
      res = await fetch(path.startsWith('http') ? path : base + path, { method, headers, body: json ? JSON.stringify(json) : body, redirect: 'manual' });
      text = await res.text();
      for (const c of res.headers.getSetCookie()) { const [kv] = c.split(';'), at = kv.indexOf('='); this.jar[kv.slice(0, at)] = kv.slice(at + 1); }
    } catch (e) { text = String(e.cause || e); }
    record(name, performance.now() - t, res && res.status < 400);
    if (!res || res.status >= 400) errors.push(`${name} ${res?.status ?? ''} ${text.slice(0, 140)}`);
    const csrf = text.match(/name="csrf-token" content="([^"]+)"/)?.[1]; if (csrf) this.csrf = csrf;
    return { res, text };
  }
  async login() {
    await this.req('halaman masuk', '/masuk');
    await this.req('masuk', '/masuk', { method: 'POST', body: new URLSearchParams({ _token: this.csrf, username: 'beban' + this.i, password: 'beban12345' }) });
    await this.req('beranda siswa', '/siswa');
    await this.req('halaman ujian', `/siswa/ujian/${exam}`);
  }
  async start() {
    const { res } = await this.req('mulai ujian', `/siswa/ujian/${exam}/mulai`, { method: 'POST', body: new URLSearchParams({ _token: this.csrf, agree: '1' }) });
    const { text } = await this.req('lembar ujian', res?.headers.get('location') || '/');
    const data = text.match(/id="exam-data">(.*?)<\/script>/s); if (!data) throw new Error('lembar ujian tidak termuat');
    this.cfg = JSON.parse(data[1]); this.rev = {};
  }
  answer() { // 1–3 jawaban per simpan
    return Array.from({ length: 1 + Math.floor(rand(3)) }, () => this.cfg.questions[Math.floor(rand(this.cfg.questions.length))])
      .filter((q, i, a) => a.indexOf(q) === i)
      .map((q) => ({ q: q.id, option: q.options.length ? q.options[Math.floor(rand(q.options.length))].id : null, text: q.options.length ? null : 'Jawaban esai '.repeat(20), rev: (this.rev[q.id] = (this.rev[q.id] || 0) + 1) }));
  }
  async work(until) {
    await sleep(rand(SAVE_EVERY));
    while (performance.now() < until) { const t = performance.now(); await this.req('simpan jawaban', this.cfg.saveUrl, { method: 'POST', json: { answers: this.answer(), dropped: 0 } }); await sleep(Math.max(0, SAVE_EVERY - (performance.now() - t))); }
  }
  async submit() { await sleep(rand(SUBMIT_WINDOW)); const { res } = await this.req('kirim ujian', this.cfg.submitUrl, { method: 'POST', json: { answers: this.answer() } }); return res?.status === 200; }
}

const errors = [], all = Array.from({ length: N }, (_, i) => new Student(i + 1));
console.log(`${N} siswa masuk bertahap selama ${Math.round(LOGIN_RAMP / 1000)} detik…`);
await Promise.all(all.map(async (s) => { await sleep(rand(LOGIN_RAMP)); await s.login(); }));
console.log('Semua mulai ujian dalam 10 detik…');
const started = await Promise.allSettled(all.map(async (s) => { await sleep(rand(START_WINDOW)); await s.start(); }));
const ready = all.filter((_, i) => started[i].status === 'fulfilled');
console.log(`${ready.length} siswa mengerjakan selama ${WORK / 1000} detik, simpan tiap 10 detik…`);
const until = performance.now() + WORK;
await Promise.all(ready.map((s) => s.work(until)));
console.log('Semua mengirim dalam 10 detik…');
const sent = (await Promise.all(ready.map((s) => s.submit()))).filter(Boolean).length;

const pct = (a, p) => a.toSorted((x, y) => x - y)[Math.min(a.length - 1, Math.floor(a.length * p))];
console.table(Object.fromEntries(Object.entries(stats).map(([k, s]) => [k, { permintaan: s.t.length, gagal: s.fail, 'p50 (ms)': Math.round(pct(s.t, .5)), 'p95 (ms)': Math.round(pct(s.t, .95)), 'maks (ms)': Math.round(Math.max(...s.t)) }])));
console.log(`Terkirim: ${sent} dari ${N}`);
if (errors.length) console.log('Contoh galat:', [...new Set(errors)].slice(0, 5));
