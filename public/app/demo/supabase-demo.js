// =====================================================================
// GOLDEN GROVE — MODE CONTOH (pengganti vendor/supabase.js, tanpa jaringan)
//
// PERHATIAN: semua nama, nomor, harga, diskon, komisi, DP, saldo, dan alur di
// berkas ini adalah ANGKA/ATURAN CONTOH supaya layar bisa dicoba. Ini BUKAN
// aturan bisnis Golden Grove dan akan digantikan backend Laravel + MySQL.
// Data sepenuhnya fiktif.
//
// Menyediakan window.supabase.createClient() sebatas yang dipakai app.js:
// from(), rpc(), auth, storage. Daftar rpc di bagian 4 = rancangan kontrak API.
//
// Data disimpan di localStorage (kunci berawalan "gg_demo_") dan dibuat ulang
// bila sudah berumur lebih dari 7 hari. Reset manual: ketuk penanda "Mode
// contoh", buka alamat dengan ?reset-demo, atau jalankan GGDemo.reset().
// Login staf: 111111 = admin, 222222 = front office.
// =====================================================================
(function () {
  'use strict';

  // =================================================================== 0. UTIL
  const PREFIX = 'gg_demo_';
  const DB_KEY = PREFIX + 'db_v1', AUTH_KEY = PREFIX + 'auth', PROOF_KEY = PREFIX + 'proof:';
  const pad = n => String(n).padStart(2, '0');
  const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const today = () => ymd(new Date());
  const toDate = s => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); };
  const addDays = (s, n) => { const d = toDate(s); d.setDate(d.getDate() + n); return ymd(d); };
  const isoDow = s => (toDate(s).getDay() + 6) % 7 + 1;
  const toMin = t => { const [h, m] = String(t).split(':').map(Number); return h * 60 + (m || 0); };
  const toHM = m => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;
  const hm = t => String(t || '').slice(0, 5);
  const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const dShort = s => `${toDate(s).getDate()} ${BLN[toDate(s).getMonth()]}`;
  const clone = v => (v === undefined ? null : JSON.parse(JSON.stringify(v)));
  const sum = (a, f) => a.reduce((s, x) => s + Number(f(x) || 0), 0);
  const normPhone = p => { let d = String(p || '').replace(/\D/g, ''); if (d.startsWith('0')) d = '62' + d.slice(1); else if (d.startsWith('8')) d = '62' + d; return d || null; };
  const store = {
    get(k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* penuh / diblokir: tetap di memori */ } },
    del(k) { try { window.localStorage.removeItem(k); } catch (e) { } }
  };

  let db = null;
  const save = () => store.set(DB_KEY, JSON.stringify(db));
  const nid = p => `${p}-${++db.seq}`;
  const byId = (table, id) => db[table].find(r => r.id === id) || null;
  const nameOf = (table, id) => { const r = byId(table, id); return r ? (r.full_name || r.name) : null; };

  // =================================================================== 1. DATA AWAL
  const ACTIVE = ['scheduled', 'done'];

  function baseData() {
    const t = today(), past = addDays(t, -400);
    const cls = (id, name, category, max, dur, uses, basis, included, flat) => ({
      id, name, category, max_participants: max, default_duration_min: dur, uses_coach: uses,
      price_basis: basis, is_active: true, allow_coach_flat_price: !!flat, court_included: included
    });
    const staff = (id, name, role, n) => ({ id, name, role, is_active: true, flat_session_price: null, phone: `62800000001${pad(n)}` });
    const tpl = (key, description, sort_order, body) => ({ id: key, key, description, sort_order, body });
    const rate = (id, applies_to, day_type, start, end, price) => ({
      id, applies_to, day_type, band: 'flat', start_time: start, end_time: end, price_per_hour: price, valid_from: past, valid_to: null, note: 'Tarif contoh'
    });
    const price = (class_type_id, v) => ({ id: 'prc-' + class_type_id, class_type_id, coach_id: null, price_per_participant: v, valid_from: past, valid_to: null });
    const names = ['Alin Cemara', 'Bayu Melati', 'Citra Kenanga', 'Dimas Akasia', 'Elok Flamboyan', 'Fajar Bambu', 'Gita Anggrek', 'Hadi Beringin',
      'Intan Teratai', 'Jodi Mahoni', 'Kirana Dahlia', 'Lutfi Pinus', 'Mira Seroja', 'Nando Trembesi', 'Oki Lavender', 'Puspa Wijaya Kusuma',
      'Qori Cendana', 'Rama Palem', 'Sinta Kamboja', 'Tegar Jati', 'Umi Sakura', 'Vino Rasamala', 'Wulan Tulip', 'Yoga Damar'];
    return {
      seq: 1000, seeded_on: t, invoice_no: 0,
      courts: [
        { id: 'court-g1', name: 'Green 1', color: '#2f6b4f', sort_order: 1, is_active: true },
        { id: 'court-g2', name: 'Green 2', color: '#4f8a63', sort_order: 2, is_active: true },
        { id: 'court-t1', name: 'Terra 1', color: '#b66d50', sort_order: 3, is_active: true },
        { id: 'court-t2', name: 'Terra 2', color: '#9a5840', sort_order: 4, is_active: true }
      ],
      class_types: [
        cls('cls-private', 'Private (1-on-1)', 'coaching', 1, 60, true, 'per_person_hour', false, true),
        cls('cls-duo', 'Semi-Private (Duo)', 'coaching', 2, 60, true, 'per_person_hour', false),
        cls('cls-trio', 'Trio', 'coaching', 3, 60, true, 'per_person_hour', false),
        cls('cls-group', 'Group / Clinic (1:4)', 'coaching', 4, 90, true, 'per_person_hour', false),
        cls('cls-kids', 'Kids Clinic', 'coaching', 6, 60, true, 'per_person_session', true),
        cls('cls-academy', 'Academy Reguler', 'academy', 8, 120, true, 'package', true),
        cls('cls-rental', 'Sewa Court (Tanpa Coaching)', 'rental', 4, 60, false, 'flat_hour', true)
      ],
      class_prices: [price('cls-private', 300000), price('cls-duo', 175000), price('cls-trio', 140000), price('cls-group', 120000), price('cls-kids', 100000)],
      court_rates: [
        rate('rate-1', 'rental', 'weekday', '07:00:00', '15:00:00', 150000),
        rate('rate-2', 'rental', 'weekday', '15:00:00', '22:00:00', 250000),
        rate('rate-3', 'rental', 'weekend', '07:00:00', '22:00:00', 275000),
        rate('rate-4', 'coaching', 'any', null, null, 100000)
      ],
      staff: [
        staff('stf-arka', 'Coach Arka', 'head_coach', 1), staff('stf-nara', 'Coach Nara', 'coach', 2),
        staff('stf-sena', 'Coach Sena', 'coach', 3), staff('stf-tirta', 'Coach Tirta', 'gym_coach', 4),
        staff('stf-dodo', 'Dodo', 'ballboy', 5), staff('stf-jaka', 'Jaka', 'ballboy', 6), staff('stf-wira', 'Wira', 'ballboy', 7)
      ],
      discount_reasons: [{ id: 'rsn-1', name: 'Promo contoh' }, { id: 'rsn-2', name: 'Member lama (contoh)' }, { id: 'rsn-3', name: 'Kompensasi jadwal' }],
      business_settings: Object.entries({
        brand_name: 'Golden Grove', brand_tagline: 'Padel (mode contoh)', company_name: 'Golden Grove — Data Contoh',
        bank_name: 'BANK CONTOH', bank_account: '000-000-0000', bank_holder: 'Rekening Fiktif', whatsapp_confirm: '0800-0000-0000',
        address: 'Alamat contoh, Malang', instagram: '@contoh', ticket_note: 'Tiket contoh. Datang 10 menit sebelum jadwal.',
        invoice_terms: 'Invoice contoh, bukan tagihan sungguhan.'
      }).map(([key, value]) => ({ id: key, key, value })),
      academy_plans: [
        { id: 'plan-4', name: 'Academy 4x / bulan', sessions_per_month: 4, standard_price: 600000, duration_months: 1, is_active: true },
        { id: 'plan-8', name: 'Academy 8x / bulan', sessions_per_month: 8, standard_price: 1100000, duration_months: 1, is_active: true }
      ],
      message_templates: [
        tpl('ticket', 'Tiket booking', 1, 'Halo {{nama}}, booking kamu di Golden Grove sudah tercatat.\n\n*{{kelas}}*\n{{jadwal}}\nKode booking: {{kode}}\n\n{{pembayaran}}\n\nMohon datang 10 menit sebelum jadwal. Tiket terlampir.'),
        tpl('invoice', 'Invoice', 2, 'Halo {{nama}}, berikut invoice {{nomor}} dari Golden Grove.\n\n{{rincian}}\n\n{{pembayaran}}\n\nPDF invoice terlampir.'),
        tpl('paid_receipt', 'Konfirmasi pembayaran', 3, 'Halo {{nama}}, pembayaran *{{jumlah}}* sudah kami terima pada {{tanggal_bayar}}.\n\nInvoice {{nomor}}: {{status}}.\n{{sisa_kalimat}}\n\nTerima kasih.'),
        tpl('reminder_h1', 'Reminder H-1', 4, 'Halo {{nama}}, pengingat jadwal kamu besok.\n\n*{{kelas}}*\n{{tanggal}} · {{jam}}\n{{court}}{{coach}}\n\n{{pembayaran}}'),
        tpl('overdue', 'Pengingat tagihan', 5, 'Halo {{nama}}, invoice {{nomor}} masih menunggu pembayaran *{{sisa}}*.\n\n{{rekening}}\n\nTerima kasih.'),
        tpl('coach_h1', 'Jadwal coach (grup atau per coach)', 6, '{{sapaan}}\nJadwal coaching *{{tanggal}}*\n\n{{jadwal}}\n\nMohon hadir 15 menit sebelum sesi pertama.'),
        tpl('ballboy_h1', 'Jadwal ball boy (grup atau per orang)', 7, '{{sapaan}}\nJadwal ball boy *{{tanggal}}*\n\n{{jadwal}}\n\nMohon siap di court 10 menit sebelum sesi.'),
        tpl('pay_due', 'Bagian pembayaran (belum lunas)', 8, 'Total: *{{total}}*\nSudah dibayar: {{dibayar}}\nSisa: *{{sisa}}*\nJatuh tempo: {{jatuh_tempo}}\n\n{{rekening}}'),
        tpl('pay_paid', 'Bagian pembayaran (lunas)', 9, 'Total: *{{total}}*\nStatus: *Lunas*. Terima kasih.'),
        tpl('bank_info', 'Info rekening transfer', 10, 'Transfer ke {{bank}} {{no_rekening}}\na.n. {{atas_nama}}\nBukti transfer kirim ke WA {{wa}}.')
      ],
      customers: names.map((full_name, i) => ({
        id: 'cus-' + (i + 1), full_name, phone: i % 7 === 6 ? null : `628000000${String(i + 1).padStart(4, '0')}`,
        code: 'C' + String(i + 1).padStart(4, '0'), pricing_scheme: 'standard', is_active: true, created_at: addDays(t, -90) + 'T09:00:00'
      })),
      bookings: [], sessions: [], invoices: [], invoice_items: [], payments: [], payment_allocations: [], customer_credits: [],
      packages: [], ballboy_shifts: [], reminder_log: [], recurring_rules: [], academy_enrollments: [], proof_inbox: [],
      secrets: { inbox_key: 'kunci-contoh', export_key: 'ekspor-contoh', sheets_webhook: '' }
    };
  }

  function seed() {
    db = baseData();
    const t = today(), now = new Date(), nowMin = now.getHours() * 60 + now.getMinutes();
    let r = 20260101;
    const rnd = () => { r = (r * 16807) % 2147483647; return r / 2147483647; };
    const pick = a => a[Math.floor(rnd() * a.length)];
    const courts = db.courts.map(c => c.id), coaches = ['stf-arka', 'stf-nara', 'stf-sena'];
    const statusFor = (date, end) => {
      if (date > t) return 'scheduled';
      if (date === t) return toMin(end) <= nowMin ? 'done' : 'scheduled';
      const x = rnd(); return x < 0.05 ? 'cancelled' : x < 0.08 ? 'no_show' : 'done';
    };
    const add = o => {
      if (conflict(o.date, o.start, o.end, o.court, o.coach)) return null;
      const b = newBooking({ customer_id: o.customer, class_type_id: o.cls, channel: o.channel || 'direct', rule_id: o.rule || null, notes: o.notes || null });
      const s = newSession(b, {
        date: o.date, start: o.start, end: o.end, court: o.court, coach: o.coach, count: o.count || 1,
        participants: o.participants || [o.customer], bb: o.bb, status: o.status || statusFor(o.date, o.end)
      });
      if (o.ballboy && o.bb) { s.ballboy_id = o.ballboy; s.ballboy_commission = ballboyFee(o.start, o.end); }
      return s;
    };

    // booking berulang (termasuk satu batch Academy)
    const nextDow = (from, dow) => addDays(from, (dow - isoDow(from) + 7) % 7);
    const rule = o => {
      const rl = Object.assign({ id: nid('rule'), active: true, valid_from: nextDow(addDays(t, -14), o.weekday), valid_to: null, use_ballboy: false, conflicts: 0 }, o);
      db.recurring_rules.push(rl);
      generateRule(rl, rl.valid_from, addDays(t, 28));
      return rl;
    };
    const dow = isoDow(t), later = n => (dow - 1 + n) % 7 + 1;
    const academy = rule({ weekday: dow, start: '15:00', end: '17:00', class_type_id: 'cls-academy', coach_id: 'stf-arka', court_id: 'court-g2', customer_id: 'cus-3', participants: ['cus-3', 'cus-5', 'cus-9', 'cus-13'], participant_count: 4, notes: 'Reguler A' });
    rule({ weekday: later(1), start: '19:00', end: '21:00', class_type_id: 'cls-group', coach_id: 'stf-nara', court_id: 'court-t1', customer_id: 'cus-8', participants: ['cus-8', 'cus-12', 'cus-18'], participant_count: 4, use_ballboy: true, notes: 'Clinic Malam' });
    rule({ weekday: later(3), start: '07:00', end: '09:00', class_type_id: 'cls-rental', coach_id: null, court_id: 'court-g1', customer_id: 'cus-10', participants: [], participant_count: 1, notes: 'Komunitas Pagi' });

    // hari ini selalu terisi dari pagi sampai malam
    add({ date: t, start: '08:00', end: '09:00', court: 'court-g1', coach: 'stf-nara', cls: 'cls-private', customer: 'cus-1' });
    add({ date: t, start: '10:00', end: '11:00', court: 'court-t1', coach: null, cls: 'cls-rental', customer: 'cus-2', channel: 'ayo' });
    add({ date: t, start: '13:00', end: '14:00', court: 'court-g2', coach: 'stf-sena', cls: 'cls-duo', customer: 'cus-4', count: 2, participants: ['cus-4', 'cus-6'] });
    add({ date: t, start: '16:00', end: '17:30', court: 'court-t2', coach: 'stf-sena', cls: 'cls-group', customer: 'cus-7', count: 4, participants: ['cus-7', 'cus-11', 'cus-14', 'cus-16'], bb: true, ballboy: 'stf-dodo' });
    add({ date: t, start: '18:00', end: '19:00', court: 'court-g1', coach: null, cls: 'cls-rental', customer: 'cus-15', bb: true });
    add({ date: t, start: '20:00', end: '21:00', court: 'court-g2', coach: 'stf-nara', cls: 'cls-private', customer: 'cus-17' });

    // sesi acak 35 hari ke belakang sampai 28 hari ke depan
    for (let n = -35; n <= 28; n++) {
      const date = addDays(t, n), target = n === 0 ? 2 : n > 7 ? 3 + Math.floor(rnd() * 3) : 5 + Math.floor(rnd() * 4);
      let made = 0;
      for (let tries = 0; tries < 40 && made < target; tries++) {
        const cid = pick(['cls-private', 'cls-private', 'cls-duo', 'cls-trio', 'cls-group', 'cls-kids', 'cls-rental', 'cls-rental', 'cls-rental']);
        const c = byId('class_types', cid), start = 7 * 60 + Math.floor(rnd() * 27) * 30, end = start + c.default_duration_min;
        if (end > 22 * 60) continue;
        const count = c.category === 'rental' ? 1 : cid === 'cls-kids' ? 3 + Math.floor(rnd() * 4) : c.max_participants;
        const customer = 'cus-' + (1 + Math.floor(rnd() * 24));
        const others = [customer]; while (others.length < Math.min(count, 3)) { const p = 'cus-' + (1 + Math.floor(rnd() * 24)); if (!others.includes(p)) others.push(p); }
        const bb = rnd() < 0.25;
        if (add({
          date, start: toHM(start), end: toHM(end), court: pick(courts), coach: c.uses_coach ? pick(coaches) : null, cls: cid, customer, count,
          participants: c.category === 'rental' ? [] : others, bb, ballboy: rnd() < 0.7 ? pick(['stf-dodo', 'stf-jaka', 'stf-wira']) : null,
          channel: cid === 'cls-rental' && rnd() < 0.25 ? 'ayo' : 'direct'
        })) made++;
      }
    }

    // invoice & pembayaran (urut tanggal, supaya nomor invoice berurutan)
    const ordered = db.sessions.slice().sort((a, b) => (a.session_date + a.start_time).localeCompare(b.session_date + b.start_time));
    ordered.forEach(s => {
      const total = sessionTotal(s);
      if (total <= 0) return;
      const b = byId('bookings', s.booking_id), ahead = s.session_date >= t, x = rnd();
      const plan = b.channel === 'ayo' ? 'lunas' : ahead ? (x < 0.3 ? 'lunas' : x < 0.5 ? 'dp' : x < 0.65 ? 'tagih' : '') : (x < 0.84 ? 'lunas' : x < 0.9 ? 'dp' : x < 0.95 ? 'tagih' : '');
      if (!plan) return;
      let issued = addDays(s.session_date, -2); if (issued > t) issued = addDays(t, -Math.floor(rnd() * 4));
      const inv = createInvoice(b.customer_id, [s.id], [], s.session_date, issued);
      if (plan === 'tagih') return;
      inv.status = 'sent';
      const method = b.channel === 'ayo' ? 'ayo' : pick(['transfer', 'transfer', 'qris', 'cash']);
      const proof = method === 'transfer' && rnd() < 0.5 ? `payment-proofs/contoh/${inv.id}.jpg` : null;
      const paidAt = new Date(issued === t ? Math.max(+toDate(t), +now - 3600e3) : +toDate(issued) + (9 + Math.floor(rnd() * 11)) * 3600e3).toISOString();
      recordPayment(b.customer_id, plan === 'dp' ? Math.round(total / 2) : total, method, inv.id, paidAt, method === 'ayo' ? 'AYO' : null, proof);
    });

    // paket Academy: lunas, DP, belum bayar, belum ditagih
    const start = addDays(t, -14);
    [['cus-3', 'plan-4', 'lunas'], ['cus-5', 'plan-8', 'dp'], ['cus-9', 'plan-4', 'tagih'], ['cus-13', 'plan-4', '']].forEach(([cust, planId, pay]) => {
      const p = byId('academy_plans', planId);
      const e = { id: nid('enr'), customer_id: cust, plan_id: planId, batch_label: 'Reguler A', starts_on: start, ends_on: addDays(start, 30), quota: p.sessions_per_month, agreed_price: p.standard_price, rule_ids: [academy.id], notes: null };
      db.academy_enrollments.push(e);
      if (!pay) return;
      const inv = createInvoice(cust, [], [e.id], start, start);
      if (pay !== 'tagih') recordPayment(cust, pay === 'dp' ? p.standard_price / 2 : p.standard_price, 'transfer', inv.id, new Date(+toDate(start) + 10 * 3600e3).toISOString(), null, null);
    });

    // paket sesi, saldo, shift ball boy, kotak masuk
    db.packages.push({ id: 'pkg-1', customer_id: 'cus-1', name: 'Paket 10 Private (contoh)', total_sessions: 10, used_sessions: 4, discount_scheme: 'package', status: 'active', expires_on: addDays(t, 60) });
    db.packages.push({ id: 'pkg-2', customer_id: 'cus-4', name: 'Paket 8 Duo (contoh)', total_sessions: 8, used_sessions: 3, discount_scheme: 'package', status: 'active', expires_on: addDays(t, 45) });
    addCredit('cus-2', 150000, 'overpayment', 'Kelebihan bayar (contoh)');
    const mon = addDays(t, 1 - isoDow(t));
    for (let w = -1; w <= 1; w++) for (let i = 0; i < 7; i++) {
      const date = addDays(mon, w * 7 + i);
      [['stf-dodo', i % 2], ['stf-jaka', (i + 1) % 2], ['stf-wira', i < 5 ? 1 : 0]].forEach(([staff_id, sore], k) => {
        if ((i + k) % 7 === 6) return;
        db.ballboy_shifts.push({ id: nid('shf'), staff_id, shift_date: date, start_time: sore ? '14:00:00' : '07:00:00', end_time: sore ? '22:00:00' : '15:00:00' });
      });
    }
    db.proof_inbox.push({ id: nid('ib'), created_at: new Date(+now - 1800e3).toISOString(), source: 'contoh', amount: 350000 });
    save();
  }

  function load() {
    const raw = store.get(DB_KEY);
    if (raw) {
      try {
        const d = JSON.parse(raw);
        if (d && d.seeded_on && (d.server_bookings || toDate(today()) - toDate(d.seeded_on) <= 7 * 864e5)) { db = d; return; }
      } catch (e) { /* rusak: buat ulang */ }
    }
    seed();
  }
  function reset(reload) {
    try { Object.keys(window.localStorage).filter(k => k.startsWith(PREFIX) && k !== AUTH_KEY).forEach(k => store.del(k)); } catch (e) { store.del(DB_KEY); }
    seed();
    if (reload !== false && window.location && window.location.reload) window.location.reload();
  }

  // =================================================================== 2. HITUNGAN & TAMPILAN DATA
  // ---- harga contoh
  function courtRate(applies, date, minute) {
    const wk = isoDow(date) >= 6 ? 'weekend' : 'weekday', t = toHM(minute) + ':00';
    const row = db.court_rates.filter(x => x.applies_to === applies && x.valid_from <= date && (!x.valid_to || x.valid_to >= date)
      && (x.day_type === 'any' || x.day_type === wk) && (!x.start_time || (x.start_time <= t && x.end_time > t)))
      .sort((a, b) => b.valid_from.localeCompare(a.valid_from))[0];
    return row ? Number(row.price_per_hour) : 0;
  }
  const hoursOf = (a, b) => Math.max(0, (toMin(b) - toMin(a)) / 60);
  const ballboyFee = (a, b) => Math.round(30000 * hoursOf(a, b));
  function quote(q) {
    const c = byId('class_types', q.classId);
    if (!c) throw new Error('Jenis kelas tidak ditemukan');
    const hours = hoursOf(q.start, q.end), n = Math.max(1, Number(q.participants) || 1);
    let court = 0, coaching = 0, comm = 0, courtPct = 0, coachPct = 0;
    if (c.category === 'rental') {
      for (let m = toMin(q.start); m < toMin(q.end); m += 30) court += courtRate('rental', q.date, m) / 2;
    } else if (c.category === 'coaching') {
      const coach = byId('staff', q.coach);
      const p = db.class_prices.filter(x => x.class_type_id === c.id && x.valid_from <= q.date)[0];
      const v = p ? Number(p.price_per_participant) : 0;
      coaching = coach && coach.flat_session_price && c.allow_coach_flat_price ? Number(coach.flat_session_price)
        : c.price_basis === 'per_person_hour' ? v * n * hours : v * n;
      court = c.court_included ? 0 : courtRate('coaching', q.date, toMin(q.start)) * hours;
      comm = coaching * (coach && coach.role === 'head_coach' ? 0.5 : 0.4);
    } else comm = q.coach ? 75000 * hours : 0;
    if (q.scheme === 'owner') { courtPct = 100; coachPct = coaching ? Math.round((1 - comm / coaching) * 100) : 0; }
    if (q.packageId) coachPct = 100;
    const addon = q.useBallboy ? Math.round(50000 * hours) : 0;
    court = Math.round(court); coaching = Math.round(coaching);
    return {
      court_fee_list: court, coaching_fee_list: coaching, court_discount_pct: courtPct, coaching_discount_pct: coachPct, addon_total: addon,
      total: Math.round(court * (1 - courtPct / 100)) + Math.round(coaching * (1 - coachPct / 100)) + addon,
      coach_commission: Math.round(comm), ballboy_commission: q.useBallboy || q.ballboy ? ballboyFee(q.start, q.end) : 0, hours
    };
  }
  function applyDiscount(s) {
    s.court_fee_net = Math.round(s.court_fee_list * (1 - s.court_discount_pct / 100));
    s.coaching_fee_net = Math.round(s.coaching_fee_list * (1 - s.coaching_discount_pct / 100));
  }

  // ---- penulisan dasar
  function conflict(date, start, end, courtId, coachId, excludeId) {
    const hit = db.sessions.find(s => s.id !== excludeId && s.session_date === date && ACTIVE.includes(s.status)
      && hm(s.start_time) < end && hm(s.end_time) > start && ((courtId && s.court_id === courtId) || (coachId && s.coach_id === coachId)));
    if (!hit) return null;
    return `Bentrok: ${courtId && hit.court_id === courtId ? nameOf('courts', courtId) : nameOf('staff', coachId)} sudah terpakai ${hm(hit.start_time)}–${hm(hit.end_time)}`;
  }
  function newBooking(o) {
    let code; do { code = 'GG' + Math.random().toString(36).slice(2, 7).toUpperCase(); } while (db.bookings.some(b => b.code === code));
    const b = Object.assign({ id: nid('bkg'), code, channel: 'direct', pricing_scheme: 'standard', package_id: null, rule_id: null, notes: null, created_by: 'Contoh', created_at: new Date().toISOString() }, o);
    db.bookings.push(b); return b;
  }
  function newSession(b, o) {
    const q = quote({ classId: b.class_type_id, date: o.date, start: o.start, end: o.end, participants: o.count, coach: o.coach, scheme: b.pricing_scheme, packageId: b.package_id, useBallboy: o.bb });
    const s = {
      id: nid('ses'), booking_id: b.id, session_date: o.date, start_time: o.start + ':00', end_time: o.end + ':00',
      court_id: o.court || null, coach_id: o.coach || null, ballboy_id: null, needs_ballboy: !!o.bb, status: o.status || 'scheduled',
      participant_count: o.count || 1, participants: o.participants || [], notes: null,
      court_fee_list: q.court_fee_list, coaching_fee_list: q.coaching_fee_list,
      court_discount_pct: o.courtPct != null ? o.courtPct : q.court_discount_pct,
      coaching_discount_pct: o.coachingPct != null ? o.coachingPct : q.coaching_discount_pct,
      addon_total: q.addon_total, coach_commission: q.coach_commission, ballboy_commission: 0
    };
    applyDiscount(s); db.sessions.push(s); return s;
  }
  function generateRule(rl, from, until) {
    let created = 0; const conflicts = [];
    let d = addDays(from, (rl.weekday - isoDow(from) + 7) % 7);
    const end = rl.valid_to && rl.valid_to < until ? rl.valid_to : until;
    for (; d <= end; d = addDays(d, 7)) {
      if (db.sessions.some(s => s.session_date === d && (byId('bookings', s.booking_id) || {}).rule_id === rl.id)) continue;
      if (conflict(d, rl.start, rl.end, rl.court_id, rl.coach_id)) { conflicts.push(dShort(d)); continue; }
      const b = newBooking({ customer_id: rl.customer_id, class_type_id: rl.class_type_id, rule_id: rl.id });
      newSession(b, { date: d, start: rl.start, end: rl.end, court: rl.court_id, coach: rl.coach_id, count: rl.participant_count, participants: rl.participants, bb: rl.use_ballboy, status: d < today() ? 'done' : 'scheduled' });
      created++;
    }
    rl.conflicts += conflicts.length;
    return { created, conflicts };
  }
  function addCredit(customer_id, amount, kind, note) {
    db.customer_credits.push({ id: nid('crd'), customer_id, amount, kind, note, session_id: null, created_at: new Date().toISOString() });
  }

  // ---- saldo
  const isLive = s => ACTIVE.includes(s.status);
  const sessionTotal = s => (isLive(s) ? s.court_fee_net + s.coaching_fee_net + s.addon_total : 0);
  const allocated = (key, id) => sum(db.payment_allocations.filter(a => a[key] === id), a => a.amount);
  const statusOf = (total, paid) => (total - paid <= 0 ? 'lunas' : paid > 0 ? 'dp' : 'belum_bayar');
  function sessionBalance(s) {
    const total = sessionTotal(s), paid = allocated('session_id', s.id);
    return { total, paid, outstanding: total - paid, pay_status: isLive(s) ? statusOf(total, paid) : 'batal' };
  }
  function enrollmentBalance(e) {
    const total = Number(e.agreed_price), paid = allocated('enrollment_id', e.id);
    return { total, paid, outstanding: total - paid, pay_status: statusOf(total, paid) };
  }
  const itemsOf = invId => db.invoice_items.filter(i => i.invoice_id === invId);
  function itemBalance(it) {
    if (it.session_id) { const s = byId('sessions', it.session_id); return s ? sessionBalance(s) : { total: 0, paid: 0 }; }
    const e = byId('academy_enrollments', it.enrollment_id); return e ? enrollmentBalance(e) : { total: 0, paid: 0 };
  }
  function invoiceBalance(inv) {
    const b = itemsOf(inv.id).map(itemBalance), total = sum(b, x => x.total), paid = sum(b, x => x.paid);
    const isVoid = inv.status === 'void';
    return { total, paid, outstanding: isVoid ? 0 : total - paid, pay_status: isVoid ? 'batal' : statusOf(total, paid) };
  }
  const liveInvoiceOf = (key, id) => {
    const it = db.invoice_items.find(i => i[key] === id && (byId('invoices', i.invoice_id) || {}).status !== 'void');
    return it ? byId('invoices', it.invoice_id) : null;
  };
  const creditOf = cid => sum(db.customer_credits.filter(c => c.customer_id === cid), c => c.amount);

  // ---- invoice & pembayaran
  function itemFor(invoice_id, key, id) {
    const it = { id: nid('itm'), invoice_id, session_id: null, enrollment_id: null, description: '', amount: 0 };
    it[key] = id;
    if (key === 'session_id') {
      const s = byId('sessions', id), b = byId('bookings', s.booking_id);
      it.description = `${s.session_date} ${hm(s.start_time)}-${hm(s.end_time)} - ${nameOf('class_types', b.class_type_id)}`;
      it.amount = sessionTotal(s);
    } else {
      const e = byId('academy_enrollments', id);
      it.description = nameOf('academy_plans', e.plan_id) + (e.batch_label ? ` (${e.batch_label})` : '');
      it.amount = Number(e.agreed_price);
    }
    db.invoice_items.push(it); return it;
  }
  function createInvoice(customer_id, sessionIds, enrollmentIds, due_on, issued_on, notes) {
    const issued = issued_on || today();
    const inv = {
      id: nid('inv'), number: `INV/${issued.slice(0, 4)}${issued.slice(5, 7)}/${String(++db.invoice_no).padStart(4, '0')}`,
      customer_id, issued_on: issued, due_on: due_on || addDays(issued, 3), status: 'draft', wa_sent_at: null, notes: notes || null
    };
    db.invoices.push(inv);
    (sessionIds || []).forEach(id => itemFor(inv.id, 'session_id', id));
    (enrollmentIds || []).forEach(id => itemFor(inv.id, 'enrollment_id', id));
    return inv;
  }
  function recordPayment(customer_id, amount, method, invoice_id, paid_at, reference, proof_path) {
    const p = { id: nid('pay'), customer_id, amount: Number(amount), method, invoice_id: invoice_id || null, paid_at: paid_at || new Date().toISOString(), reference: reference || null, proof_path: proof_path || null, payer_name: null };
    db.payments.push(p);
    let left = p.amount;
    (invoice_id ? itemsOf(invoice_id) : []).forEach(it => {
      const b = itemBalance(it), part = Math.min(left, Math.max(0, b.total - b.paid));
      if (part <= 0) return;
      db.payment_allocations.push({ id: nid('alc'), payment_id: p.id, session_id: it.session_id, enrollment_id: it.enrollment_id, amount: part });
      left -= part;
    });
    if (left > 0) addCredit(customer_id, left, 'overpayment', 'Kelebihan bayar');
    return p.id;
  }
  // uang yang sudah masuk untuk sesi yang batal / dihapus → saldo customer
  function releaseSession(s, note) {
    const paid = allocated('session_id', s.id);
    if (paid <= 0) return 0;
    db.payment_allocations = db.payment_allocations.filter(a => a.session_id !== s.id);
    addCredit(byId('bookings', s.booking_id).customer_id, paid, 'cancelled_session', `${note} ${dShort(s.session_date)} ${hm(s.start_time)}`);
    return paid;
  }

  // ---- bentuk data untuk layar
  const firstName = n => String(n || '').split(' ')[0];
  function boardRow(s) {
    const b = byId('bookings', s.booking_id), c = byId('class_types', b.class_type_id), cu = byId('customers', b.customer_id) || {};
    const inv = liveInvoiceOf('session_id', s.id), bal = sessionBalance(s);
    return Object.assign({
      id: s.id, booking_id: b.id, booking_code: b.code, date: s.session_date, start: hm(s.start_time), end: hm(s.end_time),
      court_id: s.court_id, court: nameOf('courts', s.court_id) || 'Off-Court', coach_id: s.coach_id, coach: nameOf('staff', s.coach_id),
      ballboy_id: s.ballboy_id, ballboy: nameOf('staff', s.ballboy_id), needs_ballboy: s.needs_ballboy, status: s.status,
      category: c.category, class: c.name, class_id: c.id, customer: cu.full_name, customer_id: cu.id, phone: cu.phone,
      people: peopleOf(s), participant_count: s.participant_count, sessions_in_booking: db.sessions.filter(x => x.booking_id === b.id).length,
      channel: b.channel, notes: s.notes || b.notes, invoice_id: inv ? inv.id : null, invoice_number: inv ? inv.number : null
    }, bal);
  }
  const peopleOf = s => (s.participants || []).map(id => nameOf('customers', id)).filter(Boolean).join(', ');
  const byTime = (a, b) => (a.session_date + a.start_time).localeCompare(b.session_date + b.start_time);
  const sessionsOn = (from, to) => db.sessions.filter(s => s.session_date >= from && s.session_date <= to).sort(byTime);
  const publicRow = s => {
    const r = boardRow(s);
    return { id: r.id, date: r.date, start: r.start, end: r.end, court_id: r.court_id, court: r.court, coach: r.coach, status: r.status, category: r.category, class: r.class, customer: firstName(r.customer) };
  };
  const settingsMap = () => Object.fromEntries(db.business_settings.map(x => [x.key, x.value]));
  function sessionLines(s) {
    const b = byId('bookings', s.booking_id), cname = nameOf('class_types', b.class_type_id), out = [];
    const line = (label, kind, amount) => { if (amount) out.push({ session_id: s.id, label, kind, amount }); };
    line(`${cname}${s.participant_count > 1 ? ` (${s.participant_count} orang)` : ''}`, 'coaching', s.coaching_fee_list);
    line('Court ' + (nameOf('courts', s.court_id) || ''), 'court', s.court_fee_list);
    line('Ball boy', 'addon', s.addon_total);
    line('Diskon', 'discount', (s.court_fee_net + s.coaching_fee_net) - (s.court_fee_list + s.coaching_fee_list));
    return out;
  }
  function enrollmentRow(e) {
    const cu = byId('customers', e.customer_id) || {}, bal = enrollmentBalance(e), inv = liveInvoiceOf('enrollment_id', e.id);
    const done = db.sessions.filter(s => s.status === 'done' && s.session_date >= e.starts_on && s.session_date <= e.ends_on
      && (e.rule_ids || []).includes((byId('bookings', s.booking_id) || {}).rule_id)).length;
    return {
      enrollment_id: e.id, customer_id: e.customer_id, student: cu.full_name, phone: cu.phone, plan: nameOf('academy_plans', e.plan_id), batch: e.batch_label,
      starts_on: e.starts_on, ends_on: e.ends_on, quota: e.quota, done, left: Math.max(0, e.quota - done), price: e.agreed_price,
      paid: bal.paid, outstanding: bal.outstanding, pay_status: bal.pay_status, invoice_id: inv ? inv.id : null
    };
  }
  const invoiceRow = i => {
    const b = invoiceBalance(i);
    return Object.assign({ id: i.id, invoice_id: i.id, number: i.number, customer: nameOf('customers', i.customer_id), customer_id: i.customer_id, issued_on: i.issued_on, due_on: i.due_on, invoice_status: i.status }, b);
  };
  const packageRow = p => ({ package_id: p.id, customer_id: p.customer_id, name: p.name, total_sessions: p.total_sessions, used_sessions: p.used_sessions, remaining_sessions: p.total_sessions - p.used_sessions, expires_on: p.expires_on });
  const VIEWS = {
    v_invoice_balance: () => db.invoices.map(invoiceRow),
    v_package_balance: () => db.packages.map(packageRow)
  };

  // ---- gambar bukti transfer tiruan (digambar di canvas)
  function fakeProof(amount) {
    if (typeof document === 'undefined' || !document.createElement) return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    const c = document.createElement('canvas'); c.width = 600; c.height = 800;
    const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 600, 800); x.fillStyle = '#202421'; x.textAlign = 'center';
    const d = new Date();
    [['bold 34px sans-serif', 'BUKTI CONTOH (FIKTIF)'], ['28px sans-serif', 'Transfer Berhasil'], ['bold 52px sans-serif', 'Rp ' + Number(amount || 0).toLocaleString('id-ID')],
    ['26px sans-serif', `${d.getDate()} ${BLN[d.getMonth()]} ${d.getFullYear()}  ${pad(d.getHours())}:${pad(d.getMinutes())}`], ['26px sans-serif', 'No. Ref CONTOH0001']]
      .forEach(([font, text], i) => { x.font = font; x.fillText(text, 300, 140 + i * 110); });
    return c.toDataURL('image/jpeg', 0.85);
  }

  // =================================================================== 3. QUERY BUILDER (from)
  const BASE_TABLES = ['courts', 'class_types', 'class_prices', 'court_rates', 'staff', 'discount_reasons', 'business_settings', 'academy_plans', 'message_templates',
    'customers', 'bookings', 'sessions', 'invoices', 'invoice_items', 'payments', 'packages', 'ballboy_shifts', 'reminder_log'];
  const PUBLIC_TABLES = ['courts', 'class_types', 'class_prices', 'staff', 'discount_reasons', 'business_settings', 'academy_plans'];
  const REL = { customers: 'customer_id', bookings: 'booking_id', sessions: 'session_id', invoices: 'invoice_id', courts: 'court_id', class_types: 'class_type_id', staff: 'staff_id', packages: 'package_id', academy_plans: 'plan_id' };

  function splitTop(s) {
    const out = []; let depth = 0, cur = '';
    for (const ch of s) {
      if (ch === '(') depth++; if (ch === ')') depth--;
      if (ch === ',' && !depth) { out.push(cur); cur = ''; } else cur += ch;
    }
    out.push(cur); return out.map(x => x.trim()).filter(Boolean);
  }
  function project(table, row, cols) {
    if (!cols || cols === '*') return clone(row);
    const out = {};
    splitTop(cols).forEach(col => {
      const m = col.match(/^(?:(\w+):)?(\w+)(?:!\w+)?\s*\((.*)\)$/s);
      if (col === '*') Object.assign(out, clone(row));
      else if (!m) out[col] = row[col] === undefined ? null : clone(row[col]);
      else {
        // relasi bersarang: banyak-ke-satu lewat <rel>_id, selain itu satu-ke-banyak
        const [, alias, rel, inner] = m, fk = REL[rel];
        if (fk && row[fk] !== undefined) { const p = byId(rel, row[fk]); out[alias || rel] = p ? project(rel, p, inner) : null; }
        else out[alias || rel] = (db[rel] || []).filter(x => x[REL[table]] === row.id).map(x => project(rel, x, inner));
      }
    });
    return out;
  }
  const likeRe = p => new RegExp('^' + String(p).replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/[*%]/g, '.*') + '$', 'is');
  function test(row, col, op, v) {
    const x = row[col] === undefined ? null : row[col];
    switch (op) {
      case 'eq': return x !== null && String(x) === String(v);
      case 'neq': return x !== null && String(x) !== String(v);
      case 'gte': return x !== null && x >= v;
      case 'lte': return x !== null && x <= v;
      case 'in': return v.includes(x);
      case 'is': return v === null || v === 'null' ? x === null : String(x) === String(v);
      case 'ilike': return x !== null && likeRe(v).test(String(x));
      default: throw new Error('Filter belum ditiru: ' + op);
    }
  }
  const fail = message => ({ data: null, error: { message } });

  function query(table) {
    const q = { action: 'select', cols: null, filters: [], orders: [], max: null, one: false, payload: null, returning: false };
    const filter = fn => { q.filters.push(fn); return api; };
    const api = {
      select(cols) { q.cols = cols || '*'; if (q.action !== 'select') q.returning = true; return api; },
      insert(rows) { q.action = 'insert'; q.payload = [].concat(rows); return api; },
      update(patch) { q.action = 'update'; q.payload = patch; return api; },
      delete() { q.action = 'delete'; return api; },
      eq: (c, v) => filter(r => test(r, c, 'eq', v)),
      neq: (c, v) => filter(r => test(r, c, 'neq', v)),
      gte: (c, v) => filter(r => test(r, c, 'gte', v)),
      lte: (c, v) => filter(r => test(r, c, 'lte', v)),
      in: (c, v) => filter(r => test(r, c, 'in', v)),
      ilike: (c, v) => filter(r => test(r, c, 'ilike', v)),
      not: (c, op, v) => filter(r => !test(r, c, op, v)),
      or(expr) {
        const parts = String(expr).split(',').map(p => { const a = p.indexOf('.'), b = p.indexOf('.', a + 1); return [p.slice(0, a), p.slice(a + 1, b), p.slice(b + 1)]; });
        return filter(r => parts.some(([c, op, v]) => test(r, c, op, v)));
      },
      order(col, o = {}) { const asc = o.ascending !== false; q.orders.push({ col, asc, nullsFirst: o.nullsFirst === undefined ? !asc : o.nullsFirst }); return api; },
      limit(n) { q.max = n; return api; },
      single() { q.one = true; return api; },
      maybeSingle() { q.one = 'maybe'; return api; },
      then(ok, bad) { return Promise.resolve().then(run).then(ok, bad); },
      catch(bad) { return api.then(undefined, bad); }
    };

    function run() {
      try {
        if (!VIEWS[table] && !BASE_TABLES.includes(table)) return fail('Tabel belum ditiru: ' + table);
        const desk = currentDesk();
        if (!desk && (q.action !== 'select' || !PUBLIC_TABLES.includes(table))) return q.action === 'select' ? { data: q.one ? null : [], error: null } : fail('Sesi staf berakhir. Masukkan kode lagi.');
        const source = VIEWS[table] ? VIEWS[table]() : db[table];
        const match = r => q.filters.every(f => f(r));
        let rows;
        if (q.action === 'insert') {
          rows = q.payload.map(x => Object.assign({ id: nid(table), created_at: new Date().toISOString(), sent_at: new Date().toISOString() }, x));
          source.push(...rows); save();
        } else if (q.action === 'update') {
          rows = source.filter(match);
          rows.forEach(r => {
            const before = r.status;
            Object.assign(r, q.payload);
            if (table === 'sessions' && ['cancelled', 'no_show'].includes(r.status) && r.status !== before) releaseSession(r, 'Sesi tidak ditagih:');
          });
          save();
        } else if (q.action === 'delete') {
          rows = source.filter(match);
          db[table] = source.filter(r => !rows.includes(r)); save();
        } else rows = source.filter(match);
        if (q.action !== 'select' && !q.returning) return { data: null, error: null };
        if (q.orders.length) rows = rows.slice().sort((a, b) => {
          for (const o of q.orders) {
            const x = a[o.col] ?? null, y = b[o.col] ?? null;
            if (x === y) continue;
            if (x === null || y === null) return (x === null) === o.nullsFirst ? -1 : 1;
            const c = typeof x === 'number' ? x - y : String(x).localeCompare(String(y));
            if (c) return o.asc ? c : -c;
          }
          return 0;
        });
        if (q.max != null) rows = rows.slice(0, q.max);
        let data = rows.map(r => project(table, r, q.cols));
        // nomor WA staf hanya lewat fn_staff_contacts
        if (table === 'staff') data.forEach(r => delete r.phone);
        if (q.one) {
          if (data.length !== 1 && !(q.one === 'maybe' && !data.length)) return fail('Data tidak ditemukan');
          data = data[0] || null;
        }
        return { data, error: null };
      } catch (e) { console.error(e); return fail(e.message); }
    }
    return api;
  }

  // =================================================================== 4. RPC (rancangan kontrak API)
  const PEOPLE = { '111111': { name: 'Admin Contoh', role: 'admin' }, '222222': { name: 'Front Office Contoh', role: 'front_office' } };
  function readAuth() { try { return JSON.parse(store.get(AUTH_KEY)) || memAuth; } catch (e) { return memAuth; } }
  let memAuth = null;
  function writeAuth(a) { memAuth = a; if (a) store.set(AUTH_KEY, JSON.stringify(a)); else store.del(AUTH_KEY); }
  function currentDesk() {
    const a = readAuth(), d = a && a.desk;
    return d && new Date(d.expires_at) > new Date() ? d : null;
  }
  const isFull = () => { const d = currentDesk(); return !!d && d.role !== 'front_office'; };
  const EXPIRED = 'Sesi staf berakhir. Masukkan kode lagi.';

  // PUBLIC = tanpa login; FULL = admin saja; selebihnya perlu sesi staf
  const PUBLIC_RPC = ['fn_public_board', 'fn_public_board_range', 'fn_desk_auth', 'fn_desk_login', 'fn_desk_logout'];
  const FULL_RPC = ['fn_income_report', 'fn_coaching_report', 'fn_ballboy_report', 'fn_save_recurring_rule', 'fn_recurring_action', 'fn_save_enrollment',
    'fn_set_ballboy_shift', 'fn_copy_ballboy_week', 'fn_save_settings', 'fn_assign_ballboys', 'fn_set_court_rates', 'fn_set_sheets_webhook'];
  const FULL_RPC_NULL = ['fn_export_key', 'fn_sheets_webhook', 'fn_inbox_key', 'fn_inbox_new_key'];
  const RAISE = ['fn_income_report', 'fn_coaching_report', 'fn_ballboy_report', 'fn_assign_ballboys'];

  function findOrCreateCustomer(name, phone) {
    const n = String(name || '').trim().replace(/\s+/g, ' ');
    if (!n) throw new Error('Isi nama peserta');
    let c = db.customers.find(x => x.is_active && x.full_name.toLowerCase() === n.toLowerCase());
    if (!c) {
      c = { id: nid('cus'), full_name: n, phone: normPhone(phone), code: 'C' + String(db.customers.length + 1).padStart(4, '0'), pricing_scheme: 'standard', is_active: true, created_at: new Date().toISOString() };
      db.customers.push(c);
    } else if (!c.phone && phone) c.phone = normPhone(phone);
    return c;
  }
  function invoiceForBooking(bookingId) {
    const b = byId('bookings', bookingId);
    if (!b) throw new Error('Booking tidak ditemukan');
    const sessions = db.sessions.filter(s => s.booking_id === b.id);
    const existing = sessions.map(s => liveInvoiceOf('session_id', s.id)).find(Boolean);
    if (existing) return existing.id;
    const billable = sessions.filter(s => sessionTotal(s) > 0).sort(byTime);
    if (!billable.length) throw new Error('Tidak ada yang ditagih di booking ini (sesi batal atau ditagih lewat paket Academy)');
    const first = billable[0].session_date;
    return createInvoice(b.customer_id, billable.map(s => s.id), [], first > today() ? first : today()).id;
  }
  function moveToInvoice(inv, sessionIds, enrollmentIds) {
    const sids = sessionIds || [], eids = enrollmentIds || [];
    if (!sids.length && !eids.length) return { error: 'Pilih minimal satu sesi atau paket' };
    const sources = new Set(); let added = 0;
    const take = (key, id) => {
      db.invoice_items = db.invoice_items.filter(it => {
        const other = it[key] === id && it.invoice_id !== inv.id && byId('invoices', it.invoice_id).status !== 'void';
        if (other) sources.add(it.invoice_id);
        return !other;
      });
      if (!itemsOf(inv.id).some(it => it[key] === id)) { itemFor(inv.id, key, id); added++; }
    };
    sids.forEach(id => take('session_id', id)); eids.forEach(id => take('enrollment_id', id));
    const voided = [...sources].filter(id => !itemsOf(id).length).map(id => { const i = byId('invoices', id); i.status = 'void'; return i.number; });
    return { ok: true, added, voided };
  }
  function candidateSessions(customer, exclude) {
    return db.sessions.filter(s => isLive(s) && byId('bookings', s.booking_id).customer_id === customer).sort(byTime).map(s => {
      const bal = sessionBalance(s), inv = liveInvoiceOf('session_id', s.id), b = byId('bookings', s.booking_id);
      return { session_id: s.id, session_date: s.session_date, start_time: hm(s.start_time), end_time: hm(s.end_time), class_name: nameOf('class_types', b.class_type_id), court: nameOf('courts', s.court_id) || 'Off-Court', total: bal.total, outstanding: bal.outstanding, status: s.status, invoice_id: inv ? inv.id : null, invoice_number: inv ? inv.number : null };
    }).filter(x => x.outstanding > 0 && !(exclude && x.invoice_id === exclude));
  }
  const reportRows = (from, to, onlyDone) => sessionsOn(from, to).filter(s => (onlyDone ? s.status === 'done' : isLive(s)));

  const RPC = {
    // ---- sesi staf ------------------------------------------------------
    // {p_code} -> {name, role, expires_at} | {error}
    fn_desk_login({ p_code }) {
      const who = PEOPLE[p_code];
      if (!who) return { error: 'Kode salah. Contoh: 111111 (admin) atau 222222 (front office).' };
      const desk = Object.assign({ expires_at: new Date(Date.now() + 12 * 3600e3).toISOString() }, who);
      writeAuth({ session: (readAuth() || {}).session || { user: { id: 'demo' } }, desk });
      return desk;
    },
    // {} -> {name, role, expires_at} | {error}
    fn_desk_auth: () => currentDesk() || { error: 'Sesi staf berakhir' },
    fn_desk_logout() { const a = readAuth(); if (a) writeAuth({ session: a.session }); return { ok: true }; },
    // {} -> [{id, name, phone}]
    fn_staff_contacts: () => db.staff.filter(s => s.is_active && s.phone).map(s => ({ id: s.id, name: s.name, phone: s.phone })),

    // ---- jadwal ---------------------------------------------------------
    // {p_date} -> {courts, sessions}
    fn_day_board: ({ p_date }) => ({ courts: db.courts, sessions: sessionsOn(p_date, p_date).map(boardRow) }),
    fn_public_board: ({ p_date }) => ({ courts: db.courts, sessions: sessionsOn(p_date, p_date).filter(isLive).map(publicRow) }),
    // {p_from, p_to} -> [sesi] (maks. 62 hari)
    fn_board_range: ({ p_from, p_to }) => sessionsOn(p_from, [p_to, addDays(p_from, 62)].sort()[0]).map(boardRow),
    fn_public_board_range: ({ p_from, p_to }) => sessionsOn(p_from, [p_to, addDays(p_from, 62)].sort()[0]).filter(isLive).map(publicRow),

    // ---- harga & booking ------------------------------------------------
    // {p_class, p_customer, p_date, p_start, p_end, p_participants, p_coach, p_ballboy, p_package, p_use_ballboy, p_scheme} -> [harga]
    fn_quote_session: a => [quote({ classId: a.p_class, date: a.p_date, start: a.p_start, end: a.p_end, participants: a.p_participants, coach: a.p_coach, ballboy: a.p_ballboy, packageId: a.p_package, useBallboy: a.p_use_ballboy, scheme: a.p_scheme })],
    // {p_staff, p_hours, ...} -> angka
    fn_commission: ({ p_hours }) => Math.round(30000 * (Number(p_hours) || 0)),
    // {p_names: []} -> [customer_id]
    fn_quick_customers: ({ p_names }) => (p_names || []).filter(n => String(n).trim()).map(n => findOrCreateCustomer(n).id),
    // {p} -> {booking_id, code, session_ids, by} | {error}
    fn_create_booking({ p }) {
      const c = byId('class_types', p.class_type_id);
      if (!c) return { error: 'Pilih jenis kelas' };
      if (!(p.end > p.start)) return { error: 'Jam selesai harus setelah jam mulai' };
      const courts = p.court_ids && p.court_ids.length ? p.court_ids : [null];
      const dates = Array.from({ length: Math.min(12, Math.max(1, p.repeat_weeks || 1)) }, (_, i) => addDays(p.date, i * 7));
      for (const d of dates) for (const court of courts) {
        const msg = conflict(d, p.start, p.end, court, p.coach_id);
        if (msg) return { error: `${msg} (${dShort(d)})` };
      }
      const cu = (p.customer_id && byId('customers', p.customer_id)) || findOrCreateCustomer(p.customer_name, p.phone);
      if (!cu.phone && p.phone) cu.phone = normPhone(p.phone);
      const b = newBooking({ customer_id: cu.id, class_type_id: c.id, channel: p.channel || 'direct', pricing_scheme: p.scheme || 'standard', package_id: p.package_id || null, notes: p.notes || null, created_by: currentDesk().name });
      const participants = c.category === 'rental' ? [] : [...new Set([cu.id, ...(p.participant_ids || [])])];
      const count = c.category === 'rental' ? 1 : Math.max(p.participant_count || 1, participants.length);
      const ids = [];
      dates.forEach(d => courts.forEach(court => ids.push(newSession(b, { date: d, start: p.start, end: p.end, court, coach: p.coach_id, count, participants, bb: p.use_ballboy, courtPct: p.court_pct, coachingPct: p.coaching_pct }).id)));
      const pk = byId('packages', p.package_id);
      if (pk) pk.used_sessions = Math.min(pk.total_sessions, pk.used_sessions + ids.length);
      return { booking_id: b.id, code: b.code, session_ids: ids, by: currentDesk().name };
    },
    // {p_session, p: {date,start,end,court_id,coach_id,participants,notes,class_id,preview}} -> {ok, old_total?, total?, per_person?} | {error}
    fn_update_session({ p_session, p }) {
      const s = byId('sessions', p_session);
      if (!s) return { error: 'Sesi tidak ditemukan' };
      let b = byId('bookings', s.booking_id);
      const classId = p.class_id || b.class_type_id, cat = byId('class_types', classId).category;
      const date = p.date || s.session_date, start = p.start || hm(s.start_time), end = p.end || hm(s.end_time);
      if (!(end > start)) return { error: 'Jam selesai harus setelah jam mulai' };
      const court = 'court_id' in p ? p.court_id || null : s.court_id;
      const coach = cat === 'rental' ? null : 'coach_id' in p ? p.coach_id || null : s.coach_id;
      const count = cat === 'rental' ? 1 : Math.max(1, Number(p.participants) || s.participant_count);
      const q = quote({ classId, date, start, end, participants: count, coach, ballboy: s.ballboy_id, packageId: b.package_id, useBallboy: s.needs_ballboy, scheme: b.pricing_scheme });
      const next = { court_fee_list: q.court_fee_list, coaching_fee_list: q.coaching_fee_list, court_discount_pct: s.court_discount_pct, coaching_discount_pct: s.coaching_discount_pct };
      applyDiscount(next);
      if (p.preview) {
        const total = next.court_fee_net + next.coaching_fee_net + q.addon_total;
        return { ok: true, old_total: s.court_fee_net + s.coaching_fee_net + s.addon_total, total, court: next.court_fee_net, coaching: next.coaching_fee_net, addon: q.addon_total, participants: count, per_person: count > 1 ? Math.round(total / count) : null };
      }
      const msg = isLive(s) && conflict(date, start, end, court, coach, s.id);
      if (msg) return { error: msg };
      if (classId !== b.class_type_id) {
        if (db.sessions.filter(x => x.booking_id === b.id).length > 1) {
          b = newBooking(Object.assign({}, b, { id: nid('bkg'), code: 'GG' + Math.random().toString(36).slice(2, 7).toUpperCase(), class_type_id: classId }));
          s.booking_id = b.id;
        } else b.class_type_id = classId;
      }
      Object.assign(s, next, { session_date: date, start_time: start + ':00', end_time: end + ':00', court_id: court, coach_id: coach, participant_count: count, addon_total: q.addon_total, coach_commission: q.coach_commission, ballboy_commission: q.ballboy_commission });
      if ('notes' in p) s.notes = p.notes || null;
      return { ok: true };
    },
    // {p_customer, p_name, p_phone} -> {ok} | {error}
    fn_update_customer({ p_customer, p_name, p_phone }) {
      const c = byId('customers', p_customer), n = String(p_name || '').trim().replace(/\s+/g, ' ');
      if (!c) return { error: 'Customer tidak ditemukan' };
      if (!n) return { error: 'Nama tidak boleh kosong' };
      c.full_name = n; c.phone = normPhone(p_phone);
      return { ok: true };
    },
    // {p_ids: []} -> {deleted, credit} | {error}
    fn_delete_sessions({ p_ids }) {
      const list = db.sessions.filter(s => (p_ids || []).includes(s.id));
      if (!isFull() && list.some(s => allocated('session_id', s.id) > 0)) return { error: 'Sesi sudah ada pembayaran. Hanya admin yang bisa menghapus.' };
      let credit = 0;
      list.forEach(s => {
        credit += releaseSession(s, 'Sesi dihapus:');
        const invs = db.invoice_items.filter(i => i.session_id === s.id).map(i => i.invoice_id);
        db.invoice_items = db.invoice_items.filter(i => i.session_id !== s.id);
        invs.forEach(id => { if (!itemsOf(id).length) byId('invoices', id).status = 'void'; });
        db.sessions = db.sessions.filter(x => x.id !== s.id);
        if (!db.sessions.some(x => x.booking_id === s.booking_id)) db.bookings = db.bookings.filter(b => b.id !== s.booking_id);
      });
      return { deleted: list.length, credit };
    },

    // ---- tiket, invoice, pembayaran ------------------------------------
    // {p_booking} -> {booking, customer, settings, sessions, totals, lines, invoice} | null
    fn_ticket_json({ p_booking }) {
      const b = byId('bookings', p_booking);
      if (!b) return null;
      const c = byId('class_types', b.class_type_id), cu = byId('customers', b.customer_id);
      const list = db.sessions.filter(s => s.booking_id === b.id && isLive(s)).sort(byTime);
      const bal = list.map(sessionBalance), inv = list.map(s => liveInvoiceOf('session_id', s.id)).find(Boolean);
      return {
        booking: { id: b.id, code: b.code, class: c.name, category: c.category },
        customer: { id: cu.id, name: cu.full_name, phone: cu.phone },
        settings: settingsMap(), sessions: list.map(boardRow),
        totals: { total: sum(bal, x => x.total), paid: sum(bal, x => x.paid), outstanding: sum(bal, x => x.outstanding) },
        lines: [].concat(...list.map(sessionLines)),
        invoice: inv ? { id: inv.id, number: inv.number } : null
      };
    },
    // {p_invoice} -> {invoice, customer, settings, totals, sessions, academy, lines, payments} | null
    fn_invoice_json({ p_invoice }) {
      const inv = byId('invoices', p_invoice);
      if (!inv) return null;
      const cu = byId('customers', inv.customer_id), items = itemsOf(inv.id), bal = invoiceBalance(inv);
      const sessions = items.filter(i => i.session_id).map(i => byId('sessions', i.session_id)).filter(Boolean).sort(byTime);
      const enrs = items.filter(i => i.enrollment_id).map(i => byId('academy_enrollments', i.enrollment_id)).filter(Boolean);
      const allocs = db.payment_allocations.filter(a => items.some(i => (a.session_id && a.session_id === i.session_id) || (a.enrollment_id && a.enrollment_id === i.enrollment_id)));
      const pids = new Set([...allocs.map(a => a.payment_id), ...db.payments.filter(p => p.invoice_id === inv.id).map(p => p.id)]);
      return {
        invoice: { id: inv.id, number: inv.number, status: bal.pay_status, doc_status: inv.status, issued_on: inv.issued_on, due_on: inv.due_on, notes: inv.notes },
        customer: { id: cu.id, name: cu.full_name, phone: cu.phone, code: cu.code },
        settings: settingsMap(),
        totals: { total: bal.total, paid: bal.paid, outstanding: bal.outstanding },
        sessions: sessions.map(s => Object.assign(boardRow(s), { session_id: s.id })),
        academy: enrs.map(e => ({ enrollment_id: e.id, plan: nameOf('academy_plans', e.plan_id), batch: e.batch_label, sessions: e.quota, starts_on: e.starts_on, ends_on: e.ends_on, price: e.agreed_price })),
        lines: [].concat(...sessions.filter(isLive).map(sessionLines)),
        payments: db.payments.filter(p => pids.has(p.id)).sort((a, b) => a.paid_at.localeCompare(b.paid_at))
          .map(p => ({ payment_id: p.id, amount: p.amount, method: p.method, reference: p.reference, proof_path: p.proof_path, paid_on: ymd(new Date(p.paid_at)), paid_at: p.paid_at }))
      };
    },
    // {p_booking} -> invoice_id
    fn_invoice_for_booking: ({ p_booking }) => invoiceForBooking(p_booking),
    // {p_customer, p_session_ids, p_enrollment, p_due_on, p_notes, p_issued_on} -> invoice_id
    fn_create_invoice: a => createInvoice(a.p_customer, a.p_session_ids, a.p_enrollment ? [a.p_enrollment] : [], a.p_due_on, a.p_issued_on, a.p_notes).id,
    // {p_customer, p_amount, p_method, p_invoice, p_paid_at, p_reference, p_proof_path} -> payment_id
    fn_record_payment(a) {
      if (!(Number(a.p_amount) > 0)) throw new Error('Isi nominal pembayaran');
      return recordPayment(a.p_customer, a.p_amount, a.p_method, a.p_invoice, new Date(a.p_paid_at || Date.now()).toISOString(), a.p_reference, a.p_proof_path);
    },
    // {p_booking} -> {invoice_id, paid} | {skipped}
    fn_settle_ayo({ p_booking }) {
      const b = byId('bookings', p_booking);
      if (!b || b.channel !== 'ayo') return { skipped: true };
      const id = invoiceForBooking(p_booking), out = invoiceBalance(byId('invoices', id)).outstanding;
      if (out > 0) recordPayment(b.customer_id, out, 'ayo', id, new Date().toISOString(), 'AYO', null);
      return { invoice_id: id, paid: Math.max(0, out) };
    },
    // {p_customer, p_exclude} -> [sesi belum lunas]
    fn_invoice_candidates: ({ p_customer, p_exclude }) => candidateSessions(p_customer, p_exclude),
    // {p_customer, p_exclude} -> [paket Academy belum lunas]
    fn_invoice_enroll_candidates: ({ p_customer, p_exclude }) => db.academy_enrollments.filter(e => e.customer_id === p_customer).map(e => {
      const inv = liveInvoiceOf('enrollment_id', e.id);
      return { enrollment_id: e.id, plan: nameOf('academy_plans', e.plan_id), batch_label: e.batch_label, starts_on: e.starts_on, ends_on: e.ends_on, price: e.agreed_price, outstanding: enrollmentBalance(e).outstanding, invoice_id: inv ? inv.id : null, invoice_number: inv ? inv.number : null };
    }).filter(x => x.outstanding > 0 && !(p_exclude && x.invoice_id === p_exclude)),
    // {p_invoice, p_session_ids, p_enrollment_ids} -> {ok, added, voided} | {error}
    fn_invoice_add_items({ p_invoice, p_session_ids, p_enrollment_ids }) {
      const inv = byId('invoices', p_invoice);
      if (!inv || inv.status === 'void') return { error: 'Invoice tidak ditemukan atau sudah dibatalkan' };
      return moveToInvoice(inv, p_session_ids, p_enrollment_ids);
    },
    // {p_customer, p_session_ids, p_enrollment_ids, p_due_on} -> {ok, invoice_id, voided} | {error}
    fn_create_combined_invoice({ p_customer, p_session_ids, p_enrollment_ids, p_due_on }) {
      if (!(p_session_ids || []).length && !(p_enrollment_ids || []).length) return { error: 'Pilih minimal satu sesi atau paket' };
      const inv = createInvoice(p_customer, [], [], p_due_on), r = moveToInvoice(inv, p_session_ids, p_enrollment_ids);
      return { ok: true, invoice_id: inv.id, voided: r.voided };
    },
    // {p_invoice, p_session, p_enrollment} -> {ok} | {error}
    fn_invoice_remove_item({ p_invoice, p_session, p_enrollment }) {
      if (itemsOf(p_invoice).length <= 1) return { error: 'Ini item terakhir di invoice. Batalkan invoicenya saja.' };
      db.invoice_items = db.invoice_items.filter(i => !(i.invoice_id === p_invoice && ((p_session && i.session_id === p_session) || (p_enrollment && i.enrollment_id === p_enrollment))));
      return { ok: true };
    },

    // ---- customer -------------------------------------------------------
    // {p_q} -> [{id, name, code, phone, due, credit, pkg_sessions}]
    fn_customer_overview({ p_q }) {
      const q = String(p_q || '').trim().toLowerCase(), digits = q.replace(/\D/g, '');
      const invs = db.invoices.filter(i => i.status !== 'void').map(invoiceRow);
      return db.customers.filter(c => c.is_active).map(c => ({
        id: c.id, name: c.full_name, code: c.code, phone: c.phone,
        due: sum(invs.filter(i => i.customer_id === c.id), i => Math.max(0, i.outstanding)), credit: creditOf(c.id),
        pkg_sessions: sum(db.packages.filter(p => p.customer_id === c.id && p.expires_on >= today()), p => p.total_sessions - p.used_sessions)
      })).filter(r => (q ? r.name.toLowerCase().includes(q) || (digits.length >= 4 && String(r.phone).includes(digits.replace(/^0/, ''))) : r.due > 0 || r.credit !== 0 || r.pkg_sessions > 0))
        .sort((a, b) => b.due - a.due || b.credit - a.credit || a.name.localeCompare(b.name)).slice(0, 150);
    },
    // {p_customer} -> {customer, credit, invoices, payments, credits, packages, sessions}
    fn_customer_detail({ p_customer }) {
      const c = byId('customers', p_customer);
      if (!c) throw new Error('Customer tidak ditemukan');
      const mine = db.sessions.filter(s => (byId('bookings', s.booking_id) || {}).customer_id === c.id);
      const desc = (a, b, k) => String(b[k]).localeCompare(String(a[k]));
      return {
        customer: { id: c.id, name: c.full_name, code: c.code, phone: c.phone }, credit: creditOf(c.id),
        invoices: db.invoices.filter(i => i.customer_id === c.id).map(invoiceRow).map(i => Object.assign(i, { status: i.invoice_status })).sort((a, b) => desc(a, b, 'issued_on')),
        payments: db.payments.filter(p => p.customer_id === c.id).sort((a, b) => desc(a, b, 'paid_at')).slice(0, 60).map(p => ({ id: p.id, paid_at: p.paid_at, amount: p.amount, method: p.method, reference: p.reference, payer: p.payer_name })),
        credits: db.customer_credits.filter(k => k.customer_id === c.id).sort((a, b) => desc(a, b, 'created_at')).slice(0, 40).map(k => ({ at: k.created_at, amount: k.amount, kind: k.kind, note: k.note })),
        packages: db.packages.filter(p => p.customer_id === c.id).map(packageRow).map(p => ({ name: p.name, total: p.total_sessions, used: p.used_sessions, remaining: p.remaining_sessions, expires_on: p.expires_on })),
        sessions: { scheduled: mine.filter(s => s.status === 'scheduled').length, done: mine.filter(s => s.status === 'done').length }
      };
    },

    // ---- booking berulang & Academy -------------------------------------
    // {} -> [aturan berulang]
    fn_recurring_list: () => db.recurring_rules.map(rl => {
      const c = byId('class_types', rl.class_type_id);
      const list = db.sessions.filter(s => (byId('bookings', s.booking_id) || {}).rule_id === rl.id && isLive(s)).sort(byTime);
      const next = list.filter(s => s.session_date >= today() && s.status === 'scheduled'), ref = next[0] || list[list.length - 1];
      return {
        id: rl.id, active: rl.active, weekday: rl.weekday, start: rl.start, end: rl.end, notes: rl.notes, customer: nameOf('customers', rl.customer_id), class: c.name, category: c.category,
        court: nameOf('courts', rl.court_id) || 'Off-Court', coach: nameOf('staff', rl.coach_id), people: (rl.participants || []).map(id => nameOf('customers', id)).join(', '),
        valid_from: rl.valid_from, valid_to: rl.valid_to, use_ballboy: rl.use_ballboy, conflicts: rl.conflicts, upcoming: next.length,
        last_date: list.length ? list[list.length - 1].session_date : null, booking_id: ref ? ref.booking_id : null
      };
    }),
    // {p} -> {created, until, by, conflicts} | {error}
    fn_save_recurring_rule({ p }) {
      const c = byId('class_types', p.class_type_id);
      if (!c) return { error: 'Pilih jenis kelas' };
      if (!(p.end > p.start)) return { error: 'Jam selesai harus setelah jam mulai' };
      const cu = (p.customer_id && byId('customers', p.customer_id)) || findOrCreateCustomer(p.customer_name, p.phone);
      const from = p.valid_from || today();
      const rl = { id: nid('rule'), active: true, weekday: p.weekday, start: p.start, end: p.end, class_type_id: c.id, coach_id: p.coach_id || null, court_id: p.court_id || null, customer_id: cu.id, participants: c.category === 'rental' ? [] : [cu.id], participant_count: p.participant_count || 1, use_ballboy: !!p.use_ballboy, valid_from: from, valid_to: p.valid_to || null, notes: p.notes || null, conflicts: 0 };
      db.recurring_rules.push(rl);
      let until = addDays(from, 27); if (rl.valid_to && rl.valid_to < until) until = rl.valid_to;
      return Object.assign(generateRule(rl, from, until), { until, by: currentDesk().name });
    },
    // {p_rule, p_action: extend|stop, p_until} -> {created, conflicts} | {cancelled} | {error}
    fn_recurring_action({ p_rule, p_action, p_until }) {
      const rl = byId('recurring_rules', p_rule);
      if (!rl) return { error: 'Jadwal berulang tidak ditemukan' };
      if (p_action === 'extend') return generateRule(rl, today(), p_until);
      rl.valid_to = p_until; rl.active = false;
      const list = db.sessions.filter(s => s.status === 'scheduled' && s.session_date > p_until && (byId('bookings', s.booking_id) || {}).rule_id === rl.id);
      list.forEach(s => { s.status = 'cancelled'; releaseSession(s, 'Jadwal berulang dihentikan:'); });
      return { cancelled: list.length };
    },
    // {} -> [murid Academy]
    fn_enrollment_list: () => db.academy_enrollments.map(enrollmentRow),
    // {p} -> {ok, ends_on, invoice_id} | {error}
    fn_save_enrollment({ p }) {
      const plan = byId('academy_plans', p.plan_id);
      if (!plan) return { error: 'Pilih paket Academy' };
      const cu = (p.customer_id && byId('customers', p.customer_id)) || findOrCreateCustomer(p.customer_name, p.phone);
      const start = p.starts_on || today();
      const e = { id: nid('enr'), customer_id: cu.id, plan_id: plan.id, batch_label: p.batch_label, starts_on: start, ends_on: p.ends_on || addDays(start, 30 * plan.duration_months), quota: Number(p.quota) || plan.sessions_per_month, agreed_price: p.price != null ? Number(p.price) : plan.standard_price, rule_ids: p.rule_ids || [], notes: p.notes };
      db.academy_enrollments.push(e);
      e.rule_ids.forEach(id => { const rl = byId('recurring_rules', id); if (rl && !rl.participants.includes(cu.id)) rl.participants.push(cu.id); });
      const inv = p.make_invoice ? createInvoice(cu.id, [], [e.id], p.due_on, today()) : null;
      return { ok: true, ends_on: e.ends_on, invoice_id: inv ? inv.id : null };
    },

    // ---- ball boy -------------------------------------------------------
    // {p_staff, p_dates, p_start, p_end} -> {ok}; p_start null = libur
    fn_set_ballboy_shift({ p_staff, p_dates, p_start, p_end }) {
      if (p_start && !(p_end > p_start)) return { error: 'Jam selesai harus setelah jam mulai' };
      db.ballboy_shifts = db.ballboy_shifts.filter(s => !(s.staff_id === p_staff && p_dates.includes(s.shift_date)));
      if (p_start) p_dates.forEach(d => db.ballboy_shifts.push({ id: nid('shf'), staff_id: p_staff, shift_date: d, start_time: p_start + ':00', end_time: p_end + ':00' }));
      return { ok: true };
    },
    // {p_from, p_to} -> {copied}  (tanggal awal minggu)
    fn_copy_ballboy_week({ p_from, p_to }) {
      let copied = 0;
      for (let i = 0; i < 7; i++) db.ballboy_shifts.filter(s => s.shift_date === addDays(p_from, i)).forEach(s => {
        const d = addDays(p_to, i);
        if (db.ballboy_shifts.some(x => x.staff_id === s.staff_id && x.shift_date === d)) return;
        db.ballboy_shifts.push(Object.assign({}, s, { id: nid('shf'), shift_date: d })); copied++;
      });
      return { copied };
    },
    // {p_from, p_to} -> jumlah sesi yang mendapat ball boy
    fn_assign_ballboys({ p_from, p_to }) {
      let n = 0;
      sessionsOn(p_from, p_to).filter(s => s.status === 'scheduled' && s.needs_ballboy && !s.ballboy_id).forEach(s => {
        const sh = db.ballboy_shifts.find(x => x.shift_date === s.session_date && x.start_time <= s.start_time && x.end_time >= s.end_time
          && !db.sessions.some(o => o.ballboy_id === x.staff_id && o.session_date === s.session_date && isLive(o) && o.start_time < s.end_time && o.end_time > s.start_time));
        if (!sh) return;
        s.ballboy_id = sh.staff_id; s.ballboy_commission = ballboyFee(s.start_time, s.end_time); n++;
      });
      return n;
    },

    // ---- laporan ---------------------------------------------------------
    // {p_from, p_to} -> [pembayaran]
    fn_income_report: ({ p_from, p_to }) => db.payments.map(p => Object.assign({ paid_on: ymd(new Date(p.paid_at)) }, p))
      .filter(p => p.paid_on >= p_from && p.paid_on <= p_to).sort((a, b) => a.paid_at.localeCompare(b.paid_at)).map(p => {
        const inv = byId('invoices', p.invoice_id);
        const covers = db.payment_allocations.filter(a => a.payment_id === p.id).map(a => {
          if (a.enrollment_id) { const e = byId('academy_enrollments', a.enrollment_id); return 'Academy ' + nameOf('academy_plans', e.plan_id); }
          const s = byId('sessions', a.session_id);
          return s ? `${nameOf('class_types', byId('bookings', s.booking_id).class_type_id)} ${dShort(s.session_date)}` : '';
        }).filter(Boolean).join(', ');
        return { payment_id: p.id, paid_at: p.paid_at, paid_on: p.paid_on, amount: p.amount, method: p.method, reference: p.reference, proof_path: p.proof_path, payer: p.payer_name, customer: nameOf('customers', p.customer_id), invoices: inv ? inv.number : null, covers };
      }),
    // {p_from, p_to, p_coach, p_only_done} -> [sesi + komisi coach]
    fn_coaching_report: ({ p_from, p_to, p_coach, p_only_done }) => reportRows(p_from, p_to, p_only_done !== false).filter(s => s.coach_id && (!p_coach || s.coach_id === p_coach)).map(s => {
      const r = boardRow(s);
      return { coach: r.coach, class: r.class, people: r.people || r.customer, date: r.date, start: r.start, end: r.end, court: r.court, hours: hoursOf(r.start, r.end), coaching_list: s.coaching_fee_list, coaching_net: s.coaching_fee_net, court_net: s.court_fee_net, addon: s.addon_total, total: r.total, status: s.status, pay_status: r.pay_status, commission: s.coach_commission };
    }),
    // {p_from, p_to, p_only_done} -> [sesi + komisi ball boy]
    fn_ballboy_report: ({ p_from, p_to, p_only_done }) => reportRows(p_from, p_to, p_only_done !== false).filter(s => s.ballboy_id).map(s => {
      const r = boardRow(s);
      return { ballboy: r.ballboy, date: r.date, start: r.start, end: r.end, hours: hoursOf(r.start, r.end), court: r.court, customer: r.customer, class: r.class, billed: s.addon_total, commission: s.ballboy_commission };
    }),

    // ---- data usaha ------------------------------------------------------
    // {p_rows: [{key, value}]} -> {ok}
    fn_save_settings({ p_rows }) {
      (p_rows || []).forEach(r => {
        const x = db.business_settings.find(s => s.key === r.key);
        if (x) x.value = r.value; else db.business_settings.push({ id: r.key, key: r.key, value: r.value });
      });
      return { ok: true };
    },
    // {p_from, p_for: rental|coaching, p_rows, p_requote} -> {ok, rows, requoted} | {error}
    fn_set_court_rates({ p_from, p_for, p_rows, p_requote }) {
      if (!p_from || !(p_rows || []).length) return { error: 'Isi tanggal dan minimal satu tarif' };
      if (p_rows.some(r => r.start && !(r.end > r.start))) return { error: 'Jam selesai harus setelah jam mulai' };
      db.court_rates = db.court_rates.filter(r => !(r.applies_to === p_for && r.valid_from >= p_from));
      db.court_rates.forEach(r => { if (r.applies_to === p_for && (!r.valid_to || r.valid_to >= p_from)) r.valid_to = addDays(p_from, -1); });
      p_rows.forEach(r => db.court_rates.push({ id: nid('rate'), applies_to: p_for, day_type: r.day_type || 'any', band: 'flat', start_time: r.start ? r.start + ':00' : null, end_time: r.end ? r.end + ':00' : null, price_per_hour: Number(r.price), valid_from: p_from, valid_to: null, note: 'Tarif contoh' }));
      let requoted = 0;
      if (p_requote) db.sessions.filter(s => s.session_date >= p_from && s.status === 'scheduled' && !allocated('session_id', s.id)
        && byId('class_types', byId('bookings', s.booking_id).class_type_id).category === p_for)
        .forEach(s => { if (RPC.fn_update_session({ p_session: s.id, p: {} }).ok) requoted++; });
      return { ok: true, rows: p_rows.length, requoted };
    },
    // Google Sheets: hanya stub, tidak ada kiriman apa pun
    fn_export_key: () => db.secrets.export_key,
    fn_sheets_webhook: () => db.secrets.sheets_webhook,
    fn_set_sheets_webhook({ p_url }) { db.secrets.sheets_webhook = p_url || ''; return { ok: true, active: !!p_url, pg_net: true }; },

    // ---- kotak masuk bukti transfer --------------------------------------
    fn_inbox_count: () => db.proof_inbox.length,
    // {} -> [{id, created_at, mime, source, b64}]
    fn_inbox_list: () => db.proof_inbox.map(x => {
      const [, mime, b64] = (x.data || fakeProof(x.amount)).match(/^data:([^;]+);base64,(.*)$/);
      return { id: x.id, created_at: x.created_at, mime, source: x.source, b64 };
    }),
    fn_inbox_done({ p_id }) { const n = db.proof_inbox.length; db.proof_inbox = db.proof_inbox.filter(x => x.id !== p_id); return n !== db.proof_inbox.length; },
    fn_inbox_key: () => db.secrets.inbox_key,
    fn_inbox_new_key() { db.secrets.inbox_key = 'kunci-contoh-' + Math.random().toString(36).slice(2, 8); return db.secrets.inbox_key; }
  };

  const READ_ONLY = /^fn_(day_board|public_board|board_range|public_board_range|quote_session|commission|desk_|staff_contacts|ticket_json|invoice_json|invoice_candidates|invoice_enroll|customer_|recurring_list|enrollment_list|income_report|coaching_report|ballboy_report|export_key|sheets_webhook|inbox_count|inbox_list|inbox_key)/;

  function rpc(fn, args) {
    return Promise.resolve().then(() => {
      if (!RPC[fn]) return fail('Fungsi belum ditiru di mode contoh: ' + fn);
      if (!PUBLIC_RPC.includes(fn)) {
        const deny = !currentDesk() ? EXPIRED : (FULL_RPC.includes(fn) && !isFull() ? 'Hanya untuk admin' : null);
        if (deny) return RAISE.includes(fn) || !currentDesk() ? fail(deny) : { data: { error: deny }, error: null };
        if (FULL_RPC_NULL.includes(fn) && !isFull()) return { data: null, error: null };
      }
      // salinan sebelum menulis, supaya kegagalan di tengah tidak meninggalkan data separuh jadi
      const writes = !READ_ONLY.test(fn), backup = writes ? JSON.stringify(db) : null;
      try {
        const data = RPC[fn](args || {});
        if (writes) save();
        return { data: clone(data), error: null };
      } catch (e) {
        if (backup) db = JSON.parse(backup);
        console.error(e); return fail(e.message);
      }
    });
  }

  // =================================================================== 5. AUTH & STORAGE
  const auth = {
    getSession: () => Promise.resolve({ data: { session: (readAuth() || {}).session || null }, error: null }),
    signInAnonymously() {
      const session = { user: { id: 'demo', is_anonymous: true } };
      writeAuth({ session });
      return Promise.resolve({ data: { session, user: session.user }, error: null });
    },
    signOut() { writeAuth(null); return Promise.resolve({ error: null }); }
  };

  const files = {};
  const proofUrl = path => {
    const key = 'payment-proofs/' + path;
    if (files[key] || store.get(PROOF_KEY + key)) return files[key] || store.get(PROOF_KEY + key);
    const p = db.payments.find(x => x.proof_path === key);
    return p ? fakeProof(p.amount) : null;
  };
  const toDataUrl = blob => new Promise((res, rej) => { const r = new FileReader(); r.onload = () => res(r.result); r.onerror = () => rej(r.error); r.readAsDataURL(blob); });
  function toBlob(url) {
    const [head, b64] = url.split(','), bin = atob(b64), u = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) u[i] = bin.charCodeAt(i);
    return new Blob([u], { type: head.slice(5).split(';')[0] });
  }
  const storage = {
    from: () => ({
      async upload(path, blob) {
        try {
          const url = await toDataUrl(blob);
          files['payment-proofs/' + path] = url; store.set(PROOF_KEY + 'payment-proofs/' + path, url);
          return { data: { path }, error: null };
        } catch (e) { return fail('Gambar tidak bisa disimpan'); }
      },
      createSignedUrl(path) { const url = proofUrl(path); return Promise.resolve(url ? { data: { signedUrl: url }, error: null } : fail('Berkas tidak ada')); },
      download(path) { const url = proofUrl(path); return Promise.resolve(url ? { data: toBlob(url), error: null } : fail('Berkas tidak ada')); }
    })
  };

  // =================================================================== 6. PASANG
  function badge() {
    if (typeof document === 'undefined' || !document.body) return;
    const b = document.createElement('button');
    b.type = 'button'; b.id = 'demoBadge'; b.textContent = 'Mode contoh — data fiktif'; b.title = 'Ketuk untuk mengembalikan data contoh ke awal';
    b.style.cssText = 'position:fixed;top:2px;left:50%;transform:translateX(-50%);z-index:2147483000;border:0;border-radius:999px;padding:1px 9px;font:600 10px/1.5 system-ui,sans-serif;background:#b66d50;color:#fff;opacity:.9;white-space:nowrap;cursor:pointer';
    b.addEventListener('click', () => { if (window.confirm('Kembalikan data contoh ke awal? Perubahan yang sudah dibuat akan hilang.')) reset(); });
    document.body.appendChild(b);
  }

  if (/[?&]reset-demo\b/.test((window.location && window.location.search) || '')) {
    reset(false);
    // buang parameter supaya muat ulang berikutnya tidak mereset lagi
    if (window.history && window.history.replaceState) window.history.replaceState(null, '', window.location.pathname + window.location.hash);
  } else load();
  badge();

  // Dipakai server-bridge.js: data master dan sesi staf dari Laravel.
  function setTable(name, rows, keepMissing) {
    const key = name === 'business_settings' || name === 'message_templates' ? 'key' : 'id';
    const old = new Map(db[name].map(r => [r[key], r]));
    const next = rows.map(r => Object.assign({}, old.get(r[key]), { id: r[key] }, r));
    const seen = new Set(next.map(r => r[key]));
    db[name] = keepMissing ? next.concat(db[name].filter(r => !seen.has(r[key]))) : next;
    save();
  }
  function setDesk(desk) {
    const session = (readAuth() || {}).session || { user: { id: 'server' } };
    writeAuth(desk ? { session, desk } : { session });
  }

  // Jadwal, booking, dan tagihan milik server. Salinan di sini hanya untuk dibaca layar yang
  // masih memakai tiruan (rincian invoice, laporan, dsb.).
  const SERVER_TABLES = ['bookings', 'sessions', 'invoices', 'invoice_items', 'payments', 'payment_allocations', 'customer_credits', 'academy_enrollments', 'recurring_rules', 'ballboy_shifts', 'reminder_log', 'packages'];
  function setSnapshot(data) {
    if (!db.server_bookings) {
      // data transaksi fiktif dibuang sekali, supaya tidak bercampur dengan data asli
      ['customers', 'packages', 'proof_inbox'].forEach(t => { db[t] = []; });
      db.server_bookings = true; db.server_ids = [];
    }
    const ids = new Set(data.customers.map(c => c.id));
    db.customers = data.customers.concat(db.customers.filter(c => !ids.has(c.id) && !db.server_ids.includes(c.id)));
    db.server_ids = [...ids];
    SERVER_TABLES.forEach(t => { db[t] = data[t]; });
    save();
  }
  function clearSnapshot() {
    if (!db.server_bookings) return;
    SERVER_TABLES.forEach(t => { db[t] = []; });
    db.customers = db.customers.filter(c => !db.server_ids.includes(c.id));
    db.server_ids = []; save();
  }

  window.GGDemo = { reset, setTable, setDesk, setSnapshot, clearSnapshot };
  window.supabase = { createClient: () => ({ from: query, rpc, auth, storage }) };
})();
