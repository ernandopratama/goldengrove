// =====================================================================
// GOLDEN GROVE — baca bukti transfer otomatis (di HP, tanpa server)
// Mengenali nominal, tanggal, jam, dan nomor referensi dari tangkapan layar m-banking.
// Hasil selalu ditampilkan untuk dicek staf sebelum disimpan.
// =====================================================================
(function () {
  let workerP = null;
  function loadScript(src) {
    return new Promise((res, rej) => { if (window.Tesseract) return res(); const s = document.createElement('script'); s.src = src; s.onload = res; s.onerror = () => rej(new Error('Pembaca bukti gagal dimuat')); document.head.appendChild(s); });
  }
  async function worker() {
    if (!workerP) workerP = (async () => {
      await loadScript('vendor/ocr/tesseract.min.js');
      const base = new URL('vendor/ocr/', location.href).href;
      return window.Tesseract.createWorker('eng', 1, { workerPath: base + 'worker.min.js', corePath: base, langPath: base + 'lang', gzip: false });
    })();
    return workerP;
  }
  // perbesar & abu-abukan supaya teks kecil di layar HP lebih terbaca
  async function prep(file) {
    const bmp = await createImageBitmap(file);
    const s = Math.min(2, Math.max(1, 1400 / bmp.width));
    const c = document.createElement('canvas'); c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
    const x = c.getContext('2d'); x.filter = 'grayscale(1) contrast(1.25)'; x.drawImage(bmp, 0, 0, c.width, c.height);
    return c;
  }
  const BLN = { jan: 1, feb: 2, mar: 3, apr: 4, mei: 5, may: 5, jun: 6, jul: 7, agu: 8, ags: 8, aug: 8, sep: 9, okt: 10, oct: 10, nov: 11, des: 12, dec: 12 };
  const pad = n => String(n).padStart(2, '0');
  function toNumber(raw) {
    let t = raw.replace(/\s/g, '');
    t = t.replace(/[.,]\d{2}$/, m => (/[.,]/.test(t.slice(0, -3)) || t.length > 6 ? '' : m));   // buang ,00 / .00
    const n = Number(t.replace(/[^\d]/g, ''));
    return isFinite(n) ? n : 0;
  }
  function parse(text) {
    const T = text.replace(/[|]/g, ' ').replace(/\r/g, '');
    const out = { amount: null, date: null, time: null, reference: null, text: T };
    // nominal: angka setelah Rp / IDR / Nominal / Jumlah / Total; ambil yang terbesar
    const cands = [];
    const reRp = /(?:Rp\.?|IDR|Nominal|Jumlah|Total|Amount)\s*:?\s*(?:Rp\.?|IDR)?\s*([0-9][0-9., ]{2,})/gi;
    let m; while ((m = reRp.exec(T))) { const n = toNumber(m[1]); if (n >= 1000 && n < 1e10) cands.push(n); }
    if (cands.length) out.amount = Math.max(...cands);
    // tanggal
    let d = T.match(/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4}|\d{2})\b/);
    if (d && +d[2] >= 1 && +d[2] <= 12 && +d[1] >= 1 && +d[1] <= 31) {
      const y = d[3].length === 2 ? 2000 + +d[3] : +d[3]; out.date = `${y}-${pad(d[2])}-${pad(d[1])}`;
    } else if ((d = T.match(/\b(\d{1,2})\s+(jan|feb|mar|apr|mei|may|jun|jul|agu|ags|aug|sep|okt|oct|nov|des|dec)[a-z]*\.?\s+(\d{4})/i))) {
      out.date = `${d[3]}-${pad(BLN[d[2].toLowerCase()])}-${pad(d[1])}`;
    }
    // jam (hindari angka nominal: jam 0-23, menit 0-59, tidak diikuti 3 digit)
    const tm = T.match(/\b([01]?\d|2[0-3])[:.]([0-5]\d)(?:[:.]([0-5]\d))?(?!\d)(?:\s*(?:WIB|WITA|WIT))?/);
    if (tm) out.time = `${pad(tm[1])}:${tm[2]}`;
    // referensi
    const rf = T.match(/(?:No\.?\s*Ref(?:erensi)?|Reference(?:\s*No)?|Ref\.?\s*No|No\.?\s*Transaksi|ID\s*Transaksi)\s*[:.]?\s*([A-Z0-9][A-Z0-9\-]{5,})/i);
    if (rf) out.reference = rf[1];
    return out;
  }
  async function read(file) {
    const w = await worker();
    const c = await prep(file);
    const { data } = await w.recognize(c);
    return parse(data.text || '');
  }
  window.GGOcr = { read, parse };
})();
