// Kode Apps Script untuk mengirim sesi dari aplikasi ke sheet "Log Sesi" (dipakai halaman Data usaha)
window.GGSheetsCode = function (url, anon, key, sheetId) {
  sheetId = sheetId || '';
  return `// =====================================================================
// GOLDEN GROVE — sesi dari aplikasi front desk → sheet "Log Sesi" (CMS)
// Proyek Apps Script TERSENDIRI (script.google.com → New project), tidak
// menyentuh kode Apps Script yang sudah ada di CMS.
//
// Dua jalur, saling melengkapi:
// 1) Langsung: Supabase memanggil Web App ini beberapa detik setelah ada
//    booking / perubahan sesi / pembayaran.
// 2) Cadangan: jadwal tiap 5 menit, bila panggilan langsung terlewat.
//
// Yang dikirim: hanya sesi yang diinput lewat aplikasi (data lama di Log Sesi
// dan rumusnya tidak disentuh). Baris dari aplikasi berisi NILAI JADI dari
// database, bukan rumus: Hari, Durasi, Biaya Court, Court Net, Diskon, Grand
// Total, Komisi Coach, Label Mingguan, dst. Jadi angka di Log Sesi selalu sama
// dengan aplikasi, dan tab lain yang membaca Log Sesi tetap menghitung benar.
// Aplikasi adalah sumber utama: perubahan manual pada baris dari aplikasi akan
// ditimpa sinkron berikutnya. Koreksi dilakukan di aplikasi.
// Sesi yang DIHAPUS di aplikasi: isian barisnya dikosongkan (rumus tetap), dan
// baris kosong itu dipakai lebih dulu oleh sesi baru berikutnya.
// Penanda sesi disimpan sebagai catatan (note) di sel Kode Booking: jangan dihapus.
// =====================================================================
const GGAPP = {
  URL: '${url}',
  ANON: '${anon}',
  KEY: '${key}',            // kunci ekspor (bukan kode staf)
  SHEET_ID: '${sheetId}',   // ID spreadsheet CMS (bagian URL di antara /d/ dan /edit)
  SHEET: 'Log Sesi',
  DAYS_BACK: 45,            // sesi sampai 45 hari ke belakang ikut diperbarui
  DAYS_AHEAD: 120
};
// nama court di aplikasi → nama di Log Sesi
const GGAPP_COURT = { 'Green 1': 'Court 1', 'Green 2': 'Court 2', 'Terra 1': 'Court 3', 'Terra 2': 'Court 4' };
// pilihan teks; yang dipakai adalah yang cocok dengan daftar dropdown di sheet
const GGAPP_PILIH = {
  status: { scheduled: ['Terjadwal', 'Scheduled', 'Booking'], done: ['Selesai', 'Done'], cancelled: ['Batal', 'Cancel'],
            no_show: ['Tidak Hadir', 'No Show'], rescheduled: ['Reschedule', 'Dijadwal Ulang'] },
  bayar: { lunas: ['Lunas'], dp: ['DP', 'Sebagian'], belum_bayar: ['Belum Bayar', 'Belum Lunas', 'Belum'], batal: ['Batal'] },
  metode: { ayo: ['AYO'], transfer: ['Transfer', 'TF', 'Transfer Bank'], qris: ['QRIS'], cash: ['Cash', 'Tunai'] },
  ya: ['Ya', 'Pakai'], tidak: ['Tidak'], tanpaPaket: ['Tanpa Paket']
};
const GGAPP_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const GGAPP_MAKS_BARU = 300;      // baris baru per putaran
const GGAPP_BATAS_MS = 240000;    // berhenti sebelum batas 6 menit Apps Script

function ggAppSync() {
  const lock = LockService.getScriptLock(); if (!lock.tryLock(28000)) return;
  try { ggAppJalan_(); } finally { lock.releaseLock(); }
}

function ggAppJalan_() {
  const t0 = Date.now();
  const fmt = d => Utilities.formatDate(d, 'Asia/Jakarta', 'yyyy-MM-dd');
  const res = UrlFetchApp.fetch(GGAPP.URL + '/rest/v1/rpc/fn_export_sessions', {
    method: 'post', contentType: 'application/json', headers: { apikey: GGAPP.ANON }, muteHttpExceptions: true,
    payload: JSON.stringify({ p_key: GGAPP.KEY, p_from: fmt(new Date(Date.now() - GGAPP.DAYS_BACK * 864e5)),
                              p_to: fmt(new Date(Date.now() + GGAPP.DAYS_AHEAD * 864e5)), p_app_only: true })
  });
  if (res.getResponseCode() >= 300) throw new Error('Supabase: ' + res.getContentText());
  const rows = JSON.parse(res.getContentText());

  const sh = SpreadsheetApp.openById(GGAPP.SHEET_ID).getSheetByName(GGAPP.SHEET);
  if (!sh) throw new Error('Sheet "' + GGAPP.SHEET + '" tidak ditemukan');
  const lastCol = sh.getLastColumn();
  // baris judul: yang memuat "Tanggal" dan "Jenis Kelas"
  const top = sh.getRange(1, 1, 10, lastCol).getDisplayValues();
  const hr = top.findIndex(r => r.some(v => ggAppNorm_(v) === 'tanggal') && r.some(v => ggAppNorm_(v) === 'jeniskelas'));
  if (hr < 0) throw new Error('Baris judul Log Sesi tidak ditemukan');
  const H = top[hr].map(ggAppNorm_), headRow = hr + 1;
  const col = (test) => { const i = H.findIndex(test); return i < 0 ? 0 : i + 1; };
  const C = {
    no: col(h => h === 'no'), tanggal: col(h => h === 'tanggal'), hari: col(h => h === 'hari'),
    mulai: col(h => h.startsWith('jammul')), selesai: col(h => h.startsWith('jamsel')),
    kelas: col(h => h === 'jeniskelas'), metode: col(h => h.startsWith('paymentmethod') || h.startsWith('metode')),
    coach: col(h => h === 'coach'), court: col(h => h.startsWith('lapangan') || h === 'court'),
    p1: col(h => h === 'peserta1'), p2: col(h => h === 'peserta2'), p3: col(h => h === 'peserta3'), p4: col(h => h === 'peserta4'),
    jml: col(h => h.startsWith('jmlpeserta')), status: col(h => h === 'statussesi'), bayar: col(h => h === 'statusbayar'),
    catatan: col(h => h === 'catatan'), ballboy: col(h => h === 'ballboy'), dcourt: col(h => h === 'diskoncourt'),
    paket: col(h => h === 'paketcoaching'), dcoach: col(h => h.startsWith('diskoncoaching') && h.includes('%')),
    pakaibb: col(h => h === 'pakaiballboy'), kode: col(h => h === 'kodebooking'),
    // kolom hitungan: diisi nilai jadi dari aplikasi
    durasi: col(h => h.startsWith('durasi')), kap: col(h => h === 'kap' || h === 'kapasitas'), cekkap: col(h => h === 'cekkapasitas'),
    biayapp: col(h => h === 'biayapeserta' || h === 'biayapesertarp'), totalc: col(h => h === 'totalrp' || h === 'total'),
    cekcourt: col(h => h === 'cekcourt'), cekcoach: col(h => h === 'cekcoach'),
    biayacourt: col(h => h.startsWith('biayacourt')), addon: col(h => h.startsWith('addonballboy') || h.startsWith('addon')),
    courtnet: col(h => h.startsWith('courtnet')), dcoachrp: col(h => h.startsWith('diskoncoaching') && !h.includes('%')),
    grand: col(h => h.startsWith('grandtotal')), komisi: col(h => h.startsWith('komisicoach')), komisibb: col(h => h.startsWith('komisiballboy')),
    label: col(h => h.startsWith('labelmingguan'))
  };
  // kolom yang diisi ARRAYFORMULA dari baris judul / baris pertama tidak boleh ditimpa
  const fHead = sh.getRange(headRow, 1, 2, lastCol).getFormulas();
  const spill = c => /ARRAYFORMULA|BYROW|MAP\\(/i.test(fHead[0][c - 1] + ' ' + fHead[1][c - 1]);
  if (!C.tanggal || !C.kode) throw new Error('Kolom Tanggal / Kode Booking tidak ditemukan');

  // 0) sesi yang dihapus di aplikasi → isian barisnya dikosongkan (rumus tetap); baris kosong dipakai lagi untuk sesi baru
  let hapus = 0;
  const delRes = UrlFetchApp.fetch(GGAPP.URL + '/rest/v1/rpc/fn_export_deleted', {
    method: 'post', contentType: 'application/json', headers: { apikey: GGAPP.ANON }, muteHttpExceptions: true, payload: JSON.stringify({ p_key: GGAPP.KEY }) });
  const gone = delRes.getResponseCode() < 300 ? new Set(JSON.parse(delRes.getContentText())) : new Set();
  if (gone.size) {
    const n0 = Math.max(0, sh.getLastRow() - headRow);
    const nt = n0 ? sh.getRange(headRow + 1, C.kode, n0, 1).getNotes() : [];
    const del = [];
    nt.forEach((r, i) => { const m = String(r[0]).match(/gg:([0-9a-f-]{36})/); if (m && gone.has(m[1])) del.push(headRow + 1 + i); });
    const isian = Object.keys(C).filter(k => k !== 'no' && C[k] && !spill(C[k])).map(k => C[k]);
    del.forEach(r => {
      const a1 = isian.map(c => sh.getRange(r, c).getA1Notation());
      if (a1.length) sh.getRangeList(a1).clearContent();
      sh.getRange(r, C.kode).clearNote();
    });
    hapus = del.length;
    if (hapus) console.log('Dikosongkan di Log Sesi: ' + hapus + ' baris');
  }
  if (!rows.length) return;

  // baris data terakhir (kolom Tanggal terisi) dan penanda sesi di catatan Kode Booking
  const nData = Math.max(0, sh.getLastRow() - headRow);
  const tgl = nData ? sh.getRange(headRow + 1, C.tanggal, nData, 1).getValues() : [];
  let last = headRow; tgl.forEach((r, i) => { if (r[0] !== '' && r[0] !== null) last = headRow + 1 + i; });
  const notes = nData ? sh.getRange(headRow + 1, C.kode, nData, 1).getNotes() : [];
  const at = {}; notes.forEach((r, i) => { const m = String(r[0]).match(/gg:([0-9a-f-]{36})/); if (m) at[m[1]] = headRow + 1 + i; });
  // baris kosong di tengah (Tanggal & Kode Booking kosong, tanpa penanda) → diisi lebih dulu oleh sesi baru
  const kodeV = nData ? sh.getRange(headRow + 1, C.kode, nData, 1).getValues() : [];
  const gaps = [];
  for (let i = 0; i < nData && headRow + 1 + i < last; i++) {
    if ((tgl[i][0] === '' || tgl[i][0] === null) && String(kodeV[i][0]) === '' && !notes[i][0]) gaps.push(headRow + 1 + i);
  }
  // daftar dropdown per kolom, diambil dari baris data terakhir
  const ref = last > headRow ? last : headRow + 1;
  const dv = sh.getRange(ref, 1, 1, lastCol).getDataValidations()[0];
  const opsi = c => { const v = c && dv[c - 1]; if (!v || v.getCriteriaType() !== SpreadsheetApp.DataValidationCriteria.VALUE_IN_LIST) return null; return v.getCriteriaValues()[0].map(String); };
  const pick = (c, cands) => {
    cands = [].concat(cands).filter(x => x !== null && x !== undefined && x !== '');
    if (!cands.length) return '';
    const list = opsi(c); if (!list) return cands[0];
    for (const x of cands) { const hit = list.find(o => ggAppNorm_(o) === ggAppNorm_(x)); if (hit) return hit; }
    for (const x of cands) { const hit = list.find(o => ggAppNorm_(o).includes(ggAppNorm_(x)) || ggAppNorm_(x).includes(ggAppNorm_(o))); if (hit) return hit; }
    return cands[0];
  };

  // 1) susun isian tiap sesi, pisahkan: baru vs sudah ada
  const adds = [], updates = [];
  rows.filter(r => !gone.has(r.session_id)).forEach(r => {
    const [y, m, d] = r.tanggal.split('-').map(Number), tanggal = new Date(y, m - 1, d);
    const ppl = (r.peserta && r.peserta.length ? r.peserta : [r.customer]).slice(0, 4);
    const val = {};
    val[C.tanggal] = tanggal;
    if (C.mulai) val[C.mulai] = pick(C.mulai, r.mulai);
    if (C.selesai) val[C.selesai] = pick(C.selesai, r.selesai);
    if (C.kelas) val[C.kelas] = pick(C.kelas, r.kelas);
    if (C.metode) val[C.metode] = r.metode && GGAPP_PILIH.metode[r.metode] ? pick(C.metode, GGAPP_PILIH.metode[r.metode]) : '';
    if (C.coach) val[C.coach] = r.coach ? pick(C.coach, [r.coach, r.coach.replace(/^Coach\\s+/i, '')]) : '';
    if (C.court) val[C.court] = r.court ? pick(C.court, [GGAPP_COURT[r.court] || r.court, r.court]) : pick(C.court, ['Off-Court', 'Off Court']);
    [C.p1, C.p2, C.p3, C.p4].forEach((c, i) => { if (c) val[c] = ppl[i] || ''; });
    if (C.status) val[C.status] = pick(C.status, GGAPP_PILIH.status[r.status] || [r.status]);
    if (C.bayar) val[C.bayar] = r.total > 0 || r.status_bayar === 'lunas' ? pick(C.bayar, GGAPP_PILIH.bayar[r.status_bayar] || [r.status_bayar]) : pick(C.bayar, GGAPP_PILIH.bayar.lunas);
    if (C.catatan && r.catatan) val[C.catatan] = r.catatan;
    if (C.ballboy && r.ball_boy) val[C.ballboy] = pick(C.ballboy, r.ball_boy);
    if (C.paket) val[C.paket] = r.paket ? pick(C.paket, r.paket) : (r.kategori === 'coaching' ? pick(C.paket, GGAPP_PILIH.tanpaPaket) : '');
    if (C.dcoach && Number(r.diskon_coaching_pct) > 0) val[C.dcoach] = opsi(C.dcoach) ? pick(C.dcoach, Math.round(r.diskon_coaching_pct) + '%') : Number(r.diskon_coaching_pct) / 100;
    if (C.pakaibb) val[C.pakaibb] = pick(C.pakaibb, r.pakai_ball_boy ? GGAPP_PILIH.ya : GGAPP_PILIH.tidak);
    val[C.kode] = r.kode_booking || '';
    // nilai jadi (bukan rumus)
    const jml = Number(r.jumlah_peserta) || ppl.length, mnt = Number(r.durasi_min) || 0;
    if (C.hari) val[C.hari] = GGAPP_HARI[tanggal.getDay()];
    if (C.durasi) val[C.durasi] = ('0' + Math.floor(mnt / 60)).slice(-2) + ':' + ('0' + (mnt % 60)).slice(-2);
    if (C.kap) val[C.kap] = Number(r.kapasitas) || '';
    if (C.jml) val[C.jml] = jml;
    if (C.cekkap) val[C.cekkap] = !r.kapasitas || jml <= r.kapasitas ? 'OK' : 'LEBIH';
    if (C.biayapp) val[C.biayapp] = jml ? Math.round(Number(r.coaching_list) / jml) : 0;
    if (C.totalc) val[C.totalc] = Number(r.coaching_list) || 0;
    if (C.cekcourt) val[C.cekcourt] = 'OK';
    if (C.cekcoach) val[C.cekcoach] = r.coach ? 'OK' : '';
    if (C.biayacourt) val[C.biayacourt] = Number(r.biaya_court) || 0;
    if (C.addon) val[C.addon] = Number(r.add_on) || 0;
    if (C.dcourt) val[C.dcourt] = Number(r.diskon_court_pct) > 0 ? (opsi(C.dcourt) ? pick(C.dcourt, Math.round(r.diskon_court_pct) + '%') : Number(r.diskon_court_pct) / 100) : '';
    if (C.courtnet) val[C.courtnet] = Number(r.court_net) || 0;
    if (C.dcoachrp) val[C.dcoachrp] = (Number(r.coaching_list) || 0) - (Number(r.coaching_net) || 0);
    if (C.grand) val[C.grand] = Number(r.grand_total) || 0;
    if (C.komisi) val[C.komisi] = Number(r.komisi_coach) || 0;
    if (C.komisibb) val[C.komisibb] = Number(r.komisi_ballboy) || 0;
    if (C.label) val[C.label] = r.customer + (jml > 1 ? ' +' + (jml - 1) : '') + '\\n' + r.kelas;
    Object.keys(val).forEach(k => { if (spill(Number(k))) delete val[k]; });

    if (at[r.session_id]) updates.push({ row: at[r.session_id], val }); else adds.push({ r, val, tanggal, ppl });
  });
  console.log('Data dari aplikasi: ' + rows.length + ' sesi (' + adds.length + ' baru, ' + updates.length + ' sudah ada) · ' + (Date.now() - t0) + ' ms');

  // 2) perbarui baris dari aplikasi: sel yang berbeda (atau masih berisi rumus) diganti nilai dari aplikasi
  let ubah = 0;
  if (updates.length) {
    const first = Math.min(...updates.map(u => u.row)), lastU = Math.max(...updates.map(u => u.row));
    const blk = sh.getRange(first, 1, lastU - first + 1, lastCol), cur = blk.getValues(), curD = blk.getDisplayValues(), curF = blk.getFormulas();
    updates.forEach(u => {
      if (Date.now() - t0 > GGAPP_BATAS_MS) return;
      const i = u.row - first; let changed = false;
      Object.keys(u.val).forEach(k => {
        const c = Number(k), v = u.val[k];
        if (v === '' && ![C.status, C.bayar, C.metode].includes(c)) return;
        const a = cur[i][c - 1], same = !curF[i][c - 1] && (v instanceof Date ? (a instanceof Date && a.getTime() === v.getTime()) : (String(a) === String(v) || curD[i][c - 1] === String(v)));
        if (!same) { sh.getRange(u.row, c).setValue(v); changed = true; }
      });
      if (changed) ubah++;
    });
  }

  // susun satu baris: kolom yang dikenal diisi nilai jadi; kolom lain (tak dikenal) memakai rumus baris di atasnya; No tetap
  const susun = (a, f, no) => {
    const o = f.map(x => x || '');
    Object.keys(a.val).forEach(k => { o[Number(k) - 1] = a.val[k]; });
    if (C.no && !f[C.no - 1]) o[C.no - 1] = no;
    return o;
  };
  const todo = adds.slice(0, GGAPP_MAKS_BARU);
  const baru = todo.length;
  let isiKosong = 0;

  // 3a) isi baris kosong di tengah lebih dulu
  while (todo.length && gaps.length) {
    if (Date.now() - t0 > GGAPP_BATAS_MS) break;
    const a = todo.shift(), row = gaps.shift(), rg = sh.getRange(row, 1, 1, lastCol);
    const oldNo = C.no ? sh.getRange(row, C.no).getValue() : '';
    if (last > headRow) sh.getRange(last, 1, 1, lastCol).copyTo(rg);
    rg.setValues([susun(a, rg.getFormulas()[0], oldNo)]);
    sh.getRange(row, C.kode).setNote('gg:' + a.r.session_id);
    isiKosong++;
  }

  // 3b) sisanya di bawah baris terakhir, sekaligus dalam satu blok
  if (todo.length) {
    const n = todo.length, row0 = last + 1, blk = sh.getRange(row0, 1, n, lastCol);
    let f = Array.from({ length: n }, () => Array(lastCol).fill('')), prevNo = 0;
    if (last > headRow) {
      sh.getRange(last, 1, 1, lastCol).copyTo(blk);
      f = blk.getFormulas();
      if (C.no) prevNo = Number(sh.getRange(last, C.no).getValue()) || 0;
    }
    blk.setValues(todo.map((a, i) => susun(a, f[i], prevNo + i + 1)));
    sh.getRange(row0, C.kode, n, 1).setNotes(todo.map(a => ['gg:' + a.r.session_id]));
  }
  if (isiKosong) console.log('Mengisi ' + isiKosong + ' baris kosong di tengah');
  if (adds.length > baru) console.log('Sisa ' + (adds.length - baru) + ' sesi baru dikirim pada putaran berikutnya');
  console.log('Log Sesi: ' + baru + ' baris baru, ' + ubah + ' diperbarui, ' + hapus + ' dihapus · ' + (Date.now() - t0) + ' ms');
}

function ggAppNorm_(s) { return String(s).toLowerCase().replace(/[^a-z0-9%]/g, ''); }

// dipanggil Supabase (jalur langsung)
function doPost(e) {
  let body = {}; try { body = JSON.parse(e.postData.contents || '{}'); } catch (err) { }
  if (body.key !== GGAPP.KEY) return ContentService.createTextOutput('kunci salah');
  ggAppSync();
  return ContentService.createTextOutput('ok');
}
function doGet() { return ContentService.createTextOutput('Golden Grove → Log Sesi aktif'); }

// cek tanpa menulis apa pun: koneksi, jumlah sesi, kolom yang dikenali (lihat Execution log)
function ggAppCek() {
  const t0 = Date.now(), fmt = d => Utilities.formatDate(d, 'Asia/Jakarta', 'yyyy-MM-dd');
  const res = UrlFetchApp.fetch(GGAPP.URL + '/rest/v1/rpc/fn_export_sessions', {
    method: 'post', contentType: 'application/json', headers: { apikey: GGAPP.ANON }, muteHttpExceptions: true,
    payload: JSON.stringify({ p_key: GGAPP.KEY, p_from: fmt(new Date(Date.now() - GGAPP.DAYS_BACK * 864e5)), p_to: fmt(new Date(Date.now() + GGAPP.DAYS_AHEAD * 864e5)), p_app_only: true }) });
  console.log('Supabase: HTTP ' + res.getResponseCode() + ' · ' + (res.getResponseCode() < 300 ? JSON.parse(res.getContentText()).length + ' sesi dari aplikasi' : res.getContentText()) + ' · ' + (Date.now() - t0) + ' ms');
  const sh = SpreadsheetApp.openById(GGAPP.SHEET_ID).getSheetByName(GGAPP.SHEET);
  console.log('Sheet: ' + (sh ? sh.getName() + ' · baris terakhir ' + sh.getLastRow() + ' · kolom ' + sh.getLastColumn() : 'TIDAK DITEMUKAN') + ' · ' + (Date.now() - t0) + ' ms');
}

// jalankan SEKALI: pasang jadwal cadangan 5 menit + sinkron pertama
function ggAppPasangJadwal() {
  ScriptApp.getProjectTriggers().filter(t => t.getHandlerFunction() === 'ggAppSync').forEach(t => ScriptApp.deleteTrigger(t));
  ScriptApp.newTrigger('ggAppSync').timeBased().everyMinutes(5).create();
  ggAppSync();
}
`;
};
