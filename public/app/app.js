// =====================================================================
// GOLDEN GROVE FRONT DESK — aplikasi web HP
// Papan harian · input booking · tiket · invoice · pembayaran
// Data: Supabase (patch 5–8). Umum: lihat jadwal saja. Staf: kode 6 angka → sesi 12 jam.
// =====================================================================
(() => {
  'use strict';
  const $ = s => document.querySelector(s);
  const $$ = s => [...document.querySelectorAll(s)];
  const R = window.GGRender;
  const rp = R.rp;
  const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pad = n => String(n).padStart(2, '0');
  const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
  const today = () => ymd(new Date());
  const addDays = (s, n) => { const [y, m, d] = s.split('-').map(Number); return ymd(new Date(y, m - 1, d + n)); };
  const toMin = t => { const [h, m] = String(t).split(':').map(Number); return h * 60 + m; };
  const toHM = m => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;
  const hm = R.hm;
  const PAY = { lunas: 'Lunas', dp: 'DP', belum_bayar: 'Belum bayar', batal: 'Batal' };
  const STAT = { scheduled: 'Terjadwal', done: 'Selesai', no_show: 'Tidak hadir', cancelled: 'Batal', rescheduled: 'Dijadwal ulang' };
  const DAY0 = 7 * 60, DAY1 = 22 * 60;

  // ---------------------------------------------------------------- koneksi
  let cfg = Object.assign({}, window.GG_CONFIG || {});
  try { if (!cfg.SUPABASE_URL) Object.assign(cfg, JSON.parse(localStorage.getItem('gg_cfg') || '{}')); } catch (e) { }
  let sb = null;
  const ref = { classes: [], courts: [], staff: [], reasons: [], settings: {} };
  const st = { date: today(), mode: 'grid', showCancel: false, board: null, boardCache: {}, bill: { f: 'open', q: '' } };

  function connect() { sb = window.supabase.createClient(cfg.SUPABASE_URL, cfg.SUPABASE_ANON_KEY, { auth: { persistSession: true, autoRefreshToken: true, detectSessionInUrl: false, storageKey: 'gg-staf' } }); }

  // ---------------------------------------------------------------- util UI
  let toastT;
  function toast(msg, err) {
    const t = $('#toast'); t.textContent = msg; t.className = 'toast on' + (err ? ' err' : '');
    clearTimeout(toastT); toastT = setTimeout(() => t.className = 'toast', err ? 4800 : 2600);
  }
  function errMsg(e) {
    const m = (e && (e.message || e.error_description || e.details)) || String(e);
    if (/Failed to fetch|NetworkError/i.test(m)) return 'Tidak tersambung ke server. Cek internet.';
    if (/JWT|expired/i.test(m)) return 'Sesi login habis. Silakan masuk lagi.';
    return m;
  }
  async function call(promise) {
    const { data, error } = await promise;
    if (error) throw error;
    return data;
  }
  async function busy(btn, fn) {
    if (btn.disabled) return;
    const html = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spin"></span>';
    try { return await fn(); } catch (e) { toast(errMsg(e), true); } finally { btn.disabled = false; btn.innerHTML = html; }
  }
  function openSheet(html, onMount) {
    // elemen baru tiap kali, supaya pendengar klik dari sheet sebelumnya tidak ikut terpanggil
    const old = $('#sheetBody'), body = old.cloneNode(false); old.replaceWith(body);
    body.innerHTML = html; $('#sheet').classList.add('on'); $('#scrim').classList.add('on');
    $('#sheet').scrollTop = 0; if (onMount) onMount(body);
  }
  function closeSheet() { $('#sheet').classList.remove('on'); $('#scrim').classList.remove('on'); }
  $('#scrim').addEventListener('click', closeSheet);
  function confirmSheet(title, text, okLabel, danger) {
    return new Promise(res => {
      openSheet(`<h2>${esc(title)}</h2><p class="sub">${esc(text)}</p><div class="grid2"><button class="btn ghost" data-a="no">Kembali</button><button class="btn ${danger ? 'terra' : ''}" data-a="ok">${esc(okLabel)}</button></div>`,
        b => b.addEventListener('click', e => { const a = e.target.closest('[data-a]'); if (!a) return; closeSheet(); res(a.dataset.a === 'ok'); }));
    });
  }
  const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
  const waLink = (phone, text) => `https://wa.me/${phone ? String(phone).replace(/\D/g, '') : ''}?text=${encodeURIComponent(text || '')}`;
  function openWa(phone, text) { const u = waLink(phone, text); const w = window.open(u, '_blank'); if (!w) location.href = u; }
  async function shareFile(blob, name, text) {
    const file = new File([blob], name, { type: blob.type });
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try { await navigator.share({ files: [file], text }); return; } catch (e) { if (e.name === 'AbortError') return; }
    }
    downloadBlob(blob, name);
  }
  function downloadBlob(blob, name) {
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
    document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
  }
  const canvasBlob = (c, type = 'image/png', q) => new Promise(r => c.toBlob(r, type, q));
  const safeName = s => String(s).replace(/[^\w.-]+/g, '-');
  function setTitle(t, sub) { $('#title').innerHTML = `<span>${esc(t)}</span><small>${esc(sub || 'Golden Grove Padel')}</small>`; }
  function dateLabel(s) { return R.dLong(s); }
  function relLabel(s) {
    const t = today(); if (s === t) return 'Hari ini'; if (s === addDays(t, 1)) return 'Besok'; if (s === addDays(t, -1)) return 'Kemarin';
    const [y, m, d] = s.split('-').map(Number), [y2, m2, d2] = t.split('-').map(Number);
    const diff = Math.round((new Date(y, m - 1, d) - new Date(y2, m2 - 1, d2)) / 864e5);
    return diff > 0 ? `${diff} hari lagi` : `${-diff} hari lalu`;
  }

  // ---------------------------------------------------------------- koneksi (tanpa login)
  function showSetup() {
    $('#setup').classList.remove('hidden');
    $('#setupForm').addEventListener('submit', e => {
      e.preventDefault();
      cfg.SUPABASE_URL = $('#cfgUrl').value.trim().replace(/\/+$/, ''); cfg.SUPABASE_ANON_KEY = $('#cfgKey').value.trim();
      if (!/^https?:\/\//.test(cfg.SUPABASE_URL) || !cfg.SUPABASE_ANON_KEY) return toast('Isi Project URL dan anon key dari Supabase', true);
      try { localStorage.setItem('gg_cfg', JSON.stringify({ SUPABASE_URL: cfg.SUPABASE_URL, SUPABASE_ANON_KEY: cfg.SUPABASE_ANON_KEY })); } catch (e2) { }
      location.reload();
    });
  }
  async function loadRef() {
    const [cls, cts, stf, rsn, set, prc, pln] = await Promise.all([
      call(sb.from('class_types').select('id,name,category,max_participants,default_duration_min,uses_coach,price_basis,is_active,allow_coach_flat_price,court_included').eq('is_active', true).order('name')),
      call(sb.from('courts').select('id,name,color,sort_order').eq('is_active', true).order('sort_order', { ascending: true, nullsFirst: false }).order('name')),
      call(sb.from('staff').select('id,name,role,is_active,flat_session_price').eq('is_active', true).order('name')),
      call(sb.from('discount_reasons').select('id,name').order('name')),
      call(sb.from('business_settings').select('key,value')),
      call(sb.from('class_prices').select('class_type_id,coach_id,price_per_participant,valid_from,valid_to')),
      call(sb.from('academy_plans').select('id,name,sessions_per_month,standard_price,duration_months,is_active').eq('is_active', true).order('standard_price'))
    ]);
    const ord = { coaching: 0, academy: 1, rental: 2 };
    ref.classes = cls.sort((a, b) => ord[a.category] - ord[b.category] || a.max_participants - b.max_participants || a.name.localeCompare(b.name));
    ref.courts = cts; ref.staff = stf; ref.reasons = rsn; ref.prices = prc; ref.plans = pln;
    ref.settings = Object.fromEntries(set.map(r => [r.key, r.value]));
  }

  // ---------------------------------------------------------------- staf (admin & front office)
  // Kode 6 angka membuka sesi staf 12 jam di HP ini: login anonim Supabase + fn_desk_login.
  // Tanpa sesi staf, database hanya memberi jadwal (fn_public_board), tanpa uang dan nomor WA.
  const ROLE = { admin: 'Admin', finance: 'Finance', front_office: 'Front office', owner: 'Owner', manager: 'Manajer' };
  let desk = null;
  const isFull = () => !!desk && desk.role !== 'front_office';
  function setDesk(d) { desk = d && !d.error && d.name ? d : null; document.body.classList.toggle('public', !desk); buildNav(); buildSide(); }
  // menu bawah: front office = Schedule & Booking saja; admin / finance = semua
  const NAVI = {
    home: ['Beranda', '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
    papan: ['Schedule', '<rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 9h18M8 2v4M16 2v4"/>'],
    booking: ['Booking', '<path d="M12 5v14M5 12h14"/>'],
    tagihan: ['Tagihan', '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>'],
    laporan: ['Laporan', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>']
  };
  function buildNav() {
    const n = $('#nav'); if (!n) return;
    const keys = isFull() ? ['home', 'papan', 'booking', 'tagihan', 'laporan'] : ['home', 'papan', 'booking'];
    n.style.setProperty('--n', keys.length);
    n.innerHTML = keys.map(k => `<a href="#/${k}" data-v="${k}" class="${k === 'booking' ? 'plus' : ''}">${k === 'booking' ? `<span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">${NAVI[k][1]}</svg></span>` : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">${NAVI[k][1]}</svg>`}${NAVI[k][0]}</a>`).join('');
  }
  // ---------------------------------------------------------------- desktop (≥1100px): sidebar, jam, menu profil
  const wide = matchMedia('(min-width:768px)');
  const SIDE = [
    ['', [['home', 'Beranda', 'home']]],
    ['Operasional', [['papan', 'Schedule', 'cal'], ['booking', 'Booking baru', 'plus'], ['sesi', 'Sesi', 'list'], ['tagihan', 'Tagihan', 'bill'], ['customer', 'Customer', 'user'], ['komunitas', 'Komunitas', 'user'], ['bukti', 'Bukti transfer', 'scan'], ['pengingat', 'Reminder', 'bell']]],
    ['Program', [['berulang', 'Booking berulang', 'rep'], ['academy', 'Paket Academy', 'star'], ['shift', 'Shift ball boy', 'ball']]],
    ['Laporan & data', [['laporan', 'Laporan', 'chart'], ['pesan', 'Template pesan', 'chat'], ['data', 'Data usaha', 'gear']]]
  ];
  const svgIco = d => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">${d}</svg>`;
  const sideIcon = k => ({ home: () => svgIco(NAVI.home[1]), plus: () => svgIco(NAVI.booking[1]), bill: () => svgIco(NAVI.tagihan[1]), chart: () => svgIco(NAVI.laporan[1]) }[k] || (() => IC[k] || ''))();
  function markSide() { const v = location.hash.replace(/^#\/?/, '').split('/')[0] || 'home'; $$('#sideNav a').forEach(a => a.classList.toggle('on', a.dataset.v === v)); }
  function buildSide() {
    const nav = $('#sideNav'); if (!nav) return;
    const allowed = k => isFull() || ['home', 'papan', 'booking'].includes(k);
    nav.innerHTML = SIDE.map(([title, items]) => {
      const list = items.filter(i => allowed(i[0]));
      return list.length ? (title ? `<h4>${title}</h4>` : '') + list.map(([k, label, ico]) => `<a href="#/${k}" data-v="${k}" title="${label}">${sideIcon(ico)}<span>${label}</span></a>`).join('') : '';
    }).join('');
    markSide();
    $('#topSearch').classList.toggle('hidden', !isFull()); $('#notif').classList.toggle('hidden', !isFull());
    if (isFull() && wide.matches) loadNotif();
    $('#who').innerHTML = desk ? `<summary><i>${esc(desk.name.slice(0, 2).toUpperCase())}</i><span>Selamat datang<b>${esc(desk.name)}</b></span></summary>
      <div class="drop"><a href="#" data-lock>Kunci mode staf · ${esc(ROLE[desk.role] || desk.role)}</a></div>` : '';
  }
  document.addEventListener('click', e => ['#who', '#notif'].forEach(k => { const w = $(k); if (w.open && (!w.contains(e.target) || e.target.closest('a'))) w.open = false; }));
  // lonceng: ringkasan yang perlu ditindaklanjuti hari ini (angka diambil dari papan hari ini dan kotak masuk bukti)
  async function loadNotif() {
    try {
      const [b, inbox] = await Promise.all([getBoard(today()), sb.rpc('fn_inbox_count').then(r => r.data || 0, () => 0)]);
      const live = b.sessions.filter(s => ['scheduled', 'done'].includes(s.status));
      const items = [
        [inbox, 'bukti', 'bukti transfer menunggu dibaca'],
        [live.filter(s => Number(s.outstanding) > 0).length, 'tagihan', 'sesi hari ini belum lunas'],
        [live.filter(s => s.needs_ballboy && !s.ballboy).length, 'shift', 'sesi hari ini butuh ball boy']
      ].filter(i => i[0] > 0);
      $('#notifList').innerHTML = items.length ? items.map(([n, to, label]) => `<a href="#/${to}"><b>${n}</b> ${label}</a>`).join('') : '<p>Tidak ada yang perlu ditindaklanjuti.</p>';
      const c = $('#bellCount'); c.textContent = items.length; c.classList.toggle('hidden', !items.length);
    } catch (e) { $('#notifList').innerHTML = `<p>${esc(errMsg(e))}</p>`; }
  }
  $('#notif').addEventListener('toggle', () => { if ($('#notif').open) loadNotif(); });
  $('#toTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' }));
  window.addEventListener('scroll', () => $('#toTop').classList.toggle('hidden', window.scrollY < 240), { passive: true });
  function tickClock() {
    if (!wide.matches) return;
    const n = new Date();
    $('#clock').innerHTML = [n.getHours(), n.getMinutes(), n.getSeconds()].map(v => [...pad(v)].map(c => `<b>${c}</b>`).join('')).join('<s>:</s>');
  }
  setInterval(tickClock, 1000);
  wide.addEventListener('change', () => { tickClock(); route(); });

  // tema terang / gelap (disimpan di HP ini)
  function applyTheme(t) {
    document.documentElement.dataset.theme = t;
    const m = document.querySelector('meta[name=theme-color]'); if (m) m.content = t === 'dark' ? '#0d1310' : '#f5f3ec';
    const sw = $('#sideTheme'); if (sw) sw.checked = t === 'dark';
  }
  applyTheme(document.documentElement.dataset.theme || 'light');
  $('#themeBtn').addEventListener('click', () => {
    const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('gg-theme', t); } catch (e) { }
    applyTheme(t); $('#themeAuto').checked = false;
  });
  // "Otomatis": tema mengikuti sistem selama tidak ada pilihan tersimpan.
  const dark = matchMedia('(prefers-color-scheme: dark)');
  const savedTheme = () => { try { return localStorage.getItem('gg-theme'); } catch (e) { return null; } };
  $('#sideTheme').addEventListener('change', () => $('#themeBtn').click());
  // Sidebar bisa diciutkan menjadi deretan ikon; pilihan disimpan di perangkat ini.
  const fold = on => {
    document.body.classList.toggle('rail', on);
    $('#sideFold').setAttribute('aria-label', on ? 'Perluas menu' : 'Ciutkan menu'); $('#sideFold').setAttribute('aria-expanded', String(!on));
  };
  $('#sideFold').addEventListener('click', () => { const on = !document.body.classList.contains('rail'); try { localStorage.setItem('gg-rail', on ? '1' : '0'); } catch (e) { } fold(on); });
  // tanpa pilihan tersimpan: tablet (di bawah 1100 px) mulai ciut, desktop mulai penuh
  const railDefault = () => { let v = null; try { v = localStorage.getItem('gg-rail'); } catch (e) { } fold(v === '1' || (v !== '0' && innerWidth < 1100)); };
  railDefault();
  matchMedia('(max-width:1099px)').addEventListener('change', railDefault);
  $('#themeAuto').checked = !savedTheme();
  $('#themeAuto').addEventListener('change', e => {
    try { e.target.checked ? localStorage.removeItem('gg-theme') : localStorage.setItem('gg-theme', document.documentElement.dataset.theme); } catch (err) { }
    if (e.target.checked) applyTheme(dark.matches ? 'dark' : 'light');
  });
  dark.addEventListener('change', () => { if (!savedTheme()) applyTheme(dark.matches ? 'dark' : 'light'); });
  tickClock();
  async function deskCheck() {
    const { data } = await sb.auth.getSession();
    if (!data || !data.session) return setDesk(null);
    try { setDesk(await call(sb.rpc('fn_desk_auth', { p_code: null }))); } catch (e) { setDesk(null); }
  }
  async function loadStaffRef() {
    const t = await call(sb.from('message_templates').select('key,description,body,sort_order'));
    ref.tpl = Object.fromEntries(t.map(x => [x.key, x]));
    try { const ph = await call(sb.rpc('fn_staff_contacts')); ph.forEach(p => { const x = ref.staff.find(y => y.id === p.id); if (x) x.phone = p.phone; }); } catch (e) { }
  }
  async function deskLogin(code) {
    const s0 = await sb.auth.getSession();
    if (!s0.data.session) {
      const r = await sb.auth.signInAnonymously();
      if (r.error) throw new Error(/anonymous/i.test(r.error.message) ? 'Login anonim belum aktif di Supabase. Aktifkan "Allow anonymous sign-ins" (lihat panduan).' : r.error.message);
    }
    const r = await call(sb.rpc('fn_desk_login', { p_code: code }));
    if (r.error) return r;
    setDesk(r); st.boardCache = {}; await loadRef(); await loadStaffRef(); return r;
  }
  async function deskLogout() {
    try { await sb.rpc('fn_desk_logout'); } catch (e) { }
    try { await sb.auth.signOut(); } catch (e) { }
    setDesk(null); st.boardCache = {}; st.board = null;
  }
  function pinPad(el, title, sub, onOk) {
    let code = '';
    el.innerHTML = `<div class="lock"><img src="img/logo-mark.png" alt=""><h2>${esc(title)}</h2><p>${esc(sub)}</p>
      <div class="pin"></div><div class="pinerr"></div>
      <div class="keys">${[1, 2, 3, 4, 5, 6, 7, 8, 9].map(n => `<button type="button" data-k="${n}">${n}</button>`).join('')}<button type="button" class="k2" data-k="del">Hapus</button><button type="button" data-k="0">0</button><button type="button" class="k2" data-k="ok">Buka</button></div></div>`;
    const dots = () => { el.querySelector('.pin').innerHTML = Array.from({ length: 6 }, (_, i) => `<i class="${i < code.length ? 'f' : ''}"></i>`).join(''); };
    const err = m => { el.querySelector('.pinerr').textContent = m || ''; };
    let sending = false;
    const submit = async () => {
      if (code.length !== 6) return err('Kode 6 angka');
      if (sending) return; sending = true; err('…');
      try {
        const r = await deskLogin(code);
        if (r.error) { err(r.error); code = ''; dots(); return; }
        err(''); onOk(r);
      } catch (e) { err(errMsg(e)); code = ''; dots(); } finally { sending = false; }
    };
    el.onclick = e => {
      const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k;
      if (k === 'del') code = code.slice(0, -1); else if (k === 'ok') return submit(); else if (code.length < 6) code += k;
      dots(); if (code.length === 6) submit();
    };
    dots();
  }
  // halaman input: tampilkan papan angka bila sesi staf belum ada
  function gate(lockSel, formSel, title, sub, render) {
    const lock = $(lockSel), form = $(formSel);
    if (!desk) {
      form.classList.add('hidden'); lock.classList.remove('hidden'); $('#quoteBar').classList.add('hidden');
      pinPad(lock, title, sub, () => gate(lockSel, formSel, title, sub, render)); return false;
    }
    lock.classList.add('hidden'); lock.innerHTML = ''; form.classList.remove('hidden'); render(desk); return true;
  }
  function needCode(why) {
    if (desk) return Promise.resolve(null);
    return new Promise(res => openSheet('<div id="pinBox"></div>', () => pinPad($('#pinBox'), 'Kode staf', why, () => { closeSheet(); res(null); })));
  }
  async function rpcCoded(fn, args) {
    const r = await call(sb.rpc(fn, args));
    if (r && r.error) { if (/Sesi staf|Kode salah|Terlalu banyak/.test(r.error)) setDesk(null); throw new Error(r.error); }
    return r;
  }
  const staffBar = d => `<span>Input oleh <b>${esc(d.name)}</b> · ${esc(ROLE[d.role] || d.role)}</span>`;
  document.addEventListener('click', e => {
    if (!e.target.closest('[data-lock]')) return;
    e.preventDefault();
    deskLogout().then(() => { toast('Mode staf dikunci'); location.hash = '#/home'; route(); });
  });
  const logMsg = (kind, o) => { if (desk && o.customer_id) sb.from('reminder_log').insert(Object.assign({ kind, channel: 'whatsapp' }, o)).then(() => { }, () => { }); };

  // ---------------------------------------------------------------- router
  // Link umum: /  → beranda & jadwal.   Link staf: /#/staf → papan kode.
  const PUBLIC = ['home', 'papan', 'staf', 'reservasi'];
  const FULL_ONLY = ['laporan', 'berulang', 'academy', 'shift', 'pengingat', 'pesan', 'data', 'tagihan', 'invoice', 'sesi', 'customer', 'bukti', 'komunitas', 'online'];
  const SUBPAGES = ['tiket', 'invoice', 'berulang', 'academy', 'shift', 'pengingat', 'pesan', 'data', 'bukti', 'staf', 'sesi', 'customer', 'komunitas', 'reservasi', 'online'];
  const TITLES = {
    reservasi: ['Booking online', 'Golden Grove Society'], online: ['Booking online', 'Pesanan dari pelanggan'],
    tagihan: ['Tagihan', 'Invoice & pembayaran'], laporan: ['Laporan', 'Pemasukan, coaching, ball boy'], berulang: ['Booking berulang', 'Jadwal tetap tiap minggu'],
    academy: ['Paket Academy', 'Murid aktif & sisa sesi'], shift: ['Shift ball boy', 'Jadwal mingguan'], pengingat: ['Reminder', 'Customer, grup coach & ball boy'],
    pesan: ['Template pesan', 'WhatsApp ke customer'], data: ['Data usaha', 'Rekening, alamat, catatan'], bukti: ['Bukti transfer', 'Kotak masuk & baca otomatis'],
    staf: ['Masuk staf', 'Admin & front office'], sesi: ['Sesi', 'Terjadwal, selesai, batal'], customer: ['Customer', 'Sisa tagihan, deposit, paket'], komunitas: ['Komunitas', 'Keaktifan pemain']
  };
  let afterLogin = null;
  // Riwayat halaman di sesi ini, untuk tahu arah pindah: maju (masuk dari kanan) atau kembali (dari kiri).
  const navStack = [];
  let loadTimer;
  function pageChange(h) {
    const n = navStack.length, dir = h === navStack[n - 1] ? '' : h === navStack[n - 2] ? 'back' : 'fwd';
    if (dir === 'back') navStack.pop(); else if (dir) navStack.push(h);
    if (!dir) return; // muat ulang halaman yang sama: tanpa efek
    document.body.dataset.nav = n ? dir : '';
    clearTimeout(loadTimer);
    const load = n > 0 && wide.matches; // loader hanya tablet dan desktop
    document.body.classList.toggle('loading', load);
    if (load) loadTimer = setTimeout(() => document.body.classList.remove('loading'), 800);
  }
  function route() {
    if (desk && desk.expires_at && new Date(desk.expires_at) < new Date()) setDesk(null);
    const h = location.hash.replace(/^#\/?/, '') || 'home';
    const [v, id, ...rest] = h.split('/');
    if (!desk && !PUBLIC.includes(v)) { afterLogin = '#/' + h; location.replace('#/staf'); return; }
    if (desk && !isFull() && FULL_ONLY.includes(v)) { toast('Front office hanya bisa membuka Schedule dan Booking'); location.replace('#/home'); return; }
    $$('.view').forEach(x => x.classList.remove('on'));
    void document.body.offsetWidth; // agar animasi masuk berulang saat tampilan yang sama dipakai lagi
    pageChange(h);
    st.after = null;
    $$('.nav a').forEach(a => a.classList.toggle('on', a.dataset.v === v || (a.dataset.v === 'home' && ['berulang', 'academy', 'shift', 'pengingat', 'pesan', 'data', 'bukti', 'sesi', 'customer', 'komunitas', 'online'].includes(v))));
    const sub = SUBPAGES.includes(v) || (!desk && v === 'papan');
    $('#backBtn').classList.toggle('hidden', !sub);
    $('.hmark').classList.toggle('hidden', sub);
    markSide();
    document.body.dataset.route = v;
    $('#quoteBar').classList.add('hidden');
    closeSheet();
    window.scrollTo(0, 0);
    const show = (sec, key) => { $('#v-' + sec).classList.add('on'); if (TITLES[key || sec]) setTitle(...TITLES[key || sec]); };
    if (v === 'staf') {
      if (desk) { const to = afterLogin || '#/home'; afterLogin = null; location.replace(to); return; }
      show('staf'); pinPad($('#stafPin'), 'Masuk staf', 'Kode 6 angka milik admin atau front office.', () => { const to = afterLogin || '#/home'; afterLogin = null; location.hash = to; });
    }
    else if (v === 'reservasi') { show('reservasi'); window.GGReserve.show($('#v-reservasi'), [id, ...rest]); }
    else if (v === 'online') { show('online'); window.GGReserve.desk($('#v-online'), confirmSheet, toast); }
    else if (v === 'booking') { $('#v-booking').classList.add('on'); setTitle('Booking baru', 'Admin & front office'); bkShow(); }
    else if (v === 'tiket' && id) { $('#v-doc').classList.add('on'); setTitle('Tiket', 'Bagikan ke customer'); showTicket(id); }
    else if (v === 'invoice' && id) { $('#v-doc').classList.add('on'); setTitle('Invoice', ''); showInvoice(id); }
    else if (v === 'tagihan') { show('tagihan'); loadBills(); }
    else if (v === 'laporan') { show('laporan'); repShow(); }
    else if (v === 'berulang' && id === 'baru') { $('#v-berulang-baru').classList.add('on'); setTitle('Booking berulang baru', 'Jadwal tetap tiap minggu'); rcShow(); }
    else if (v === 'berulang') { show('berulang'); loadRecurring(); }
    else if (v === 'academy' && id === 'baru') { $('#v-academy-baru').classList.add('on'); setTitle('Daftar paket Academy', 'Murid, paket, jadwal batch'); acShow(); }
    else if (v === 'academy') { show('academy'); loadEnrollments(); }
    else if (v === 'shift') { show('shift'); loadShifts(); }
    else if (v === 'pengingat') { show('pengingat'); remShow(); }
    else if (v === 'pesan') { show('pesan'); msgShow(); }
    else if (v === 'data') { show('data'); dataShow(); }
    else if (v === 'bukti') { show('bukti'); buktiShow(); }
    else if (v === 'sesi') { show('sesi'); sesShow(); }
    else if (v === 'customer' && id) { show('customer'); custDetail(id); }
    else if (v === 'customer') { show('customer'); custShow(); }
    else if (v === 'komunitas') { show('komunitas'); comShow(); }
    else if (v === 'papan') { $('#v-papan').classList.add('on'); setTitle('Daily Schedule', 'Golden Grove Padel'); loadBoard(); }
    else { $('#v-home').classList.add('on'); setTitle(wide.matches && desk ? 'Beranda' : 'Golden Grove', desk ? 'Padel · ' + (ROLE[desk.role] || desk.role) : 'Padel · Malang'); renderHome(); }
  }
  window.addEventListener('hashchange', route);
  $('#backBtn').addEventListener('click', () => history.length > 1 ? history.back() : (location.hash = '#/home'));
  $('#refreshBtn').addEventListener('click', () => { st.boardCache = {}; loadRef().then(() => desk && loadStaffRef()).then(route).catch(e => toast(errMsg(e), true)); });

  // ---------------------------------------------------------------- isian customer (nama → WA)
  const normPhone = p => { let d = String(p || '').replace(/\D/g, ''); if (d.startsWith('0')) d = '62' + d.slice(1); else if (d.startsWith('8')) d = '62' + d; return d; };
  const CUST_COLS = 'id,full_name,phone,code,pricing_scheme';
  function custBox(el, opts = {}) {
    el.innerHTML = `<label class="field"><span>${esc(opts.nameLabel || 'Nama peserta')}</span><input class="inp" data-r="name" placeholder="Nama" autocapitalize="words" autocomplete="off"></label>
      <div class="cust-results hidden" data-r="nhits"></div>
      <label class="field"><span>No. WhatsApp</span><input class="inp" data-r="phone" type="tel" inputmode="tel" placeholder="08xx xxxx xxxx" autocomplete="off"></label>
      <div class="cust-results hidden" data-r="phits"></div><div class="cstate" data-r="state"></div>`;
    const q = s => el.querySelector(`[data-r="${s}"]`);
    const C = { customer: null, hits: [], rows: [] };
    const state = () => {
      const nm = q('name').value.trim(), ph = normPhone(q('phone').value);
      q('state').innerHTML = C.customer ? `<b>Terdaftar</b> · ${esc(C.customer.code || '')}${C.customer.phone ? '' : ' · nomor WA disimpan saat input'}`
        : nm ? `Customer baru <b style="color:var(--ink)">${esc(nm)}</b> dibuat saat disimpan${ph.length >= 10 ? '' : '. Isi nomor WA bila ada.'}` : '';
    };
    const pick = c => {
      C.customer = c; q('name').value = c.full_name;
      if (c.phone) q('phone').value = '0' + c.phone.replace(/^62/, '');
      q('nhits').classList.add('hidden'); q('phits').classList.add('hidden'); state(); opts.onPick && opts.onPick(c);
    };
    const unpick = () => { if (C.customer) { C.customer = null; opts.onPick && opts.onPick(null); } };
    q('name').addEventListener('input', () => { if (C.customer && q('name').value.trim() !== C.customer.full_name) unpick(); state(); nameSearch(); });
    const nameSearch = debounce(async () => {
      const t = q('name').value.trim().replace(/[,()%*]/g, ' ').trim(), box = q('nhits');
      if (C.customer || t.length < 2) return box.classList.add('hidden');
      try {
        C.rows = await call(sb.from('customers').select(CUST_COLS).eq('is_active', true).ilike('full_name', `*${t}*`).order('full_name').limit(6));
        if (!C.rows.length) return box.classList.add('hidden');
        box.innerHTML = `<div class="ttl">Sudah terdaftar? Ketuk untuk memakai</div>` + C.rows.map(r => `<button type="button" data-id="${r.id}"><span>${esc(r.full_name)}</span><small>${esc(r.code || '')}${r.phone ? ' · 0' + esc(r.phone.replace(/^62/, '')) : ''}</small></button>`).join('');
        box.classList.remove('hidden');
      } catch (e) { }
    }, 280);
    q('nhits').addEventListener('click', e => { const b = e.target.closest('[data-id]'); if (b) pick(C.rows.find(r => r.id === b.dataset.id)); });
    q('phone').addEventListener('input', debounce(async () => {
      const p = normPhone(q('phone').value), box = q('phits'); box.classList.add('hidden');
      if (p.length < 10) return state();
      try { C.hits = await call(sb.from('customers').select(CUST_COLS).eq('phone', p).eq('is_active', true).order('full_name').limit(8)); } catch (e) { C.hits = []; }
      if (C.customer && C.customer.phone && C.customer.phone !== p) unpick();
      if (C.customer && C.hits.some(h => h.id === C.customer.id)) return state();
      const nm = q('name').value.trim().toLowerCase();
      const same = C.hits.find(h => h.full_name.toLowerCase() === nm);
      if (same) return pick(same);
      if (C.hits.length === 1 && !nm) return pick(C.hits[0]);
      if (C.hits.length) {
        box.innerHTML = `<div class="ttl">Nomor ini terdaftar atas nama:</div>` + C.hits.map(h => `<button type="button" data-id="${h.id}"><span>${esc(h.full_name)}</span><small>${esc(h.code || '')} · pakai</small></button>`).join('')
          + (nm ? `<button type="button" data-new="1"><span style="color:var(--green);font-weight:700">Bukan, ${esc(q('name').value.trim())} customer baru</span></button>` : '');
        box.classList.remove('hidden');
      }
      state();
    }, 380));
    q('phits').addEventListener('click', e => {
      const b = e.target.closest('button'); if (!b) return;
      if (b.dataset.new) { q('phits').classList.add('hidden'); return state(); }
      pick(C.hits.find(h => h.id === b.dataset.id));
    });
    return {
      get: () => C.customer ? { customer_id: C.customer.id, phone: q('phone').value.trim() || null } : { customer_name: q('name').value.trim(), phone: q('phone').value.trim() || null },
      customer: () => C.customer,
      name: () => (C.customer ? C.customer.full_name : q('name').value.trim()),
      ok: () => !!(C.customer || q('name').value.trim()),
      reset: () => { C.customer = null; q('name').value = ''; q('phone').value = ''; q('nhits').classList.add('hidden'); q('phits').classList.add('hidden'); state(); },
      set: c => pick(c)
    };
  }

  // ---------------------------------------------------------------- pilihan bersama
  const short = n => n.replace(' (1-on-1)', '').replace(' (Duo)', '').replace(' / Clinic (1:4)', '').replace(' (Tanpa Coaching)', '');
  const kRp = n => n >= 1e6 ? (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' jt' : Math.round(n / 1000) + 'rb';
  const isSize = c => c.category === 'coaching' && c.price_basis === 'per_person_hour';
  const SIZE = { 1: 'Private', 2: 'Semi-Private', 3: 'Trio', 4: 'Grup' };
  function classLabel(c) { return isSize(c) ? `${SIZE[c.max_participants] || short(c.name)} · ${c.max_participants} orang` : c.name; }
  function classOptions(sel, filter) {
    const groups = [['coaching', 'Coaching'], ['academy', 'Academy'], ['rental', 'Sewa court']];
    return `<option value="">Pilih jenis kelas</option>` + groups.map(([k, l]) => {
      const list = ref.classes.filter(c => c.category === k && (!filter || filter(c)));
      return list.length ? `<optgroup label="${l}">${list.map(c => `<option value="${c.id}" ${c.id === sel ? 'selected' : ''}>${esc(classLabel(c))}</option>`).join('')}</optgroup>` : '';
    }).join('');
  }
  function timeOptions(from, to, sel) {
    let o = ''; for (let m = from; m <= to; m += 30) o += `<option value="${toHM(m)}" ${toHM(m) === sel ? 'selected' : ''}>${hm(toHM(m))}</option>`; return o;
  }
  function priceFor(c, coachId, date) {
    if (!c || c.category !== 'coaching') return null;
    const coach = ref.staff.find(x => x.id === coachId);
    if (coach && coach.flat_session_price && c.allow_coach_flat_price) return { v: Number(coach.flat_session_price), u: '/sesi' };
    const rows = ref.prices.filter(p => p.class_type_id === c.id && (!p.coach_id || p.coach_id === coachId) && p.valid_from <= date && (!p.valid_to || p.valid_to >= date))
      .sort((a, b) => (a.coach_id ? 0 : 1) - (b.coach_id ? 0 : 1) || b.valid_from.localeCompare(a.valid_from));
    if (!rows.length) return null;
    const u = { per_person_hour: '/orang/jam', per_person_session: '/orang', per_capacity_session: '/orang', flat_hour: '/jam', flat_session: '/sesi' }[c.price_basis] || '';
    return { v: Number(rows[0].price_per_participant), u };
  }
  function coachOptions(c, sel, date, busy = {}) {
    const coaches = ref.staff.filter(x => ['head_coach', 'coach', 'gym_coach'].includes(x.role));
    return `<option value="">Pilih coach</option>` + coaches.map(x => {
      const p = priceFor(c, x.id, date), bz = busy[x.id];
      return `<option value="${x.id}" ${x.id === sel ? 'selected' : ''}>${esc(x.name.replace('Coach ', ''))}${p ? ` · Rp ${kRp(p.v)}${p.u}` : ''}${bz ? ` · sibuk ${hm(bz.start)}–${hm(bz.end)}` : ''}</option>`;
    }).join('');
  }
  // =================================================================== PAPAN
  async function getBoard(date, fresh) {
    if (!fresh && st.boardCache[date] && Date.now() - st.boardCache[date].t < 20000) return st.boardCache[date].d;
    const d = await call(desk ? sb.rpc('fn_day_board', { p_date: date }) : sb.rpc('fn_public_board', { p_date: date }));
    // urutan & warna court mengikuti data court (Green 1, Green 2, Terra 1, Terra 2)
    const ids = (d.courts || []).map(x => x.id); if (ref.courts.length) d.courts = ids.length ? ref.courts.filter(c => ids.includes(c.id)) : ref.courts;
    d.date = date; st.boardCache[date] = { t: Date.now(), d }; return d;
  }
  async function loadBoard(fresh) {
    st.view = st.view || 'day';
    $('#v-papan').classList.toggle('rng', st.view !== 'day');
    $('#dToday').textContent = st.view === 'week' ? 'Minggu ini' : st.view === 'month' ? 'Bulan ini' : 'Hari ini';
    if (st.view !== 'day') return loadRange(fresh);
    { const d = R.dLong(st.date).split(' '); if (d[2]) d[2] = d[2].slice(0, 3); $('#dLabel').textContent = d.join(' '); } $('#dRel').textContent = relLabel(st.date); $('#dPick').value = st.date;
    if (!st.board || st.board.date !== st.date) $('#boardWrap').innerHTML = '<div class="empty"><span class="spin"></span></div>';
    stickyVars();
    const newDate = !st.board || st.board.date !== st.date;
    try {
      st.board = await getBoard(st.date, fresh); drawBoard();
      // tanggal baru: gulir ke sesi pertama (atau jam sekarang untuk hari ini)
      if (newDate && st.mode === 'grid') {
        const live = st.board.sessions.filter(visible).map(s => toMin(s.start));
        let m = live.length ? Math.min(...live) : null;
        if (st.date === today()) { const n = new Date(); m = n.getHours() * 60 - 60; }
        const board = $('.board');
        if (board && m != null && m > DAY0 + 60) {
          const hh = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--hh')) || 56;
          window.scrollTo({ top: Math.max(0, board.offsetTop + (m - DAY0) / 60 * hh - (parseFloat(document.documentElement.style.getPropertyValue('--stick')) || 128) - 50) });
        } else window.scrollTo({ top: 0 });
      }
    } catch (e) { $('#boardWrap').innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  // ---------------------------------------------------------------- tampilan mingguan & bulanan
  const coachIni = n => (String(n || '').replace(/^coach\s+/i, '').trim()[0] || '').toUpperCase();
  const BLN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  async function loadRange(fresh) {
    const isW = st.view === 'week', [y, m] = st.date.split('-').map(Number);
    const from = isW ? monday(st.date) : ymd(new Date(y, m - 1, 1));
    const to = isW ? addDays(from, 6) : ymd(new Date(y, m, 0));
    const dm = s => `${+s.slice(8)} ${BLN[+s.slice(5, 7) - 1].slice(0, 3)}`;
    $('#dLabel').textContent = isW ? `${dm(from)} – ${dm(to)} ${to.slice(0, 4)}` : `${BLN[m - 1]} ${y}`;
    $('#dRel').textContent = ''; $('#dPick').value = st.date;
    $('#boardWrap').innerHTML = '<div class="empty"><span class="spin"></span></div>';
    stickyVars();
    const key = `${st.view}:${from}:${desk ? 's' : 'p'}`;
    try {
      let rows = !fresh && st.rangeCache && st.rangeCache[key] && Date.now() - st.rangeCache[key].t < 60000 ? st.rangeCache[key].d : null;
      if (!rows) {
        rows = await call(sb.rpc(desk ? 'fn_board_range' : 'fn_public_board_range', { p_from: from, p_to: to }));
        st.rangeCache = st.rangeCache || {}; st.rangeCache[key] = { t: Date.now(), d: rows };
      }
      rows = rows.filter(r => ['scheduled', 'done'].includes(r.status) || (st.showCancel && desk));
      st.rangeRows = rows;
      $('#dRel').textContent = `${rows.length} sesi`;
      const by = groupBy(rows, 'date'), t0 = today();
      if (isW) {
        $('#boardWrap').innerHTML = '<div class="wk">' + Array.from({ length: 7 }, (_, i) => addDays(from, i)).map(d => {
          const a = (by[d] || []).sort((p, q) => (p.start > q.start ? 1 : -1));
          return `<div class="wkd"><h4 data-day="${d}" class="${d === t0 ? 'today' : ''}"><span>${esc(R.dLong(d).replace(/ \d{4}$/, ''))}</span><span>${a.length ? a.length + ' sesi' : ''}</span></h4>
            ${a.length ? a.map(r => `<button class="wkr" data-rid="${r.id}" data-day="${d}"><i style="background:${courtColor(r.court_id)}"></i><span class="t">${hm(r.start)}–${hm(r.end)}</span>
              <span class="n">${esc(r.customer)} <span class="k">${esc(r.court || 'Off')} · ${esc(CAT[r.category] || '')}</span></span>${r.coach && r.category !== 'rental' ? `<span class="ini" title="${esc(r.coach)}">${coachIni(r.coach)}</span>` : ''}</button>`).join('') : '<div class="none">Kosong</div>'}</div>`;
        }).join('') + '</div>';
      } else {
        const start = monday(from), cells = [];
        for (let d = start; d <= to || isoDow(d) !== 1; d = addDays(d, 1)) { cells.push(d); if (cells.length > 42) break; }
        $('#boardWrap').innerHTML = `<div class="mon"><div class="hd">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(x => `<span>${x}</span>`).join('')}</div><div class="gd">`
          + cells.map(d => { const a = by[d] || []; return `<button class="c ${d.slice(5, 7) !== from.slice(5, 7) ? 'out' : ''} ${d === t0 ? 'now' : ''}" data-day="${d}"><b>${+d.slice(8)}</b>
            <span class="dots">${a.slice(0, 12).map(r => `<i style="background:${courtColor(r.court_id)}"></i>`).join('')}</span>${a.length ? `<small>${a.length}</small>` : ''}</button>`; }).join('') + '</div></div>';
      }
    } catch (e) { $('#boardWrap').innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  $('#boardWrap').addEventListener('click', e => {
    if (st.view === 'day') return;
    const r = e.target.closest('[data-rid]');
    if (r && desk) { const s = (st.rangeRows || []).find(x => x.id === r.dataset.rid); if (s) { st.after = () => loadBoard(true); return openSession(s); } }
    const d = e.target.closest('[data-day]'); if (!d) return;
    st.date = d.dataset.day; st.view = 'day'; $$('#vSeg button').forEach(x => x.classList.toggle('on', x.dataset.v === 'day')); loadBoard();
  }, true);
  function stickyVars() {
    const t = $('.top').offsetHeight, d = $('.datebar').offsetHeight, r = document.documentElement.style;
    r.setProperty('--topH', t + 'px'); r.setProperty('--stick', (t + d) + 'px');
  }
  window.addEventListener('resize', () => { if ($('#v-papan').classList.contains('on')) stickyVars(); });
  const visible = s => st.showCancel || ['scheduled', 'done', 'no_show'].includes(s.status);
  function drawBoard() {
    const b = st.board, ses = b.sessions || [];
    const live = ses.filter(s => ['scheduled', 'done'].includes(s.status));
    drawCourtKey(live, b.courts);
    $('#stSes').textContent = live.length;
    if (!desk) return st.mode === 'grid' ? drawGrid(ses.filter(visible), b.courts) : drawList(ses.filter(visible));
    $('#stDue').textContent = rp(live.reduce((a, s) => a + Math.max(0, Number(s.outstanding)), 0)).replace('Rp ', '');
    $('#stBb').textContent = live.filter(s => s.needs_ballboy && !s.ballboy).length;
    return st.mode === 'grid' ? drawGrid(ses.filter(visible), b.courts) : drawList(ses.filter(visible));
  }
  function drawGrid(ses, courts) {
    const cols = courts.map(c => ({ id: c.id, name: c.name, color: courtColor(c.id) }));
    if (ses.some(s => !s.court_id)) cols.push({ id: null, name: 'Off', color: OFF_COLOR });
    const hh = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--hh')) || 56;
    const ppm = hh / 60;
    let html = `<div class="board" style="--cols:${cols.length}"><div class="hd"></div>${cols.map(c => `<div class="hd"><span style="background:${c.color}">${esc(c.name.replace('Terra ', 'Terra\u00a0'))}</span></div>`).join('')}`;
    html += '<div class="times">' + Array.from({ length: 15 }, (_, i) => i ? `<div style="top:${i * hh}px">${pad(7 + i)}</div>` : '').join('') + '</div>';
    cols.forEach(c => {
      const mine = ses.filter(s => (s.court_id || null) === c.id).sort((a, b) => a.start.localeCompare(b.start));
      // jalur bila ada yang tumpang tindih (mis. data lama atau sesi batal ditampilkan)
      const lanes = []; mine.forEach(s => { let l = lanes.findIndex(end => end <= s.start); if (l < 0) { l = lanes.length; lanes.push(''); } lanes[l] = s.end; s._lane = l; });
      html += `<div class="col">`;
      for (let m = DAY0; m < DAY1; m += 30) html += `<button class="slot" style="top:${(m - DAY0) * ppm}px" data-court="${c.id || ''}" data-t="${toHM(m)}" aria-label="Booking ${esc(c.name)} ${toHM(m)}"></button>`;
      mine.forEach(s => {
        const top = (Math.max(toMin(s.start), DAY0) - DAY0) * ppm, h = Math.max(22, (Math.min(toMin(s.end), DAY1) - Math.max(toMin(s.start), DAY0)) * ppm - 2);
        const n = lanes.length, w = 100 / n;
        html += `<button class="blk ${s.category} ${s.status}" data-id="${s.id}" style="--bc:${c.color};background:${c.color};top:${top + 1}px;height:${h}px;${n > 1 ? `left:calc(${s._lane * w}% + 2px);right:auto;width:calc(${w}% - 4px)` : ''}">
          ${isFull() ? `<span class="dot ${s.pay_status}"></span>` : ''}${s.coach && s.category !== 'rental' ? `<span class="ci">${coachIni(s.coach)}</span>` : ''}<span class="t">${hm(s.start)}–${hm(s.end)}</span><b>${esc(s.customer)}</b>${h > 60 ? `<span class="c">${s.coach ? esc(s.coach.replace('Coach ', '')) : ''}</span><span class="tg">${CAT[s.category] || ''}</span>` : ''}</button>`;
      });
      html += '</div>';
    });
    html += '</div>';
    $('#boardWrap').innerHTML = html;
    if (st.date === today()) {
      const n = new Date(), m = n.getHours() * 60 + n.getMinutes();
      if (m > DAY0 && m < DAY1) $$('.board .col').forEach(col => { const d = document.createElement('div'); d.className = 'nowline'; d.style.top = (m - DAY0) * ppm + 'px'; col.appendChild(d); });
    }
  }
  const OFF_COLOR = '#6f7a5b', CAT = { coaching: 'Coaching', academy: 'Academy', rental: 'Sewa court' };
  const courtColor = id => ((ref.courts.find(c => c.id === id) || {}).color) || OFF_COLOR;
  function drawCourtKey(live, courts) {
    const k = $('#courtKey'); if (!k) return;
    const off = live.filter(s => !s.court_id).length;
    k.innerHTML = courts.map(c => `<span><i style="background:${courtColor(c.id)}"></i>${esc(c.name)} · ${live.filter(s => s.court_id === c.id).length} sesi</span>`).join('')
      + (off ? `<span><i style="background:${OFF_COLOR}"></i>Off-court · ${off}</span>` : '')
      + '<span class="br"></span><span><i class="sw-c"></i>Coaching</span><span><i class="sw-a"></i>Academy</span><span><i class="sw-r"></i>Sewa court</span>'
      + (desk ? '<span>· titik: hijau lunas, kuning DP, merah belum</span>' : '');
  }
  function shortClass(n) { return n.replace('Sewa Court (Tanpa Coaching)', 'Sewa court').replace('Semi-Private (Duo)', 'Duo').replace('Private (1-on-1)', 'Private').replace('Group / Clinic (1:4)', 'Group'); }
  function drawList(ses) {
    if (!ses.length) { $('#boardWrap').innerHTML = `<div class="empty">Belum ada sesi di tanggal ini.<br><br><a class="btn light" href="#/booking" style="width:auto">Buat booking</a></div>`; return; }
    if (!desk) {
      $('#boardWrap').innerHTML = '<div class="list">' + ses.map(s => `<button class="item" data-id="${s.id}" style="border-left:5px solid ${courtColor(s.court_id)}">
        <div class="tm"><b>${hm(s.start)}</b><small>${hm(s.end)}</small></div>
        <div class="bd"><b>${esc(s.court)}</b><span>${esc(CAT[s.category] || '')}${s.coach ? ' · ' + esc(s.coach) : ''}</span></div>
        <div class="rt"><span style="color:var(--muted);font-size:13px">${esc(s.customer)}</span></div></button>`).join('') + '</div>';
      return;
    }
    $('#boardWrap').innerHTML = '<div class="list">' + ses.map(s => `<button class="item ${['cancelled', 'rescheduled', 'no_show'].includes(s.status) ? 'dim' : ''}" data-id="${s.id}" style="border-left:5px solid ${courtColor(s.court_id)}">
      <div class="tm"><b>${hm(s.start)}</b><small>${hm(s.end)}</small></div>
      <div class="bd"><b>${esc(s.customer)}</b><span>${esc(shortClass(s.class))} · ${esc(s.court)}${s.coach ? ' · ' + esc(s.coach) : ''}</span>
      <span>${s.needs_ballboy ? (s.ballboy ? 'Ball boy ' + esc(s.ballboy) : '<b style="color:var(--terra);display:inline">Ball boy belum ada</b>') : ''}${s.status !== 'scheduled' ? ' ' + esc(STAT[s.status]) : ''}</span></div>
      ${isFull() ? `<div class="rt"><span class="num">${rp(s.total)}</span><span class="pill ${s.pay_status}">${PAY[s.pay_status]}</span></div>` : ''}</button>`).join('') + '</div>';
  }
  $('#boardWrap').addEventListener('click', e => {
    const blk = e.target.closest('[data-id]');
    if (blk) { const s = st.board.sessions.find(x => x.id === blk.dataset.id); if (s) (desk ? openSession : openPublicSession)(s); return; }
    const slot = e.target.closest('.slot');
    if (slot && !desk) {
      const cn = (ref.courts.find(c => c.id === slot.dataset.court) || {}).name || 'court';
      return openSheet(`<h2>${esc(cn)} · ${hm(slot.dataset.t)}</h2><p class="sub">${esc(dateLabel(st.date))}</p><p>Jam ini terlihat kosong. Booking lewat WhatsApp front office, kami konfirmasi secepatnya.</p>
        <button class="btn terra" data-a="wa">Booking via WhatsApp</button>`, b => b.querySelector('[data-a]').addEventListener('click', () =>
        openWa(normPhone(ref.settings.whatsapp_confirm), `Halo Golden Grove, saya mau booking ${cn} hari ${dateLabel(st.date)} mulai jam ${hm(slot.dataset.t)}. Apakah masih tersedia?`)));
    }
    if (slot) { bkPrefill = { date: st.date, start: slot.dataset.t, court: slot.dataset.court || null }; location.hash = '#/booking'; }
  });
  const shiftDate = n => {
    if (st.view === 'week') st.date = addDays(st.date, n * 7);
    else if (st.view === 'month') { const [y, m] = st.date.split('-').map(Number); st.date = ymd(new Date(y, m - 1 + n, 1)); }
    else st.date = addDays(st.date, n);
    loadBoard();
  };
  $('#vSeg').addEventListener('click', e => { const b = e.target.closest('[data-v]'); if (!b) return; st.view = b.dataset.v; $$('#vSeg button').forEach(x => x.classList.toggle('on', x === b)); loadBoard(); });
  $('#dPrev').addEventListener('click', () => shiftDate(-1));
  $('#dNext').addEventListener('click', () => shiftDate(1));
  $('#dToday').addEventListener('click', () => { st.date = today(); loadBoard(); });
  // ubah sesi dari mingguan → muat ulang cache rentang

  $('#dPick').addEventListener('change', e => { if (e.target.value) { st.date = e.target.value; loadBoard(); } });
  $('#mGrid').addEventListener('click', () => { st.mode = 'grid'; $('#mGrid').classList.add('on'); $('#mList').classList.remove('on'); drawBoard(); });
  $('#mList').addEventListener('click', () => { st.mode = 'list'; $('#mList').classList.add('on'); $('#mGrid').classList.remove('on'); drawBoard(); });
  $('#showCancel').addEventListener('change', e => { st.showCancel = e.target.checked; drawBoard(); });
  // geser kiri-kanan untuk ganti hari
  (() => { let x0 = null, y0 = 0; const el = $('#boardWrap');
    el.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    el.addEventListener('touchend', e => { if (x0 == null) return; const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0; x0 = null; if (Math.abs(dx) > 80 && Math.abs(dy) < 50) shiftDate(dx < 0 ? 1 : -1); });
  })();
  document.addEventListener('visibilitychange', () => { if (!document.hidden && sb && $('#v-papan').classList.contains('on')) loadBoard(true); });
  setInterval(() => { if (!document.hidden && sb && $('#v-papan').classList.contains('on') && !$('#sheet').classList.contains('on')) loadBoard(true); }, 60000);

  // ---------------------------------------------------------------- detail sesi
  function openPublicSession(s) {
    openSheet(`<h2>${hm(s.start)}–${hm(s.end)}</h2><div class="sub">${esc(dateLabel(st.date))}</div>
      <dl class="kv"><dt>Court</dt><dd><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:${courtColor(s.court_id)};margin-right:6px"></i>${esc(s.court)}</dd>
      <dt>Jenis</dt><dd>${esc(CAT[s.category] || s.class)}</dd>${s.coach ? `<dt>Coach</dt><dd>${esc(s.coach)}</dd>` : ''}<dt>Atas nama</dt><dd>${esc(s.customer)}</dd></dl>
      <p class="hint">Detail booking dan pembayaran hanya bisa dilihat staf.</p>`);
  }
  function openSession(s) {
    const cancelled = ['cancelled', 'rescheduled', 'no_show'].includes(s.status);
    const bbs = ref.staff.filter(x => x.role === 'ballboy');
    openSheet(`
      <h2>${esc(s.customer)}</h2>
      <div class="sub">${esc(s.class)} · kode ${esc(s.booking_code)}${s.sessions_in_booking > 1 ? ` · ${s.sessions_in_booking} sesi dalam booking ini` : ''}</div>
      <dl class="kv">
        <dt>Waktu</dt><dd>${esc(dateLabel(s.date))}, ${hm(s.start)}–${hm(s.end)}</dd>
        <dt>Court</dt><dd>${esc(s.court)}</dd>
        ${s.coach ? `<dt>Coach</dt><dd>${esc(s.coach)}</dd>` : ''}
        ${s.category !== 'rental' ? `<dt>Peserta</dt><dd>${esc(s.people || s.customer)}${s.participant_count > 1 ? ` (${s.participant_count} orang)` : ''}</dd>` : ''}
        ${s.needs_ballboy || s.ballboy ? `<dt>Ball boy</dt><dd>${s.ballboy ? esc(s.ballboy) : '<span style="color:var(--terra)">Belum dibagikan</span>'}</dd>` : ''}
        <dt>Sumber</dt><dd>${s.channel === 'ayo' ? 'Aplikasi AYO' : s.channel === 'online' ? 'Booking online' : 'Langsung'}${s.phone ? ` · <a href="${esc(waLink(s.phone, ''))}" target="_blank" rel="noopener">+${esc(s.phone)}</a>` : ''}</dd>
        ${s.notes ? `<dt>Catatan</dt><dd>${esc(s.notes)}</dd>` : ''}
        ${s.invoice_number && isFull() ? `<dt>Invoice</dt><dd>${esc(s.invoice_number)}</dd>` : ''}
      </dl>
      ${isFull() ? `<div class="money"><div><span>Total</span><b>${rp(s.total)}</b></div><div><span>Dibayar</span><b style="color:var(--ok)">${rp(s.paid)}</b></div><div><span>Sisa</span><b style="color:${s.outstanding > 0 && !cancelled ? 'var(--bad)' : 'var(--ink)'}">${rp(Math.max(0, s.outstanding))}</b></div></div>` : ''}
      <div class="acts">
        <button class="btn light" data-a="tiket"${isFull() ? '' : ' style="grid-column:1/-1"'}>Tiket</button>
        ${isFull() ? '<button class="btn light" data-a="invoice">Invoice</button>' : ''}
        ${!cancelled ? '<button class="btn ghost" data-a="ubah" style="grid-column:1/-1">Ubah jadwal, court, coach, peserta</button>' : ''}
        ${isFull() && !cancelled && s.outstanding > 0 && s.channel === 'ayo' ? `<button class="btn" data-a="ayo" style="grid-column:1/-1">Tandai lunas via AYO</button>` : ''}
        ${isFull() && !cancelled && s.outstanding > 0 ? `<button class="btn ${s.channel === 'ayo' ? 'ghost' : 'terra'}" data-a="bayar" style="grid-column:1/-1">Catat pembayaran</button>` : ''}
      </div>
      ${s.needs_ballboy && !cancelled ? `<div class="sec">Ball boy</div><div class="chips" id="bbPick">${bbs.map(b => `<button class="chip ${s.ballboy === b.name ? 'on' : ''}" data-bb="${b.id}">${esc(b.name)}</button>`).join('')}</div>` : ''}
      <div class="sec">Status sesi</div>
      <div class="statusrow">${['scheduled', 'done', 'no_show'].map(k => `<button data-st="${k}" class="${s.status === k ? 'on' : ''}">${STAT[k]}</button>`).join('')}</div>
      <div class="grid2" style="margin-top:8px">${s.status === 'cancelled' ? '' : '<button class="btn danger" data-st="cancelled">Batalkan sesi</button>'}<button class="btn ghost" data-a="hapus" style="color:var(--bad)${s.status === 'cancelled' ? ';grid-column:1/-1' : ''}">Hapus sesi</button></div>`,
      body => body.addEventListener('click', e => {
        const a = e.target.closest('[data-a]'), stt = e.target.closest('[data-st]'), bb = e.target.closest('[data-bb]');
        if (a) {
          if (a.dataset.a === 'tiket') location.hash = '#/tiket/' + s.booking_id;
          if (a.dataset.a === 'invoice') busy(a, async () => { location.hash = '#/invoice/' + await invoiceFor(s); });
          if (a.dataset.a === 'ayo') busy(a, async () => { const x = await call(sb.rpc('fn_settle_ayo', { p_booking: s.booking_id })); if (x && x.error) throw new Error(x.error); toast('Lunas via AYO'); closeSheet(); st.boardCache = {}; st.rangeCache = {}; await (st.after ? st.after() : loadBoard(true)); });
          if (a.dataset.a === 'hapus') return delSessions([s], () => openSession(s));
          if (a.dataset.a === 'ubah') return editSession(s);
          if (a.dataset.a === 'bayar') busy(a, async () => { const id = await invoiceFor(s); location.hash = '#/invoice/' + id; setTimeout(() => openPay(id), 400); });
        }
        if (stt) setStatus(s, stt.dataset.st, stt);
        if (bb) setBallboy(s, bb.dataset.bb, bb);
      }));
  }
  async function invoiceFor(s) {
    if (s.invoice_id) return s.invoice_id;
    const id = await call(sb.rpc('fn_invoice_for_booking', { p_booking: s.booking_id }));
    st.boardCache = {}; return id;
  }
  // koreksi sesi di aplikasi (aplikasi = sumber utama; Log Sesi ikut berubah lewat sinkron)
  function editSession(s) {
    const c0 = ref.classes.find(x => x.id === s.class_id) || ref.classes.find(x => x.name === s.class) || {};
    const rental = s.category === 'rental', coaching = c0.category === 'coaching';
    let cls = c0;
    openSheet(`<h2>Ubah sesi</h2><p class="sub">${esc(s.customer)} · ${esc(s.class)}</p>
      <label class="field"><span>Tanggal</span><input class="inp" type="date" id="esDate" value="${esc(s.date || st.date)}"></label>
      <div class="grid2"><label class="field"><span>Mulai</span><select class="inp" id="esStart">${timeOptions(7 * 60, 21 * 60 + 30, String(s.start).slice(0, 5))}</select></label>
      <label class="field"><span>Selesai</span><select class="inp" id="esEnd">${timeOptions(7 * 60 + 30, 22 * 60, String(s.end).slice(0, 5))}</select></label></div>
      <label class="field"><span>Court</span><select class="inp" id="esCourt">${ref.courts.map(x => `<option value="${x.id}" ${x.id === s.court_id ? 'selected' : ''}>${esc(x.name)}</option>`).join('')}<option value="" ${!s.court_id ? 'selected' : ''}>Off-court</option></select></label>
      ${rental ? '' : `${coaching ? `<label class="field"><span>Kelas</span><select class="inp" id="esClass">${classOptions(c0.id, x => x.category === 'coaching').replace('<option value="">Pilih jenis kelas</option>', '')}</select></label>` : ''}
      <label class="field"><span>Jumlah peserta</span><input class="inp num" id="esCount" type="number" min="1" max="${c0.max_participants || 8}" value="${s.participant_count || 1}"></label>
      <label class="field"><span>Coach</span><select class="inp" id="esCoach">${coachOptions(c0, s.coach_id, s.date)}</select></label>`}
      <label class="field"><span>Catatan</span><input class="inp" id="esNotes" value="${esc(s.notes || '')}"></label>
      ${isFull() ? '<div class="ocrnote" id="esQuote" style="margin-bottom:12px">Harga sekarang ' + rp(s.total) + '</div>' : ''}
      <p class="hint" id="esHint">Harga, komisi, dan invoice dihitung ulang otomatis. Diskon persen yang sudah ada tetap dipakai.${s.sessions_in_booking > 1 && coaching ? ' Kalau kelas diganti, sesi ini dipisah menjadi booking baru dengan kode baru.' : ''}</p>
      <div class="grid2"><button class="btn ghost" data-a="back">Kembali</button><button class="btn" data-a="save">Simpan</button></div>
      ${s.customer_id ? `<button class="btn light" data-a="cust" style="margin-top:8px">Ubah nama / WA customer</button>` : ''}`,
      b => {
        const form = () => {
          const p = { date: $('#esDate').value, start: $('#esStart').value, end: $('#esEnd').value, court_id: $('#esCourt').value, notes: $('#esNotes').value.trim() };
          if (!rental) { p.coach_id = $('#esCoach').value; p.participants = Number($('#esCount').value) || 1; if (cls.id && cls.id !== c0.id) p.class_id = cls.id; }
          return p;
        };
        let seq = 0;
        const quote = debounce(async () => {
          const box = $('#esQuote'); if (!box) return; const my = ++seq;
          box.innerHTML = '<span class="spin" style="width:14px;height:14px;vertical-align:-2px"></span> Menghitung harga…';
          try {
            const r = await call(sb.rpc('fn_update_session', { p_session: s.id, p: Object.assign(form(), { preview: true }) }));
            if (my !== seq) return;
            if (r.error) throw new Error(r.error);
            const diff = Number(r.total) - Number(r.old_total);
            box.innerHTML = `Harga baru <b>${rp(r.total)}</b>${r.per_person ? ` · ${rp(r.per_person)} per orang` : ''}${diff ? ` <span style="color:var(--muted)">(sebelumnya ${rp(r.old_total)}, ${diff > 0 ? '+' : '−'}${rp(Math.abs(diff))})</span>` : ' <span style="color:var(--muted)">(tidak berubah)</span>'}`;
          } catch (e) { if (my === seq) box.innerHTML = `<span style="color:var(--bad)">${esc(errMsg(e))}</span>`; }
        }, 350);
        const setClass = c => {
          cls = c; const cnt = $('#esCount'); cnt.max = c.max_participants || 8;
          const sel = $('#esCoach').value; $('#esCoach').innerHTML = coachOptions(c, sel, $('#esDate').value || s.date);
          if ($('#esClass')) $('#esClass').value = c.id;
        };
        if (!rental) {
          // kelas Private/Duo/Trio/Grup mengikuti jumlah peserta
          $('#esCount').addEventListener('input', () => {
            const n = Number($('#esCount').value) || 0; if (n < 1) return;
            if (coaching && isSize(cls)) {
              const sizes = ref.classes.filter(x => isSize(x)).sort((a, z) => a.max_participants - z.max_participants);
              const fit = sizes.find(x => x.max_participants === n) || sizes.find(x => x.max_participants >= n);
              if (fit && fit.id !== cls.id) { setClass(fit); toast(`Kelas diganti ke ${classLabel(fit)}`); }
            }
            quote();
          });
          if ($('#esClass')) $('#esClass').addEventListener('change', e => {
            const c = ref.classes.find(x => x.id === e.target.value); if (!c) return; setClass(c);
            if (isSize(c)) $('#esCount').value = c.max_participants;
            else if (Number($('#esCount').value) > c.max_participants) $('#esCount').value = c.max_participants;
            quote();
          });
        }
        ['#esDate', '#esStart', '#esEnd', '#esCourt', '#esCoach'].forEach(k => { const x = $(k); if (x) x.addEventListener('change', quote); });
        b.addEventListener('click', e => {
          const a = e.target.closest('[data-a]'); if (!a) return;
          if (a.dataset.a === 'back') return openSession(s);
          if (a.dataset.a === 'cust') return editCustomer({ id: s.customer_id, name: s.customer, phone: s.phone }, () => { st.boardCache = {}; st.rangeCache = {}; return st.after ? st.after() : loadBoard(true); });
          if (a.dataset.a === 'save') busy(a, async () => {
            const r = await call(sb.rpc('fn_update_session', { p_session: s.id, p: form() }));
            if (r.error) throw new Error(r.error);
            toast('Sesi diperbarui'); closeSheet(); st.boardCache = {}; st.rangeCache = {};
            await (st.after ? st.after() : loadBoard(true));
          });
        });
      });
  }
  function editCustomer(cu, done) {
    openSheet(`<h2>Ubah customer</h2><p class="sub">Nama baru dipakai di jadwal, tiket, invoice, dan Log Sesi.</p>
      <label class="field"><span>Nama</span><input class="inp" id="ecName" value="${esc(cu.name || '')}"></label>
      <label class="field"><span>No. WA</span><input class="inp" id="ecPhone" inputmode="tel" value="${esc(cu.phone || '')}"></label>
      <button class="btn" id="ecSave">Simpan</button>`,
      () => $('#ecSave').addEventListener('click', e => busy(e.currentTarget, async () => {
        const r = await call(sb.rpc('fn_update_customer', { p_customer: cu.id, p_name: $('#ecName').value, p_phone: $('#ecPhone').value }));
        if (r.error) throw new Error(r.error);
        toast('Customer diperbarui'); closeSheet(); if (done) await done();
      })));
  }
  // hapus permanen: hilang dari jadwal, tagihan, laporan, dan Log Sesi; uang yang sudah masuk → saldo customer
  async function delSessions(list, back) {
    const paid = list.reduce((a, x) => a + Number(x.paid || 0), 0);
    const ok = await confirmSheet(list.length > 1 ? `Hapus ${list.length} sesi?` : 'Hapus sesi ini?',
      `Sesi hilang dari jadwal, tagihan, laporan, dan Log Sesi, dan tidak bisa dikembalikan.${paid > 0 ? ` Uang ${rp(paid)} yang sudah masuk menjadi saldo customer.` : ''}`, 'Ya, hapus', true);
    if (!ok) return back && back();
    try {
      const r = await call(sb.rpc('fn_delete_sessions', { p_ids: list.map(x => x.id) }));
      if (r.error) throw new Error(r.error);
      toast(`${r.deleted} sesi dihapus${r.credit > 0 ? ' · ' + rp(r.credit) + ' jadi saldo customer' : ''}`);
      closeSheet(); st.boardCache = {}; st.rangeCache = {}; await (st.after ? st.after() : loadBoard(true));
    } catch (e) { toast(errMsg(e), true); }
  }
  async function setStatus(s, status, btn) {
    if (status === s.status) return;
    if (['cancelled', 'no_show'].includes(status)) {
      const ok = await confirmSheet(status === 'cancelled' ? 'Batalkan sesi ini?' : 'Tandai tidak hadir?',
        'Sesi tidak ditagih lagi. Uang yang sudah masuk untuk sesi ini otomatis menjadi saldo customer.', status === 'cancelled' ? 'Ya, batalkan' : 'Ya, tandai', true);
      if (!ok) return openSession(s);
    }
    await busy(btn, async () => {
      await call(sb.from('sessions').update({ status }).eq('id', s.id));
      toast('Status: ' + STAT[status]); closeSheet(); st.boardCache = {}; await (st.after ? st.after() : loadBoard(true));
    });
  }
  async function setBallboy(s, staffId, btn) {
    await busy(btn, async () => {
      const hours = (toMin(s.end) - toMin(s.start)) / 60;
      const comm = await call(sb.rpc('fn_commission', { p_staff: staffId, p_class: null, p_date: s.date, p_list_fee: 0, p_hours: hours }));
      await call(sb.from('sessions').update({ ballboy_id: staffId, ballboy_commission: Math.round(comm || 0) }).eq('id', s.id));
      toast('Ball boy disimpan'); closeSheet(); st.boardCache = {}; await (st.after ? st.after() : loadBoard(true));
    });
  }

  // =================================================================== BOOKING
  // Urutan: tanggal → jam → jenis kelas → coach → court → nama peserta → no. WA
  let bkPrefill = null, bkCust = null, bkInit = false;
  const bk = {};
  const curClass = () => ref.classes.find(c => c.id === bk.classId);
  const durOf = () => { const c = curClass(); return c ? c.default_duration_min : 60; };
  function bkReset(keepDate) {
    Object.assign(bk, { date: keepDate ? bk.date : st.date, start: '17:00', end: '18:00', endManual: false, classId: '', coach: '',
      courts: new Set(), people: [], count: 1, pkg: null, pkgs: [], bb: false, channel: 'direct', weeks: 1, owner: false, conflict: false });
    ['#bkCpct', '#bkKpct', '#bkNotes'].forEach(x => $(x).value = '');
    $('#bkReason').value = ''; $('#bkMore').open = false; $('#pplMore').open = false;
    $$('#v-booking [data-ch]').forEach(x => x.classList.toggle('on', x.dataset.ch === 'direct'));
    if (bkCust) bkCust.reset();
  }
  function bkShow() {
    gate('#bkLock', '#bkForm', 'Input booking', 'Masukkan kode staf admin atau front office.', d => {
      if (!bkInit) { bkSetup(); bkReset(); bkInit = true; }
      $('#bkStaff').innerHTML = staffBar(d);
      if (bkPrefill) {
        bk.date = bkPrefill.date; bk.start = bkPrefill.start; bk.endManual = false;
        bk.end = toHM(Math.min(DAY1, toMin(bk.start) + durOf()));
        if (bkPrefill.court) bk.courts = new Set([bkPrefill.court]);
        bkPrefill = null;
      }
      bkRender();
    });
  }
  function bkSetup() {
    $('#bkReason').innerHTML = '<option value="">-</option>' + ref.reasons.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    bkCust = custBox($('#bkCust'), { onPick: onBkCustomer });
    $('#bkDate').addEventListener('change', e => { if (e.target.value) { bk.date = e.target.value; bkRender(); } });
    $('#bkStart').addEventListener('change', e => {
      const dur = toMin(bk.end) - toMin(bk.start); bk.start = e.target.value;
      if (!bk.endManual || toMin(bk.end) <= toMin(bk.start)) bk.end = toHM(Math.min(DAY1, toMin(bk.start) + (dur > 0 ? dur : durOf())));
      bkRender();
    });
    $('#bkEnd').addEventListener('change', e => { bk.end = e.target.value; bk.endManual = true; bkRender(); });
    $('#bkClass').addEventListener('change', e => selectClass(e.target.value));
    $('#bkCoach').addEventListener('change', e => { bk.coach = e.target.value; bkRender(); });
    $('#bkCourts').addEventListener('click', e => {
      const b = e.target.closest('[data-court]'); if (!b) return; const id = b.dataset.court; const c = curClass();
      if (c && c.category === 'rental') { bk.courts.has(id) ? bk.courts.delete(id) : bk.courts.add(id); } else bk.courts = new Set([id]);
      bkRender();
    });
    $('#bkBb').addEventListener('change', e => { bk.bb = e.target.checked; bkQuote(); });
    $('#bkOwner').addEventListener('change', e => { bk.owner = e.target.checked; bkQuote(); });
    ['#bkCpct', '#bkKpct'].forEach(x => $(x).addEventListener('input', debounce(bkQuote, 300)));
    $$('#v-booking [data-ch]').forEach(b => b.addEventListener('click', () => { bk.channel = b.dataset.ch; $$('#v-booking [data-ch]').forEach(x => x.classList.toggle('on', x === b)); }));
    $('#pcMinus').addEventListener('click', () => { bk.count = Math.max(1, bk.people.length, bk.count - 1); bkRender(); });
    $('#pcPlus').addEventListener('click', () => { const c = curClass(); bk.count = Math.min(c ? c.max_participants : 8, bk.count + 1); bkRender(); });
    $('#rwMinus').addEventListener('click', () => { bk.weeks = Math.max(1, bk.weeks - 1); bkRender(); });
    $('#rwPlus').addEventListener('click', () => { bk.weeks = Math.min(12, bk.weeks + 1); bkRender(); });
    // peserta tambahan: pilih yang terdaftar, atau ketik nama siapa saja (dibuat otomatis saat simpan)
    $('#pplQ').addEventListener('input', debounce(async () => {
      const q = $('#pplQ').value.trim();
      await custSearch(q, '#pplRes', addPerson);
      const el = $('#pplRes');
      if (q.length >= 2) {
        el.classList.remove('hidden');
        el.querySelectorAll('.empty').forEach(x => x.remove());
        el.insertAdjacentHTML('afterbegin', `<button type="button" data-new="1"><span>+ Tambah "${esc(q)}"</span><small>peserta baru, tidak perlu terdaftar</small></button>`);
        el.querySelector('[data-new]').onclick = ev => { ev.stopPropagation(); el.classList.add('hidden'); addPerson({ id: 'new:' + q.toLowerCase(), full_name: q, isNew: true }); };
      }
    }, 250));
    $('#pplQ').addEventListener('keydown', e => { const q = $('#pplQ').value.trim(); if (e.key === 'Enter' && q.length >= 2) { e.preventDefault(); $('#pplRes').classList.add('hidden'); addPerson({ id: 'new:' + q.toLowerCase(), full_name: q, isNew: true }); } });
    $('#peopleChips').addEventListener('click', e => { const b = e.target.closest('[data-rm]'); if (!b) return; bk.people = bk.people.filter(p => p.id !== b.dataset.rm); bkRender(); });
    $('#pkgChips').addEventListener('click', e => { const b = e.target.closest('[data-pkg]'); if (!b) return; bk.pkg = b.dataset.pkg || null; bkRender(); });
    $('#bkSave').addEventListener('click', e => bkSave(e.currentTarget));
  }
  function selectClass(id) {
    bk.classId = id; const c = curClass();
    if (c) {
      if (c.category !== 'rental' && bk.courts.size > 1) bk.courts = new Set([[...bk.courts][0]]);
      if (c.category !== 'academy') bk.courts.delete('');
      if (c.category === 'rental') bk.coach = '';
      bk.count = isSize(c) ? c.max_participants : Math.min(Math.max(bk.count, bk.people.length, 1), c.max_participants);
      if (!bk.endManual) bk.end = toHM(Math.min(DAY1, toMin(bk.start) + c.default_duration_min));
    }
    bkRender();
  }
  async function onBkCustomer(c) {
    bk.pkgs = []; bk.pkg = null; bk.owner = !!(c && c.pricing_scheme === 'owner');
    if (!c) return bkRender();
    try {
      const [pk, bal] = await Promise.all([
        call(sb.from('packages').select('id,name,expires_on,discount_scheme,total_sessions').eq('customer_id', c.id).eq('status', 'active')),
        call(sb.from('v_package_balance').select('package_id,remaining_sessions').eq('customer_id', c.id))
      ]);
      const rem = Object.fromEntries(bal.map(b => [b.package_id, b.remaining_sessions]));
      bk.pkgs = pk.map(p => ({ ...p, remaining: rem[p.id] })).filter(p => p.remaining > 0 && (!p.expires_on || p.expires_on >= today()));
    } catch (e) { }
    bkRender();
  }
  async function custSearch(q, box, onPick) {
    const el = $(box); q = q.trim();
    if (q.length < 2) { el.classList.add('hidden'); return; }
    const clean = q.replace(/[,()%*]/g, ' ').trim(), digits = q.replace(/\D/g, '');
    const ors = [`full_name.ilike.*${clean}*`];
    if (digits.length >= 4) ors.push(`phone.ilike.*${digits.replace(/^0/, '')}*`);
    try {
      const rows = await call(sb.from('customers').select(CUST_COLS).eq('is_active', true).or(ors.join(',')).order('full_name').limit(12));
      el.innerHTML = rows.map(r => `<button type="button" data-id="${r.id}"><span>${esc(r.full_name)}</span><small>${esc(r.code || '')}${r.phone ? ' · ' + esc(r.phone) : ''}</small></button>`).join('') || '<div class="empty" style="padding:14px">Tidak ditemukan</div>';
      el.classList.remove('hidden');
      el.onclick = e => { const b = e.target.closest('button[data-id]'); if (!b) return; el.classList.add('hidden'); onPick(rows.find(r => r.id === b.dataset.id)); };
    } catch (e) { toast(errMsg(e), true); }
  }
  function addPerson(c) {
    $('#pplQ').value = '';
    if (!bk.people.some(p => p.id === c.id)) bk.people.push({ id: c.id, full_name: c.full_name, isNew: !!c.isNew });
    const cl = curClass(); bk.count = Math.min(Math.max(bk.count, bk.people.length + 1), cl ? cl.max_participants : 8); bkRender();
  }
  async function bkRender() {
    const c = curClass(), rental = c && c.category === 'rental';
    $('#bkDate').value = bk.date;
    $('#bkStart').innerHTML = timeOptions(DAY0, DAY1 - 30, bk.start);
    $('#bkEnd').innerHTML = timeOptions(DAY0 + 30, DAY1, bk.end);
    $('#bkClass').innerHTML = classOptions(bk.classId);
    const okTime = toMin(bk.end) > toMin(bk.start);
    let busyCourt = {}, busyCoach = {};
    if (okTime) try {
      const b = await getBoard(bk.date);
      b.sessions.filter(x => ['scheduled', 'done'].includes(x.status) && x.start < bk.end && x.end > bk.start).forEach(x => {
        if (x.court_id) busyCourt[x.court_id] = x; if (x.coach_id) busyCoach[x.coach_id] = x;
      });
    } catch (e) { }
    const showCoach = c && c.uses_coach && !rental;
    $('#bkCoachF').classList.toggle('hidden', !showCoach);
    if (showCoach) $('#bkCoach').innerHTML = coachOptions(c, bk.coach, bk.date, busyCoach);
    $('#bkCourtL').textContent = rental ? 'Court (boleh lebih dari satu)' : 'Court';
    const courts = ref.courts.map(x => ({ id: x.id, name: x.name }));
    if (c && c.category === 'academy') courts.push({ id: '', name: 'Off-Court' });
    $('#bkCourts').innerHTML = courts.map(x => `<button type="button" class="chip ${bk.courts.has(x.id) ? 'on' : ''} ${busyCourt[x.id] ? 'busy' : ''}" data-court="${x.id}">${esc(x.name)}${busyCourt[x.id] ? ` <small>${esc(busyCourt[x.id].customer.split(' ')[0])}</small>` : ''}</button>`).join('');
    // peserta
    const multi = c && !rental && !isSize(c) && c.max_participants > 1;
    $('#bkCountF').classList.toggle('hidden', !multi);
    $('#pplMore').classList.toggle('hidden', !c || rental || c.max_participants < 2);
    if (multi) { $('#pcVal').textContent = bk.count; $('#pcHint').textContent = `orang, maks. ${c.max_participants}`; }
    $('#peopleChips').innerHTML = bk.people.map(p => `<span class="chip on">${esc(p.full_name)} <button type="button" data-rm="${p.id}" aria-label="Hapus" style="border:0;background:transparent;color:#fff;font-size:18px;padding:0 0 0 4px">×</button></span>`).join('');
    if (c && c.category !== 'coaching') bk.pkg = null;   // paket hanya untuk coaching
    $('#pkgField').classList.toggle('hidden', !bk.pkgs.length || !!(c && c.category !== 'coaching'));
    $('#pkgChips').innerHTML = `<button type="button" class="chip ${!bk.pkg ? 'on' : ''}" data-pkg="">Tanpa paket</button>` + bk.pkgs.map(p => `<button type="button" class="chip ${bk.pkg === p.id ? 'on' : ''}" data-pkg="${p.id}">${esc(p.name)} <small>sisa ${p.remaining}</small></button>`).join('');
    $('#bkMore').classList.toggle('hidden', !isFull());   // diskon & skema owner: akses penuh saja
    $('#bkBb').checked = bk.bb; $('#bkOwner').checked = bk.owner;
    $('#rwVal').textContent = bk.weeks === 1 ? 'Sekali' : bk.weeks + ' minggu';
    const conf = [];
    if (!okTime) conf.push('Jam selesai harus setelah jam mulai.');
    bk.courts.forEach(id => { if (busyCourt[id]) conf.push(`${busyCourt[id].court} terpakai ${hm(busyCourt[id].start)}–${hm(busyCourt[id].end)} (${busyCourt[id].customer})`); });
    if (showCoach && bk.coach && busyCoach[bk.coach]) conf.push(`${busyCoach[bk.coach].coach} mengajar ${hm(busyCoach[bk.coach].start)}–${hm(busyCoach[bk.coach].end)}`);
    $('#bkConflict').innerHTML = conf.length ? `<div class="warnbox"><b>Periksa jadwal ${esc(R.dMid(bk.date))}</b><br>${conf.map(esc).join('<br>')}</div>` : '';
    bk.conflict = conf.length > 0;
    $('#quoteBar').classList.toggle('hidden', !$('#v-booking').classList.contains('on'));
    // ringkasan pilihan di bilah bawah (tampil di tablet dan desktop)
    const courtsPicked = ref.courts.filter(x => bk.courts.has(x.id)).map(x => x.name).join(', ');
    $('#qSum').innerHTML = [['Tanggal', R.dMid(bk.date)], ['Jam', `${bk.start}–${bk.end}`.replace(/:/g, '.')], ['Court', courtsPicked], ['Kelas', curClass() ? classLabel(curClass()) : '']]
      .map(([k, v]) => `<div><dt>${k}</dt><dd${v ? '' : ' class="empty-v"'}>${esc(v || 'Belum dipilih')}</dd></div>`).join('');
    bkQuote();
  }
  const bkQuote = debounce(async () => {
    const c = curClass(), q = $('#qTotal'), meta = $('#qMeta');
    meta.style.color = '';
    if (!c) { q.textContent = rp(0); meta.textContent = 'Pilih jenis kelas'; return; }
    if (!(toMin(bk.end) > toMin(bk.start))) { q.textContent = '—'; meta.textContent = 'Periksa jam'; return; }
    if (c.uses_coach && c.category !== 'rental' && !bk.coach) { q.textContent = '—'; meta.textContent = 'Pilih coach'; return; }
    const rental = c.category === 'rental', n = (rental ? Math.max(bk.courts.size, 1) : 1) * bk.weeks;
    const cust = bkCust && bkCust.customer();
    try {
      const rows = await call(sb.rpc('fn_quote_session', {
        p_class: c.id, p_customer: cust ? cust.id : null, p_date: bk.date, p_start: bk.start, p_end: bk.end,
        p_participants: rental ? 1 : bk.count, p_coach: rental ? null : bk.coach, p_ballboy: null, p_package: bk.pkg, p_use_ballboy: bk.bb, p_scheme: bk.owner ? 'owner' : 'standard'
      }));
      const r = rows[0], cp = $('#bkCpct').value.trim(), kp = $('#bkKpct').value.trim();
      const cpct = cp === '' ? Number(r.court_discount_pct) : Math.min(100, Math.max(0, parseFloat(cp.replace(',', '.')) || 0));
      const kpct = kp === '' ? Number(r.coaching_discount_pct) : Math.min(100, Math.max(0, parseFloat(kp.replace(',', '.')) || 0));
      const per = Math.round(r.court_fee_list * (1 - cpct / 100)) + Math.round(r.coaching_fee_list * (1 - kpct / 100)) + Number(r.addon_total);
      q.textContent = rp(per * n);
      const bits = [];
      if (n > 1) bits.push(`${rp(per)} × ${n} sesi`);
      if (!rental && bk.count > 1 && per > 0) bits.push(`${rp(per / bk.count)} per orang`);
      const disc = [cpct ? `court −${+cpct}%` : '', kpct ? `coaching −${+kpct}%` : ''].filter(Boolean).join(', ');
      if (disc) bits.push(disc);
      if (c.category === 'academy') bits.push('ditagih lewat paket Academy');
      meta.textContent = bits.join(' · ') || `${classLabel(c)}, ${((toMin(bk.end) - toMin(bk.start)) / 60).toString().replace('.', ',')} jam`;
    } catch (e) { q.textContent = '—'; meta.textContent = errMsg(e); meta.style.color = '#ffb4a6'; }
  }, 250);
  async function bkSave(btn) {
    const c = curClass(), d = desk;
    if (!d) return route();
    if (!(toMin(bk.end) > toMin(bk.start))) return toast('Periksa jam mulai dan selesai', true);
    if (!c) return toast('Pilih jenis kelas', true);
    if (c.uses_coach && c.category !== 'rental' && !bk.coach) return toast('Pilih coach', true);
    if (c.category === 'rental' && !bk.courts.size) return toast('Pilih court', true);
    if (c.category === 'coaching' && bk.courts.size !== 1) return toast('Pilih satu court', true);
    if (!bkCust.ok()) return toast('Isi nama peserta', true);
    if (bk.conflict) { const ok = await confirmSheet('Jadwal bentrok', 'Server akan menolak booking yang bentrok. Ubah court, coach, atau jam dulu.', 'Tetap coba'); if (!ok) return; }
    const num = v => { v = v.trim(); return v === '' ? null : Math.min(100, Math.max(0, parseFloat(v.replace(',', '.')) || 0)); };
    await busy(btn, async () => {
      const p = Object.assign({
        code: null, class_type_id: c.id, date: bk.date, start: bk.start, end: bk.end,
        court_ids: [...bk.courts].filter(Boolean), coach_id: c.category === 'rental' ? null : bk.coach,
        participant_ids: c.category === 'rental' ? [] : bk.people.filter(x => !x.isNew).map(x => x.id), participant_count: c.category === 'rental' ? 1 : bk.count,
        use_ballboy: bk.bb, package_id: bk.pkg, channel: bk.channel, scheme: bk.owner ? 'owner' : 'standard', repeat_weeks: bk.weeks,
        court_pct: num($('#bkCpct').value), coaching_pct: num($('#bkKpct').value), discount_reason_id: $('#bkReason').value || null,
        notes: $('#bkNotes').value.trim() || null
      }, bkCust.get());
      const fresh = c.category === 'rental' ? [] : bk.people.filter(x => x.isNew).map(x => x.full_name);
      if (fresh.length) p.participant_ids = p.participant_ids.concat(await call(sb.rpc('fn_quick_customers', { p_names: fresh })));
      const r = await rpcCoded('fn_create_booking', { p });
      // booking dari AYO sudah dibayar di aplikasi AYO: langsung lunas, tanpa bukti transfer
      let ayo = null;
      if (bk.channel === 'ayo') { try { ayo = await call(sb.rpc('fn_settle_ayo', { p_booking: r.booking_id })); } catch (e) { toast('Booking tersimpan, tapi pelunasan AYO gagal: ' + errMsg(e), true); } }
      st.boardCache = {}; st.rangeCache = {}; const date = bk.date, name = bkCust.name();
      openSheet(`<div class="okbox" style="font-size:15px"><b>Booking tersimpan</b><br>${esc(name)} · ${esc(R.dMid(date))} · ${r.session_ids.length} sesi · oleh ${esc(r.by)}${ayo && ayo.invoice_id ? `<br>Lunas via AYO${ayo.paid ? ' · ' + rp(ayo.paid) : ''}` : ''}</div>
        <p class="sub" style="margin:0 0 6px">Kode booking</p><div class="num" style="font-size:36px;color:var(--green);margin:0 0 16px">${esc(r.code)}</div>
        <div class="grid2"><button class="btn" data-a="tiket">Buat tiket</button><button class="btn ghost" data-a="lagi">Booking lagi</button></div>
        <button class="btn light" data-a="papan" style="margin-top:8px">Lihat di papan</button>`,
        b => b.addEventListener('click', e => {
          const a = e.target.closest('[data-a]'); if (!a) return;
          if (a.dataset.a === 'tiket') location.hash = '#/tiket/' + r.booking_id;
          if (a.dataset.a === 'lagi') { closeSheet(); window.scrollTo(0, 0); bkRender(); }
          if (a.dataset.a === 'papan') { st.date = date; location.hash = '#/papan'; }
        }));
      bkReset(true);
    });
  }

  // =================================================================== TIKET
  let doc = null;
  function docLoading() {
    const cv = $('#docCanvas'); cv.width = 10; cv.height = 10; $('#docActs').innerHTML = '<div class="empty wide"><span class="spin"></span></div>'; $('#docPages').textContent = '';
  }
  function paint(src) { const cv = $('#docCanvas'); cv.width = src.width; cv.height = src.height; cv.getContext('2d').drawImage(src, 0, 0); }
  // ---------------------------------------------------------------- template pesan WA
  // Isi {{...}} dari data; baris yang placeholdernya kosong dibuang. Teks template bisa diubah di menu Pesan & template.
  const TPL_DEFAULT = {
    ticket: 'Halo {{nama}}, booking kamu di Golden Grove sudah tercatat.\n\n*{{kelas}}*\n{{jadwal}}\nKode booking: {{kode}}\n\n{{pembayaran}}\n\nMohon datang 10 menit sebelum jadwal. Tiket terlampir.',
    invoice: 'Halo {{nama}}, berikut invoice {{nomor}} dari Golden Grove.\n\n{{rincian}}\n\n{{pembayaran}}\n\nPDF invoice terlampir.',
    paid_receipt: 'Halo {{nama}}, pembayaran *{{jumlah}}* sudah kami terima pada {{tanggal_bayar}}.\n\nInvoice {{nomor}}: {{status}}.\n{{sisa_kalimat}}\n\nTerima kasih. Sampai bertemu di court.',
    reminder_h1: 'Halo {{nama}}, pengingat jadwal kamu besok.\n\n*{{kelas}}*\n{{tanggal}} · {{jam}}\n{{court}}{{coach}}\n\n{{pembayaran}}\n\nMohon datang 10 menit sebelum jadwal. Bila berhalangan, kabari kami hari ini.',
    overdue: 'Halo {{nama}}, invoice {{nomor}} masih menunggu pembayaran *{{sisa}}*.\n\n{{rekening}}\n\nBila sudah transfer, kirim bukti transfer ke nomor ini. Terima kasih.',
    coach_h1: '{{sapaan}}\nJadwal coaching *{{tanggal}}*\n\n{{jadwal}}\n\nMohon hadir 15 menit sebelum sesi pertama. Kabari front office bila ada perubahan.',
    ballboy_h1: '{{sapaan}}\nJadwal ball boy *{{tanggal}}*\n\n{{jadwal}}\n\nMohon siap di court 10 menit sebelum sesi. Kabari front office bila berhalangan.',
    pay_due: 'Total: *{{total}}*\nSudah dibayar: {{dibayar}}\nSisa: *{{sisa}}*\nJatuh tempo: {{jatuh_tempo}}\n\n{{rekening}}',
    pay_paid: 'Total: *{{total}}*\nStatus: *Lunas*. Terima kasih.',
    bank_info: 'Transfer ke {{bank}} {{no_rekening}}\na.n. {{atas_nama}}\nBukti transfer kirim ke WA {{wa}}.'
  };
  const TPL_LABEL = { pay_due: 'Bagian pembayaran (belum lunas)', pay_paid: 'Bagian pembayaran (lunas)', bank_info: 'Info rekening transfer' };
  const TPL_HINT = {
    pay_due: 'Dipakai di tempat {{pembayaran}} pada pesan tiket, invoice, dan reminder bila masih ada sisa.',
    pay_paid: 'Dipakai di tempat {{pembayaran}} bila sudah lunas.',
    bank_info: 'Dipakai di tempat {{rekening}}: di bagian pembayaran dan pesan tagihan.'
  };
  const TPL_VARS = {
    ticket: ['nama', 'kelas', 'jadwal', 'kode', 'pembayaran'], invoice: ['nama', 'nomor', 'rincian', 'pembayaran'],
    paid_receipt: ['nama', 'jumlah', 'tanggal_bayar', 'nomor', 'status', 'sisa_kalimat'], reminder_h1: ['nama', 'kelas', 'tanggal', 'jam', 'court', 'coach', 'pembayaran'],
    overdue: ['nama', 'nomor', 'sisa', 'rekening'], coach_h1: ['sapaan', 'tanggal', 'jadwal'], ballboy_h1: ['sapaan', 'tanggal', 'jadwal'],
    pay_due: ['total', 'dibayar', 'sisa', 'jatuh_tempo', 'rekening'], pay_paid: ['total'], bank_info: ['bank', 'no_rekening', 'atas_nama', 'wa']
  };
  function fillTpl(key, vars) {
    const body = (ref.tpl && ref.tpl[key] && ref.tpl[key].body) || TPL_DEFAULT[key] || '';
    const out = [];
    body.replace(/\r/g, '').split('\n').forEach(line => {
      let had = 0, empty = 0;
      const l = line.replace(/\{\{\s*(\w+)\s*\}\}/g, (_, k) => { had++; const v = vars[k]; if (v == null || v === '') { empty++; return ''; } return String(v); });
      if (had && empty === had) return;   // semua isian di baris ini kosong → baris tidak dikirim
      out.push(l);
    });
    return out.join('\n').replace(/\n{3,}/g, '\n\n').trim();
  }
  function rekening(S) {
    S = S || ref.settings;
    return fillTpl('bank_info', { bank: S.bank_name || 'BCA', no_rekening: S.bank_account || '', atas_nama: S.bank_holder || '', wa: S.whatsapp_confirm || '' });
  }
  function payBlock(tot, S, dueOn) {
    if (tot.outstanding > 0) return fillTpl('pay_due', { total: rp(tot.total), dibayar: tot.paid > 0 ? rp(tot.paid) : '', sisa: rp(tot.outstanding), jatuh_tempo: dueOn ? R.dMid(dueOn) : '', rekening: rekening(S) });
    return tot.total > 0 ? fillTpl('pay_paid', { total: rp(tot.total) }) : '';
  }
  function ticketText(t) {
    const S = t.settings, ses = t.sessions, f = ses[0] || {};
    const same = ses.every(s => s.date === f.date && s.start === f.start && s.end === f.end);
    const j = same ? [R.dLong(f.date), `${hm(f.start)}–${hm(f.end)} · ${[...new Set(ses.map(s => s.court))].join(', ')}`] : ses.map(s => `${R.dMid(s.date)} · ${hm(s.start)}–${hm(s.end)} · ${s.court}`);
    if (f.coach) j.push(/^coach\b/i.test(f.coach) ? f.coach : `Coach: ${f.coach}`);
    return fillTpl('ticket', { nama: t.customer.name, kelas: t.booking.class, jadwal: j.join('\n'), kode: t.booking.code, pembayaran: payBlock(t.totals, S) });
  }
  function paidText(d, amount, paidOn, payer) {
    const t = d.totals, S = d.settings;
    return fillTpl('paid_receipt', {
      nama: payer || d.customer.name, jumlah: rp(amount), tanggal_bayar: R.dLong(paidOn || today()), nomor: d.invoice.number,
      status: t.outstanding > 0 ? `dibayar sebagian, sisa ${rp(t.outstanding)}` : 'LUNAS',
      sisa_kalimat: t.outstanding > 0 ? `Sisa ${rp(t.outstanding)} bisa ditransfer ke ${S.bank_name} ${S.bank_account} a.n. ${S.bank_holder}.` : ''
    });
  }
  function overdueText(d) {
    return fillTpl('overdue', { nama: d.customer.name, nomor: d.invoice.number, sisa: rp(d.totals.outstanding), rekening: rekening(d.settings) });
  }
  async function showTicket(bookingId) {
    docLoading();
    try {
      const t = await call(sb.rpc('fn_ticket_json', { p_booking: bookingId }));
      if (!t) throw new Error('Booking tidak ditemukan');
      if (!t.sessions.length) throw new Error('Semua sesi di booking ini sudah dibatalkan');
      setTitle('Tiket ' + t.booking.code, t.customer.name);
      const cv = await R.drawTicket(t); doc = { kind: 'tiket', t, cv };
      paint(cv);
      const name = `Tiket-${t.booking.code}.png`;
      $('#docActs').innerHTML = `
        <button class="btn wide" data-a="share">Bagikan gambar</button>
        <button class="btn terra" data-a="wa">Kirim teks WA</button>
        <button class="btn ghost" data-a="save">Simpan gambar</button>
        ${isFull() ? `<button class="btn light wide" data-a="inv">${t.invoice ? 'Buka invoice ' + esc(t.invoice.number) : 'Buat invoice'}</button>` : ''}
        ${isFull() && t.totals.outstanding > 0 ? '<button class="btn light wide" data-a="pay">Catat pembayaran</button>' : ''}`;
      $('#docActs').onclick = e => {
        const a = e.target.closest('[data-a]'); if (!a) return;
        if (a.dataset.a === 'share') busy(a, async () => shareFile(await canvasBlob(cv), name, ticketText(t)));
        if (a.dataset.a === 'save') busy(a, async () => downloadBlob(await canvasBlob(cv), name));
        if (a.dataset.a === 'wa') { const m = ticketText(t); openWa(t.customer.phone, m); sb.from('bookings').select('customer_id').eq('id', bookingId).single().then(r => r.data && logMsg('ticket', { customer_id: r.data.customer_id, message: m }), () => { }); }
        if (a.dataset.a === 'inv') busy(a, async () => { location.hash = '#/invoice/' + (t.invoice ? t.invoice.id : await call(sb.rpc('fn_invoice_for_booking', { p_booking: bookingId }))); st.boardCache = {}; });
        if (a.dataset.a === 'pay') busy(a, async () => { const id = t.invoice ? t.invoice.id : await call(sb.rpc('fn_invoice_for_booking', { p_booking: bookingId })); st.boardCache = {}; location.hash = '#/invoice/' + id; setTimeout(() => openPay(id), 400); });
      };
    } catch (e) { $('#docActs').innerHTML = `<div class="empty wide">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== INVOICE
  function invoiceText(d) {
    const i = d.invoice, n = d.sessions.length, r = [];
    if (n) {
      r.push(`${n} sesi · ${[...new Set(d.sessions.map(s => s.class))].join(', ')}`);
      if (n <= 6) d.sessions.forEach(s => r.push(`- ${R.dMid(s.date)} · ${hm(s.start)}–${hm(s.end)} · ${s.court}`));
      else r.push(`${R.dMid(d.sessions[0].date)} s/d ${R.dMid(d.sessions[n - 1].date)}`);
    }
    d.academy.forEach(a => r.push(`Academy ${a.plan}${a.batch ? ' (' + a.batch + ')' : ''} · ${a.sessions} sesi`));
    return fillTpl('invoice', { nama: d.customer.name, nomor: i.number, rincian: r.join('\n'), pembayaran: payBlock(d.totals, d.settings, i.due_on) });
  }
  async function showInvoice(id) {
    docLoading();
    try {
      const d = await call(sb.rpc('fn_invoice_json', { p_invoice: id }));
      if (!d) throw new Error('Invoice tidak ditemukan');
      await withPayers(d);
      setTitle(d.invoice.number, d.customer.name + ' · ' + PAY[d.invoice.status]);
      const pages = await R.drawInvoice(d); const prev = pages.preview || R.stackPages(pages); doc = { kind: 'invoice', d, pages };
      paint(prev);
      $('#docPages').textContent = pages.length > 1 ? `${pages.length} halaman` : '';
      const base = safeName(d.invoice.number.replace(/\//g, '-'));
      const proofs = d.payments.filter(p => p.proof_path);
      $('#docActs').innerHTML = `
        <button class="btn wide" data-a="pdf">Bagikan PDF</button>
        <button class="btn terra" data-a="wa">Kirim teks WA</button>
        <button class="btn ghost" data-a="png">Simpan gambar</button>
        <button class="btn light" data-a="dl">Unduh PDF</button>
        <button class="btn light" data-a="copy">Salin teks</button>
        ${d.totals.outstanding > 0 && d.invoice.doc_status !== 'void' ? '<button class="btn terra wide" data-a="pay">Catat pembayaran</button>' : ''}
        ${d.totals.outstanding > 0 && d.invoice.doc_status !== 'void' ? '<button class="btn light wide" data-a="due">Ingatkan tagihan via WA</button>' : ''}
        ${d.payments.length ? '<button class="btn light wide" data-a="rcpt">Kirim konfirmasi pembayaran</button>' : ''}
        ${proofs.length ? `<button class="btn ghost wide" data-a="proof">Lihat bukti transfer (${proofs.length})</button>` : ''}
        ${isFull() && d.invoice.doc_status !== 'void' ? '<button class="btn light wide" data-a="ses">Tambah / keluarkan isi invoice</button>' : ''}
        ${d.totals.paid <= 0 && d.invoice.doc_status !== 'void' ? '<button class="btn danger wide" data-a="void">Batalkan invoice</button>' : ''}`;
      const markSent = () => { if (d.invoice.doc_status === 'draft') sb.from('invoices').update({ status: 'sent', wa_sent_at: new Date().toISOString() }).eq('id', id).then(() => { d.invoice.doc_status = 'sent'; }); };
      $('#docActs').onclick = e => {
        const a = e.target.closest('[data-a]'); if (!a) return;
        if (a.dataset.a === 'pdf') busy(a, async () => { await shareFile(R.invoicePdf(pages), base + '.pdf', invoiceText(d)); markSent(); });
        if (a.dataset.a === 'dl') busy(a, async () => downloadBlob(R.invoicePdf(pages), base + '.pdf'));
        if (a.dataset.a === 'png') busy(a, async () => downloadBlob(await canvasBlob(prev, "image/jpeg", 0.9), base + '.jpg'));
        if (a.dataset.a === 'wa') { openWa(d.customer.phone, invoiceText(d)); markSent(); }
        if (a.dataset.a === 'copy') navigator.clipboard.writeText(invoiceText(d)).then(() => toast('Teks disalin'), () => toast('Tidak bisa menyalin', true));
        if (a.dataset.a === 'pay') openPay(id, d);
        if (a.dataset.a === 'ses') busy(a, () => invoiceSessions(id, d));
        if (a.dataset.a === 'due') { const m = overdueText(d); openWa(d.customer.phone, m); logMsg('overdue', { customer_id: d.customer.id, invoice_id: id, message: m }); }
        if (a.dataset.a === 'rcpt') { const p = d.payments[d.payments.length - 1]; const m = paidText(d, p.amount, p.paid_on, p.payer); openWa(d.customer.phone, m); logMsg('paid_receipt', { customer_id: d.customer.id, invoice_id: id, message: m }); }
        if (a.dataset.a === 'proof') busy(a, async () => {
          const urls = await Promise.all(proofs.map(p => sb.storage.from('payment-proofs').createSignedUrl(p.proof_path.replace(/^payment-proofs\//, ''), 600).then(r => r.data && r.data.signedUrl)));
          openSheet(`<h2>Bukti transfer</h2><p class="sub">${esc(d.invoice.number)}</p>${proofs.map((p, k) => `<div class="card" style="margin:0 0 10px"><b>${rp(p.amount)}</b> · ${esc(R.dShort(p.paid_on))}<br>${urls[k] ? `<img src="${esc(urls[k])}" alt="Bukti transfer" style="width:100%;border-radius:10px;margin-top:8px">` : '<small>Gambar tidak bisa dibuka</small>'}</div>`).join('')}`);
        });
        if (a.dataset.a === 'void') confirmSheet('Batalkan invoice?', 'Nomor invoice tetap tercatat dengan status batal. Sesinya bisa ditagih lagi di invoice baru.', 'Ya, batalkan', true).then(ok => {
          if (ok) busy(a, async () => { await call(sb.from('invoices').update({ status: 'void' }).eq('id', id)); toast('Invoice dibatalkan'); st.boardCache = {}; showInvoice(id); });
        });
      };
    } catch (e) { $('#docActs').innerHTML = `<div class="empty wide">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== PEMBAYARAN
  // nama pembayar per pembayaran (clinic / play with coach: tiap peserta bayar sendiri)
  async function withPayers(d) {
    const ids = (d.payments || []).map(p => p.payment_id).filter(Boolean);
    if (ids.length) { try { const r = await call(sb.from('payments').select('id,payer_name').in('id', ids)); const m = Object.fromEntries(r.map(x => [x.id, x.payer_name])); d.payments.forEach(p => { p.payer = m[p.payment_id] || null; }); } catch (e) { } }
    return d;
  }
  function participantsOf(d) {
    const set = new Set();
    (d.sessions || []).forEach(s => String(s.people || '').split(/\s*,\s*/).map(x => x.trim()).filter(Boolean).forEach(x => set.add(x)));
    return [...set];
  }
  // preset: { file } dari halaman Bukti transfer / kotak masuk
  async function openPay(invId, d, preset) {
    try { if (!d) d = await call(sb.rpc('fn_invoice_json', { p_invoice: invId })); await withPayers(d); } catch (e) { return toast(errMsg(e), true); }
    const out = Math.max(0, Number(d.totals.outstanding));
    let method = 'transfer', file = null, ocrTime = null;
    let ppl = participantsOf(d), nPeople = ppl.length;
    try { const ids = (d.sessions || []).map(x => x.session_id); if (ids.length) { const r = await call(sb.from('sessions').select('id,participant_count').in('id', ids)); nPeople = Math.max(nPeople, ...r.map(x => x.participant_count || 1)); } } catch (e) { }
    if (ppl.length < 2) ppl = [];                       // nama peserta tidak tercatat (mis. impor Reclub): isi manual
    const group = nPeople > 1 && (d.academy || []).length === 0;
    const paidBy = new Set((d.payments || []).map(p => (p.payer || '').toLowerCase()).filter(Boolean));
    const unpaid = ppl.filter(x => !paidBy.has(x.toLowerCase()));
    const left = Math.max(1, ppl.length ? unpaid.length : nPeople - paidBy.size);
    const share = group ? Math.round(out / left) : out;
    const fmt = v => (v ? Number(v).toLocaleString('id-ID') : '');
    openSheet(`
      <h2>Catat pembayaran</h2><div class="sub">${esc(d.customer.name)} · ${esc(d.invoice.number)} · sisa ${rp(out)}</div>
      <label class="field" id="pyFileF"><span>Bukti transfer <small style="font-weight:500;color:var(--muted)">nominal, tanggal, dan jam dibaca otomatis</small></span><input class="inp" type="file" id="pyFile" accept="image/*" style="padding:9px"></label>
      <img id="pyPrev" class="hidden" alt="Pratinjau bukti" style="width:100%;max-height:240px;object-fit:contain;border-radius:12px;margin:-4px 0 12px;background:#eee">
      <div id="pyOcr" class="ocrnote hidden"></div>
      ${group ? `<div class="field"><span>Dibayar oleh <small style="font-weight:500">· ${paidBy.size ? paidBy.size + ' dari ' + nPeople + ' peserta sudah bayar' : nPeople + ' peserta, bayar masing-masing'}</small></span>
        <div class="chips ${ppl.length ? '' : 'hidden'}" id="pyWho" style="margin-bottom:8px">${ppl.map(x => { const done = paidBy.has(x.toLowerCase()); return `<button type="button" class="chip ${!done && x === unpaid[0] ? 'on' : ''}" data-who="${esc(x)}" ${done ? 'style="opacity:.5"' : ''}>${done ? '✓ ' : ''}${esc(x)}</button>`; }).join('')}</div>
        <input class="inp" id="pyPayer" placeholder="Nama pembayar" value="${esc(unpaid[0] || '')}"></div>` : ''}
      <label class="field"><span>Nominal</span><input class="inp num" id="pyAmt" inputmode="numeric" style="font-size:22px" value="${fmt(group ? share : out)}"></label>
      <div class="chips" style="margin:-4px 0 14px">${group ? `<button type="button" class="chip" data-amt="${share}">Per orang ${rp(share)}</button>` : ''}<button type="button" class="chip" data-amt="${out}">${group ? 'Semua' : 'Lunas'} ${rp(out)}</button>${group ? '' : `<button type="button" class="chip" data-amt="${Math.round(out / 2)}">50%</button>`}</div>
      <div class="field"><span>Metode</span><div class="chips" id="pyMet">${[['transfer', 'Transfer'], ['qris', 'QRIS'], ['cash', 'Tunai'], ['ayo', 'AYO']].map(([k, l]) => `<button type="button" class="chip ${k === method ? 'on' : ''}" data-m="${k}">${l}</button>`).join('')}</div></div>
      <div class="grid2"><label class="field"><span>Tanggal bayar</span><input class="inp" type="date" id="pyDate" value="${today()}"></label>
      <label class="field"><span>Referensi</span><input class="inp" id="pyRef" placeholder="opsional"></label></div>
      <button class="btn terra" id="pySave">Simpan pembayaran</button>`,
      b => {
        const amt = $('#pyAmt');
        amt.addEventListener('input', () => { const v = amt.value.replace(/\D/g, ''); amt.value = fmt(v); });
        b.querySelectorAll('[data-amt]').forEach(x => x.addEventListener('click', () => { amt.value = fmt(x.dataset.amt); }));
        const metUi = () => { const noProof = method === 'ayo' || method === 'cash'; $('#pyFileF').classList.toggle('hidden', noProof); if (noProof) { $('#pyPrev').classList.add('hidden'); $('#pyOcr').classList.add('hidden'); } };
        $('#pyMet').addEventListener('click', e => { const m = e.target.closest('[data-m]'); if (!m) return; method = m.dataset.m; $$('#pyMet .chip').forEach(c => c.classList.toggle('on', c === m)); metUi(); });
        if (group) $('#pyWho').addEventListener('click', e => { const w = e.target.closest('[data-who]'); if (!w) return; $('#pyPayer').value = w.dataset.who; $$('#pyWho .chip').forEach(c => c.classList.toggle('on', c === w)); });
        const useFile = async f => {
          file = f || null; const pv = $('#pyPrev'), note = $('#pyOcr');
          if (!file) { pv.classList.add('hidden'); note.classList.add('hidden'); return; }
          pv.src = URL.createObjectURL(file); pv.classList.remove('hidden');
          if (!window.GGOcr) return;
          note.className = 'ocrnote busy'; note.innerHTML = '<span class="spin" style="width:14px;height:14px;vertical-align:-2px"></span> Membaca bukti transfer…';
          try {
            const r = await window.GGOcr.read(file);
            if (file !== f) return;
            const got = [];
            if (r.amount) { amt.value = fmt(r.amount); got.push('<b>' + rp(r.amount) + '</b>'); }
            if (r.date) { $('#pyDate').value = r.date; got.push(esc(R.dMid(r.date))); }
            if (r.time) { ocrTime = r.time; got.push(esc(hm(r.time))); }
            if (r.reference && !$('#pyRef').value) { $('#pyRef').value = r.reference; got.push('ref ' + esc(r.reference)); }
            method = 'transfer'; $$('#pyMet .chip').forEach(c => c.classList.toggle('on', c.dataset.m === 'transfer'));
            note.className = 'ocrnote';
            note.innerHTML = got.length ? `Terbaca: ${got.join(' · ')}.${r.amount && r.amount !== out ? ` <b>Beda dengan sisa tagihan ${rp(out)}.</b>` : ''} Cek lagi sebelum simpan.` : 'Nominal dan tanggal tidak terbaca. Isi manual.';
          } catch (e) { note.className = 'ocrnote'; note.textContent = 'Bukti tidak bisa dibaca otomatis. Isi manual.'; }
        };
        $('#pyFile').addEventListener('change', e => useFile(e.target.files[0]));
        if (preset && preset.file) useFile(preset.file);
        $('#pySave').addEventListener('click', e => busy(e.currentTarget, async () => {
          const amount = Number(amt.value.replace(/\D/g, ''));
          if (!amount) throw new Error('Isi nominal pembayaran');
          // baca semua isian dulu: sheet konfirmasi di bawah menggantikan form ini
          const dt = $('#pyDate').value || today();
          const refTxt = $('#pyRef').value.trim() || null;
          const payer = group ? ($('#pyPayer').value.trim() || null) : null;
          if (amount > out && !(await confirmSheet('Nominal melebihi sisa', `Kelebihan ${rp(amount - out)} akan disimpan sebagai saldo customer.`, 'Lanjut'))) return openPay(invId, d, preset);
          let path = null;
          if (file && !['ayo', 'cash'].includes(method)) {
            const blob = await shrink(file);
            path = `${dt.slice(0, 4)}/${dt.slice(5, 7)}/${crypto.randomUUID ? crypto.randomUUID() : Date.now()}.jpg`;
            const up = await sb.storage.from('payment-proofs').upload(path, blob, { contentType: 'image/jpeg' });
            if (up.error) throw up.error;
            path = 'payment-proofs/' + up.data.path;   // server menentukan nama berkas
          }
          const paidAt = ocrTime ? `${dt}T${ocrTime}:00+07:00` : dt === today() ? new Date().toISOString() : `${dt}T12:00:00+07:00`;
          const pid = await call(sb.rpc('fn_record_payment', { p_customer: d.customer.id, p_amount: amount, p_method: method, p_invoice: invId, p_paid_at: paidAt, p_reference: refTxt, p_proof_path: path, p_as_package_deposit: null }));
          if (payer && pid) await sb.from('payments').update({ payer_name: payer }).eq('id', pid);
          st.boardCache = {};
          if (preset && preset.done) preset.done();
          const d2 = await call(sb.rpc('fn_invoice_json', { p_invoice: invId })).catch(() => null);
          const lunas = d2 ? d2.totals.outstanding <= 0 : amount >= out;
          if (location.hash !== '#/invoice/' + invId) location.hash = '#/invoice/' + invId; else showInvoice(invId);
          setTimeout(() => openSheet(`<h2>${lunas ? 'Lunas' : 'Pembayaran tersimpan'}</h2><p class="sub">${rp(amount)} dari ${esc(payer || d.customer.name)}${lunas ? '' : ` · sisa ${rp(d2 ? d2.totals.outstanding : out - amount)}`}</p>
            ${group && !lunas ? '<button class="btn terra" data-a="next" style="margin-bottom:8px">Catat peserta berikutnya</button>' : ''}
            ${(d.customer.phone || group) && d2 ? '<button class="btn" data-a="wa">Kirim konfirmasi ke WhatsApp</button>' : ''}<button class="btn ghost" data-a="x" style="margin-top:8px">Selesai</button>`,
            sb2 => sb2.addEventListener('click', ev => {
              const x = ev.target.closest('[data-a]'); if (!x) return; closeSheet();
              if (x.dataset.a === 'next') return openPay(invId);
              if (x.dataset.a === 'wa') { const m = paidText(d2, amount, dt, payer); openWa(group ? '' : d.customer.phone, m); logMsg('paid_receipt', { customer_id: d.customer.id, invoice_id: invId, message: m }); }
            })), 450);
        }));
      });
  }
  async function shrink(file) {
    try {
      const bmp = await createImageBitmap(file); const s = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
      const c = document.createElement('canvas'); c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height); return await canvasBlob(c, 'image/jpeg', 0.82);
    } catch (e) { return file; }
  }

  // =================================================================== TAGIHAN
  async function loadBills() {
    const list = $('#billList'); list.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      let q = sb.from('v_invoice_balance').select('invoice_id,number,customer,customer_id,issued_on,due_on,invoice_status,total,paid,outstanding,pay_status').neq('invoice_status', 'void');
      if (st.bill.f === 'open') q = q.in('pay_status', ['belum_bayar', 'dp']);
      if (st.bill.f === 'lunas') q = q.eq('pay_status', 'lunas');
      const term = st.bill.q.replace(/[,()%*]/g, ' ').trim();
      if (term) q = q.or(`customer.ilike.*${term}*,number.ilike.*${term}*`);
      const rows = await call(q.order('issued_on', { ascending: false }).order('number', { ascending: false }).limit(200));
      const outSum = rows.reduce((a, r) => a + Math.max(0, Number(r.outstanding)), 0);
      $('#billOut').textContent = rp(outSum); $('#billCount').textContent = `${rows.length} invoice`;
      const now = today();
      list.innerHTML = rows.length ? rows.map(r => `<button class="item" data-inv="${r.invoice_id}">
        <div class="bd"><b>${esc(r.customer)}</b><span>${esc(r.number)} · ${esc(R.dShort(r.issued_on))}</span>
        ${r.pay_status !== 'lunas' && r.due_on ? `<span style="color:${r.due_on < now ? 'var(--bad)' : 'var(--muted)'}">jatuh tempo ${esc(R.dShort(r.due_on))}</span>` : ''}</div>
        <div class="rt"><span class="num">${rp(r.pay_status === 'lunas' ? r.total : r.outstanding)}</span><span class="pill ${r.pay_status}">${PAY[r.pay_status]}</span></div></button>`).join('')
        : '<div class="empty">Tidak ada invoice di daftar ini.</div>';
    } catch (e) { list.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  $('#billList').addEventListener('click', e => { const b = e.target.closest('[data-inv]'); if (b) location.hash = '#/invoice/' + b.dataset.inv; });
  $('#billSeg').addEventListener('click', e => { const b = e.target.closest('[data-f]'); if (!b) return; st.bill.f = b.dataset.f; $$('#billSeg button').forEach(x => x.classList.toggle('on', x === b)); loadBills(); });
  $('#billQ').addEventListener('input', debounce(() => { st.bill.q = $('#billQ').value; loadBills(); }, 300));
  $('#newInvBtn').addEventListener('click', () => newInvoice());

  // daftar pilihan invoice gabungan: sesi & paket Academy yang belum lunas
  // (belum ditagih → tercentang; sudah ada di invoice lain → tidak tercentang, tertulis nomor invoicenya)
  const candRows = (rows, enrs) => {
    enrs = enrs || [];
    const chip = g => `<button type="button" class="chip" data-all="${g}" style="min-height:32px;padding:4px 10px;font-size:12px">Pilih semua</button>`;
    const src = n => n ? `<br><small style="color:var(--terra)">di ${esc(n)}</small>` : '';
    const row = (s, on) => `<label class="checkrow"><input type="checkbox" data-ses value="${s.session_id}" ${on ? 'checked' : ''}><div><b>${esc(R.dMid(s.session_date))} · ${hm(s.start_time)}–${hm(s.end_time)}</b>${esc(shortClass(s.class_name))} · ${esc(s.court)}${s.status === 'done' ? ' · selesai' : ''}${src(s.invoice_number)}</div><span class="num">${rp(s.outstanding)}</span></label>`;
    const erow = x => `<label class="checkrow"><input type="checkbox" data-enr value="${x.enrollment_id}" ${x.invoice_id ? '' : 'checked'}><div><b>Academy ${esc(x.plan)}${x.batch_label ? ' · ' + esc(x.batch_label) : ''}</b>${esc(R.dShort(x.starts_on))} – ${esc(R.dShort(x.ends_on))}${src(x.invoice_number)}</div><span class="num">${rp(x.outstanding)}</span></label>`;
    const free = rows.filter(s => !s.invoice_id), other = rows.filter(s => s.invoice_id);
    return (free.length ? `<div class="sec">Sesi belum ditagih ${chip('free')}</div><div data-g="free">${free.map(s => row(s, true)).join('')}</div>` : '')
      + (other.length ? `<div class="sec">Sesi di invoice lain, belum lunas ${chip('other')}</div><div data-g="other">${other.map(s => row(s, false)).join('')}</div>` : '')
      + (enrs.length ? `<div class="sec">Paket Academy belum lunas ${enrs.length > 1 ? chip('acad') : ''}</div><div data-g="acad">${enrs.map(erow).join('')}</div>` : '')
      + (other.length || enrs.some(x => x.invoice_id) ? `<p class="hint" style="margin:4px 0 10px">Item yang dipilih dari invoice lain pindah ke invoice ini. Invoice asalnya otomatis dibatalkan kalau sudah kosong. Pembayaran yang sudah masuk tetap terhitung.</p>` : '');
  };
  const candWire = body => body.querySelectorAll('[data-all]').forEach(c => c.addEventListener('click', () => {
    const boxes = body.querySelectorAll(`[data-g="${c.dataset.all}"] input[type=checkbox]`); const on = [...boxes].some(x => !x.checked); boxes.forEach(x => x.checked = on);
  }));
  const candPicked = body => ({ ses: [...body.querySelectorAll('input[data-ses]:checked')].map(x => x.value), enr: [...body.querySelectorAll('input[data-enr]:checked')].map(x => x.value) });
  const voidNote = v => (v && v.length ? ` · ${v.join(', ')} dibatalkan karena sudah digabung` : '');

  function newInvoice(cust) {
    openSheet(`<h2>Invoice gabungan</h2><p class="sub">Gabungkan sesi coaching / sewa dan paket Academy, termasuk yang sudah punya invoice sendiri, dalam satu invoice.</p>
      ${cust ? `<div class="picked" style="margin:0 0 14px"><b>${esc(cust.full_name)}</b><button type="button" data-a="ganti">Ganti</button></div><div id="niBody"><div class="empty"><span class="spin"></span></div></div>`
        : `<input class="inp" id="niQ" placeholder="Cari customer"><div id="niRes" class="cust-results hidden"></div>`}`,
      async b => {
        if (!cust) {
          $('#niQ').addEventListener('input', debounce(() => custSearch($('#niQ').value, '#niRes', c => newInvoice(c), false), 250));
          setTimeout(() => $('#niQ').focus(), 250); return;
        }
        b.querySelector('[data-a="ganti"]').addEventListener('click', () => newInvoice());
        try {
          const [ses, enrs] = await Promise.all([
            call(sb.rpc('fn_invoice_candidates', { p_customer: cust.id, p_exclude: null })),
            call(sb.rpc('fn_invoice_enroll_candidates', { p_customer: cust.id, p_exclude: null }))
          ]);
          const body = $('#niBody');
          if (!ses.length && !enrs.length) { body.innerHTML = '<div class="empty">Tidak ada sesi atau paket Academy yang belum lunas.</div>'; return; }
          const first = ses.find(s => !s.invoice_id) || ses[0];
          body.innerHTML = candRows(ses, enrs)
            + `<label class="field" style="margin-top:14px"><span>Jatuh tempo</span><input class="inp" type="date" id="niDue" value="${first && first.session_date > today() ? first.session_date : addDays(today(), 3)}"></label>
              <button class="btn terra" id="niMake">Buat invoice</button>`;
          candWire(body);
          $('#niMake').addEventListener('click', e => busy(e.currentTarget, async () => {
            const k = candPicked(body);
            if (!k.ses.length && !k.enr.length) throw new Error('Pilih minimal satu sesi atau paket');
            const r = await call(sb.rpc('fn_create_combined_invoice', { p_customer: cust.id, p_session_ids: k.ses.length ? k.ses : null, p_enrollment_ids: k.enr.length ? k.enr : null, p_due_on: $('#niDue').value || null }));
            if (r.error) throw new Error(r.error);
            st.boardCache = {}; closeSheet(); toast('Invoice dibuat' + voidNote(r.voided)); location.hash = '#/invoice/' + r.invoice_id;
          }));
        } catch (e) { $('#niBody').innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
      });
  }

  // tambah / keluarkan sesi & paket Academy pada invoice yang sudah ada
  async function invoiceSessions(id, d) {
    const cur = d.sessions || [];
    let acad = [];
    try { acad = await call(sb.from('invoice_items').select('enrollment_id, description').eq('invoice_id', id).not('enrollment_id', 'is', null)); } catch (e) { }
    const n = cur.length + acad.length, out = attr => n > 1 ? `<button type="button" class="chip" ${attr} style="min-height:32px;padding:4px 10px;font-size:12px;color:var(--bad)">Keluarkan</button>` : '';
    openSheet(`<h2>Isi invoice</h2><p class="sub">${esc(d.invoice.number)} · ${esc(d.customer.name)}</p>
      <div class="sec">Di invoice ini</div>
      ${cur.map(s => `<div class="checkrow"><div><b>${esc(R.dMid(s.date))} · ${hm(s.start)}–${hm(s.end)}</b>${esc(shortClass(s.class))} · ${esc(s.court)}</div>${out(`data-out="${s.session_id}"`)}</div>`).join('')}
      ${acad.map(a => `<div class="checkrow"><div><b>Academy ${esc(a.description)}</b></div>${out(`data-oute="${a.enrollment_id}"`)}</div>`).join('')}
      ${n ? '' : '<p class="hint">Belum ada isi.</p>'}
      <div id="isAdd"><div class="empty"><span class="spin"></span></div></div>`,
      async b => {
        b.querySelectorAll('[data-out],[data-oute]').forEach(x => x.addEventListener('click', () => busy(x, async () => {
          const r = await call(sb.rpc('fn_invoice_remove_item', { p_invoice: id, p_session: x.dataset.out || null, p_enrollment: x.dataset.oute || null }));
          if (r.error) throw new Error(r.error);
          toast('Dikeluarkan dari invoice. Bisa ditagih lagi di invoice lain.'); st.boardCache = {}; closeSheet(); showInvoice(id);
        })));
        const box = $('#isAdd');
        try {
          const [ses, enrs] = await Promise.all([
            call(sb.rpc('fn_invoice_candidates', { p_customer: d.customer.id, p_exclude: id })),
            call(sb.rpc('fn_invoice_enroll_candidates', { p_customer: d.customer.id, p_exclude: id }))
          ]);
          if (!ses.length && !enrs.length) { box.innerHTML = '<p class="hint" style="margin-top:12px">Tidak ada sesi atau paket Academy lain milik customer ini yang belum lunas.</p>'; return; }
          box.innerHTML = candRows(ses, enrs) + '<button class="btn terra" id="isSave" style="margin-top:6px">Tambahkan ke invoice ini</button>';
          candWire(box);
          $('#isSave').addEventListener('click', e => busy(e.currentTarget, async () => {
            const k = candPicked(box);
            if (!k.ses.length && !k.enr.length) throw new Error('Pilih minimal satu sesi atau paket');
            const r = await call(sb.rpc('fn_invoice_add_items', { p_invoice: id, p_session_ids: k.ses.length ? k.ses : null, p_enrollment_ids: k.enr.length ? k.enr : null }));
            if (r.error) throw new Error(r.error);
            toast(`${r.added} item ditambahkan` + voidNote(r.voided)); st.boardCache = {}; closeSheet(); showInvoice(id);
          }));
        } catch (e) { box.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
      });
  }

  // =================================================================== BOOKING BERULANG
  const HARI = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  const isoDow = s => { const [y, m, d] = s.split('-').map(Number); return (new Date(y, m - 1, d).getDay() + 6) % 7 + 1; };
  const nextDow = (from, dow) => addDays(from, (dow - isoDow(from) + 7) % 7);
  let recCache = [];
  async function loadRecurring() {
    const el = $('#recList'); el.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      recCache = await call(sb.rpc('fn_recurring_list'));
      if (!recCache.length) { el.innerHTML = '<div class="empty">Belum ada booking berulang.</div>'; return; }
      el.innerHTML = recCache.map(r => `<button class="item ${r.active ? '' : 'dim'}" data-rule="${r.id}">
        <div class="tm"><b>${esc(HARI[r.weekday].slice(0, 3))}</b><small>${hm(r.start)}–${hm(r.end)}</small></div>
        <div class="bd"><b>${esc(r.notes || r.customer)}</b><span>${esc(short(r.class))} · ${esc(r.court)}${r.coach ? ' · ' + esc(r.coach.replace('Coach ', '')) : ''}</span>
        <span>${r.active ? `${r.upcoming} sesi ke depan · jadwal dibuat s/d ${r.last_date ? esc(R.dShort(r.last_date)) : '-'}` : 'Dihentikan ' + (r.valid_to ? esc(R.dShort(r.valid_to)) : '')}</span></div>
        <div class="rt"><span class="pill ${r.active ? 'on' : 'off'}">${r.active ? 'Aktif' : 'Berhenti'}</span></div></button>`).join('');
    } catch (e) { el.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  $('#recList').addEventListener('click', e => { const b = e.target.closest('[data-rule]'); if (b) openRule(recCache.find(r => r.id === b.dataset.rule)); });
  function openRule(r) {
    const ext = addDays(r.last_date && r.last_date > today() ? r.last_date : today(), 28);
    openSheet(`<h2>${esc(r.notes || r.customer)}</h2><div class="sub">Setiap ${esc(HARI[r.weekday])} · ${hm(r.start)}–${hm(r.end)}</div>
      <dl class="kv"><dt>Customer</dt><dd>${esc(r.customer)}</dd><dt>Kelas</dt><dd>${esc(r.class)}</dd><dt>Court</dt><dd>${esc(r.court)}</dd>
      ${r.coach ? `<dt>Coach</dt><dd>${esc(r.coach)}</dd>` : ''}${r.people ? `<dt>Peserta</dt><dd>${esc(r.people)}</dd>` : ''}
      <dt>Berlaku</dt><dd>${esc(R.dShort(r.valid_from))} – ${r.valid_to ? esc(R.dShort(r.valid_to)) : 'tanpa batas'}</dd>
      <dt>Ball boy</dt><dd>${r.use_ballboy ? 'Ya' : 'Tidak'}</dd><dt>Jadwal</dt><dd>${r.upcoming} sesi ke depan${r.conflicts ? ` · ${r.conflicts} tanggal dilewati karena bentrok` : ''}</dd></dl>
      ${r.booking_id ? '<button class="btn light" data-a="tiket" style="margin-bottom:10px">Tiket & invoice</button>' : ''}
      ${r.active ? `<div class="sec">Perpanjang jadwal</div>
        <div class="row" style="align-items:center"><input class="inp" type="date" id="rExt" value="${ext}"><button class="btn sm" data-a="ext">Buat sampai tanggal ini</button></div>
        <div class="sec">Hentikan</div>
        <div class="row" style="align-items:center"><input class="inp" type="date" id="rStop" value="${today()}"><button class="btn sm danger" data-a="stop" style="width:auto">Hentikan setelah ini</button></div>
        <p class="hint" style="margin-top:8px">Sesi terjadwal sesudah tanggal itu otomatis dibatalkan.</p>` : ''}`,
      b => b.addEventListener('click', async e => {
        const a = e.target.closest('[data-a]'); if (!a) return;
        if (a.dataset.a === 'tiket') return (location.hash = '#/tiket/' + r.booking_id);
        const until = a.dataset.a === 'ext' ? $('#rExt').value : $('#rStop').value;
        if (a.dataset.a === 'stop' && !(await confirmSheet('Hentikan booking berulang?', `Sesi setelah ${R.dShort(until)} dibatalkan.`, 'Ya, hentikan', true))) return openRule(r);
        const code = await needCode('Masukkan kode staf untuk mengubah booking berulang.');
        const btn = $('#sheet [data-a="' + a.dataset.a + '"]') || a;
        await busy(btn, async () => {
          const res = await rpcCoded('fn_recurring_action', { p_code: null, p_rule: r.id, p_action: a.dataset.a === 'ext' ? 'extend' : 'stop', p_until: until });
          st.boardCache = {}; closeSheet();
          toast(a.dataset.a === 'ext' ? `${res.created} sesi baru dibuat${res.conflicts.length ? `, ${res.conflicts.length} bentrok dilewati` : ''}` : `Dihentikan. ${res.cancelled} sesi dibatalkan.`);
          loadRecurring();
        });
      }));
  }
  // ---- form baru
  const rc = {};
  let rcCust = null;
  function rcShow() {
    gate('#rcLock', '#rcForm', 'Booking berulang', 'Masukkan kode staf admin atau front office.', d => {
      const f = $('#rcForm');
      if (!f.dataset.ready) { rcBuild(); f.dataset.ready = 1; }
      $('#rcStaff').innerHTML = staffBar(d); rcRender();
    });
  }
  function rcBuild() {
    Object.assign(rc, { weekday: isoDow(today()), start: '19:00', end: '21:00', classId: '', coach: '', court: '', from: today(), to: '', count: 1, bb: false });
    $('#rcForm').innerHTML = `<div class="staffbar" id="rcStaff"></div>
      <div class="group"><h3><i>1</i>Jadwal tetap</h3>
        <label class="field"><span>Setiap hari</span><select class="inp" id="rcDay">${HARI.slice(1).map((h, i) => `<option value="${i + 1}">${h}</option>`).join('')}</select></label>
        <div class="grid2"><label class="field"><span>Jam mulai</span><select class="inp" id="rcStart"></select></label><label class="field"><span>Jam selesai</span><select class="inp" id="rcEnd"></select></label></div>
        <label class="field"><span>Jenis kelas</span><select class="inp" id="rcClass"></select></label>
        <label class="field" id="rcCoachF"><span>Coach</span><select class="inp" id="rcCoach"></select></label>
        <label class="field"><span>Court</span><select class="inp" id="rcCourt"></select></label>
        <div class="grid2"><label class="field"><span>Mulai tanggal</span><input class="inp" type="date" id="rcFrom"></label><label class="field"><span>Sampai (boleh kosong)</span><input class="inp" type="date" id="rcTo"></label></div>
      </div>
      <div class="group"><h3><i>2</i>Peserta</h3><div id="rcCust"></div>
        <label class="field" id="rcCountF"><span>Jumlah peserta</span><select class="inp" id="rcCount"></select></label>
        <label class="switch"><span>Pakai ball boy<small>dibagikan dari shift</small></span><input type="checkbox" id="rcBb"></label>
        <label class="field"><span>Nama jadwal / catatan</span><input class="inp" id="rcNotes" placeholder="mis. Reguler 3, Selasa Malam Vita"></label>
      </div>
      <div class="okbox hidden" id="rcQuote"></div><div id="rcWarn"></div>
      <button class="btn terra" type="button" id="rcSave">Simpan & buat jadwal</button>
      <p class="hint" style="margin-top:10px">Jadwal dibuat 4 minggu ke depan, atau sampai tanggal selesai bila lebih dekat. Tanggal yang bentrok dilewati dan dilaporkan.</p>`;
    rcCust = custBox($('#rcCust'), { nameLabel: 'Nama customer / penanggung jawab' });
    const on = (id, ev, fn) => $(id).addEventListener(ev, fn);
    on('#rcDay', 'change', e => { rc.weekday = +e.target.value; rc.from = nextDow(rc.from < today() ? today() : rc.from, rc.weekday); rcRender(); });
    on('#rcStart', 'change', e => { const dur = toMin(rc.end) - toMin(rc.start); rc.start = e.target.value; rc.end = toHM(Math.min(DAY1, toMin(rc.start) + (dur > 0 ? dur : 60))); rcRender(); });
    on('#rcEnd', 'change', e => { rc.end = e.target.value; rcRender(); });
    on('#rcClass', 'change', e => { rc.classId = e.target.value; const c = ref.classes.find(x => x.id === rc.classId); if (c) { rc.end = toHM(Math.min(DAY1, toMin(rc.start) + c.default_duration_min)); rc.count = isSize(c) ? c.max_participants : 1; if (c.category === 'rental') rc.coach = ''; } rcRender(); });
    on('#rcCoach', 'change', e => { rc.coach = e.target.value; rcRender(); });
    on('#rcCourt', 'change', e => { rc.court = e.target.value; rcRender(); });
    on('#rcFrom', 'change', e => { rc.from = e.target.value; if (rc.from) rc.weekday = isoDow(rc.from); rcRender(); });
    on('#rcTo', 'change', e => { rc.to = e.target.value; });
    on('#rcCount', 'change', e => { rc.count = +e.target.value; rcRender(); });
    on('#rcBb', 'change', e => { rc.bb = e.target.checked; rcRender(); });
    on('#rcSave', 'click', e => rcSave(e.currentTarget));
    rc.from = nextDow(today(), rc.weekday);
  }
  const rcQuote = debounce(async () => {
    const c = ref.classes.find(x => x.id === rc.classId), box = $('#rcQuote');
    if (!c || (c.uses_coach && c.category !== 'rental' && !rc.coach) || !(toMin(rc.end) > toMin(rc.start))) return box.classList.add('hidden');
    try {
      const r = (await call(sb.rpc('fn_quote_session', { p_class: c.id, p_customer: rcCust.customer() ? rcCust.customer().id : null, p_date: rc.from, p_start: rc.start, p_end: rc.end, p_participants: c.category === 'rental' ? 1 : rc.count, p_coach: rc.coach || null, p_ballboy: null, p_package: null, p_use_ballboy: rc.bb, p_scheme: null })))[0];
      box.innerHTML = c.category === 'academy' ? 'Sesi Academy ditagih lewat paket, bukan per sesi.' : `Perkiraan <b>${rp(r.total)}</b> per sesi${rc.count > 1 ? ` · ${rp(r.total / rc.count)} per orang` : ''}`;
      box.classList.remove('hidden');
    } catch (e) { box.innerHTML = esc(errMsg(e)); box.classList.remove('hidden'); }
  }, 300);
  function rcRender() {
    const c = ref.classes.find(x => x.id === rc.classId), rental = c && c.category === 'rental';
    $('#rcDay').value = rc.weekday;
    $('#rcStart').innerHTML = timeOptions(DAY0, DAY1 - 30, rc.start); $('#rcEnd').innerHTML = timeOptions(DAY0 + 30, DAY1, rc.end);
    $('#rcClass').innerHTML = classOptions(rc.classId);
    $('#rcCoachF').classList.toggle('hidden', !c || rental || !c.uses_coach);
    if (c && !rental) $('#rcCoach').innerHTML = coachOptions(c, rc.coach, rc.from);
    $('#rcCourt').innerHTML = `<option value="">Pilih court</option>` + ref.courts.map(x => `<option value="${x.id}" ${x.id === rc.court ? 'selected' : ''}>${esc(x.name)}</option>`).join('') + (c && c.category === 'academy' ? `<option value="" >Off-Court (gym)</option>` : '');
    $('#rcFrom').value = rc.from; $('#rcTo').value = rc.to;
    const max = c ? c.max_participants : 1;
    $('#rcCountF').classList.toggle('hidden', !c || rental);
    $('#rcCount').innerHTML = Array.from({ length: max }, (_, i) => `<option value="${i + 1}" ${i + 1 === rc.count ? 'selected' : ''}>${i + 1} orang</option>`).join('');
    $('#rcBb').checked = rc.bb;
    $('#rcWarn').innerHTML = toMin(rc.end) > toMin(rc.start) ? '' : '<div class="warnbox">Jam selesai harus setelah jam mulai.</div>';
    rcQuote();
  }
  async function rcSave(btn) {
    const c = ref.classes.find(x => x.id === rc.classId), d = desk;
    if (!d) return route();
    if (!c) return toast('Pilih jenis kelas', true);
    if (c.uses_coach && c.category !== 'rental' && !rc.coach) return toast('Pilih coach', true);
    if (['rental', 'coaching'].includes(c.category) && !rc.court) return toast('Pilih court', true);
    if (!rcCust.ok()) return toast('Isi nama customer', true);
    await busy(btn, async () => {
      const p = Object.assign({ code: null, class_type_id: c.id, weekday: rc.weekday, start: rc.start, end: rc.end, court_id: rc.court || null, coach_id: rc.coach || null,
        participant_count: c.category === 'rental' ? 1 : rc.count, use_ballboy: rc.bb, valid_from: rc.from, valid_to: rc.to || null, notes: $('#rcNotes').value.trim() || null }, rcCust.get());
      const r = await rpcCoded('fn_save_recurring_rule', { p });
      st.boardCache = {};
      openSheet(`<div class="okbox" style="font-size:15px"><b>Booking berulang tersimpan</b><br>${r.created} sesi dibuat sampai ${esc(R.dShort(r.until))} · oleh ${esc(r.by)}</div>
        ${r.conflicts.length ? `<div class="warnbox">Dilewati karena bentrok: ${r.conflicts.map(esc).join(', ')}</div>` : ''}
        <div class="grid2"><button class="btn ghost" data-a="list">Ke daftar</button><button class="btn" data-a="lagi">Buat lagi</button></div>`,
        b => b.addEventListener('click', e => { const a = e.target.closest('[data-a]'); if (!a) return; closeSheet(); if (a.dataset.a === 'list') location.hash = '#/berulang'; else { rcCust.reset(); $('#rcNotes').value = ''; window.scrollTo(0, 0); } }));
    });
  }

  // =================================================================== PAKET ACADEMY
  let enrCache = [];
  async function loadEnrollments() {
    const el = $('#enrList'); el.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      enrCache = await call(sb.rpc('fn_enrollment_list', { p_from: null }));
      if (!enrCache.length) { el.innerHTML = '<div class="empty">Belum ada murid Academy yang aktif.</div>'; return; }
      el.innerHTML = enrCache.map(x => {
        const pct = x.quota ? Math.min(100, Math.round(x.done / x.quota * 100)) : 0, ended = x.ends_on < today();
        return `<button class="item ${ended ? 'dim' : ''}" data-enr="${x.enrollment_id}"><div class="bd"><b>${esc(x.student)}</b>
          <span>${esc(x.plan)}${x.batch ? ' · ' + esc(x.batch) : ''}</span><span>${esc(R.dShort(x.starts_on))} – ${esc(R.dShort(x.ends_on))} · ${x.done}/${x.quota} sesi</span>
          <div class="prog"><i style="width:${pct}%"></i></div></div>
          <div class="rt"><span class="num">${rp(x.price)}</span><span class="pill ${x.pay_status}">${PAY[x.pay_status]}</span></div></button>`;
      }).join('');
    } catch (e) { el.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  $('#enrList').addEventListener('click', e => {
    const b = e.target.closest('[data-enr]'); if (!b) return; const x = enrCache.find(r => r.enrollment_id === b.dataset.enr);
    openSheet(`<h2>${esc(x.student)}</h2><div class="sub">${esc(x.plan)}${x.batch ? ' · ' + esc(x.batch) : ''}</div>
      <dl class="kv"><dt>Periode</dt><dd>${esc(R.dShort(x.starts_on))} – ${esc(R.dShort(x.ends_on))}</dd><dt>Sesi</dt><dd>${x.done} selesai dari ${x.quota}, sisa ${x.left}</dd>
      ${x.phone ? `<dt>WhatsApp</dt><dd><a href="${esc(waLink(x.phone, ''))}" target="_blank" rel="noopener">0${esc(x.phone.replace(/^62/, ''))}</a></dd>` : ''}</dl>
      <div class="money"><div><span>Harga</span><b>${rp(x.price)}</b></div><div><span>Dibayar</span><b style="color:var(--ok)">${rp(x.paid)}</b></div><div><span>Sisa</span><b>${rp(Math.max(0, x.outstanding))}</b></div></div>
      <button class="btn ${x.outstanding > 0 ? 'terra' : ''}" data-a="inv">${x.invoice_id ? 'Buka invoice' : 'Buat invoice paket'}</button>`,
      body => body.addEventListener('click', ev => {
        const a = ev.target.closest('[data-a]'); if (!a) return;
        busy(a, async () => {
          const id = x.invoice_id || await call(sb.rpc('fn_create_invoice', { p_customer: x.customer_id, p_session_ids: null, p_enrollment: x.enrollment_id, p_due_on: x.starts_on > today() ? x.starts_on : today(), p_notes: null, p_issued_on: today() }));
          location.hash = '#/invoice/' + id;
        });
      }));
  });
  const ac = {};
  let acCust = null;
  function acShow() {
    gate('#acLock', '#acForm', 'Daftar paket Academy', 'Masukkan kode staf admin atau front office.', async d => {
      if (!$('#acForm').dataset.ready) { acBuild(); $('#acForm').dataset.ready = 1; }
      $('#acStaff').innerHTML = staffBar(d);
      try { ac.rules = (await call(sb.rpc('fn_recurring_list'))).filter(r => r.active && r.category === 'academy'); } catch (e) { ac.rules = []; }
      acRender();
    });
  }
  function acBuild() {
    Object.assign(ac, { plan: '', start: today(), end: '', endManual: false, dueManual: false, rules: [], picked: new Set() });
    $('#acForm').innerHTML = `<div class="staffbar" id="acStaff"></div>
      <div class="group"><h3><i>1</i>Paket</h3>
        <label class="field"><span>Paket Academy</span><select class="inp" id="acPlan"></select></label>
        <label class="field"><span>Nama batch</span><input class="inp" id="acBatch" placeholder="mis. Reguler 3" list="acBatches"><datalist id="acBatches"></datalist></label>
        <div class="grid2"><label class="field"><span>Mulai</span><input class="inp" type="date" id="acStart"></label><label class="field"><span>Selesai</span><input class="inp" type="date" id="acEnd"></label></div>
        <div class="grid2"><label class="field"><span>Kuota sesi</span><input class="inp" id="acQuota" inputmode="numeric"></label><label class="field"><span>Harga</span><input class="inp num" id="acPrice" inputmode="numeric"></label></div>
        <label class="field hidden" id="acReasonF"><span>Alasan harga khusus</span><select class="inp" id="acReason"></select></label>
      </div>
      <div class="group"><h3><i>2</i>Murid</h3><div id="acCust"></div></div>
      <div class="group"><h3><i>3</i>Jadwal batch</h3><div id="acRules"></div></div>
      <div class="group"><h3><i>4</i>Tagihan</h3>
        <label class="switch"><span>Buat invoice paket sekarang<small>bisa dibayar lunas atau DP</small></span><input type="checkbox" id="acInv" checked></label>
        <label class="field" id="acDueF"><span>Jatuh tempo</span><input class="inp" type="date" id="acDue"></label>
        <label class="field"><span>Catatan</span><input class="inp" id="acNotes" placeholder="opsional"></label>
      </div>
      <button class="btn terra" type="button" id="acSave">Daftarkan</button><div style="height:12px"></div>`;
    acCust = custBox($('#acCust'), { nameLabel: 'Nama murid' });
    $('#acReason').innerHTML = '<option value="">-</option>' + ref.reasons.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    $('#acPlan').addEventListener('change', e => { ac.plan = e.target.value; const p = ref.plans.find(x => x.id === ac.plan); if (p) { $('#acQuota').value = p.sessions_per_month; $('#acPrice').value = Number(p.standard_price).toLocaleString('id-ID'); } if (!ac.endManual) ac.end = ''; acRender(); });
    $('#acStart').addEventListener('change', e => { ac.start = e.target.value; if (!ac.endManual) ac.end = ''; acRender(); });
    $('#acEnd').addEventListener('change', e => { ac.end = e.target.value; ac.endManual = true; });
    $('#acPrice').addEventListener('input', e => { const v = e.target.value.replace(/\D/g, ''); e.target.value = v ? Number(v).toLocaleString('id-ID') : ''; acRender(); });
    $('#acDue').addEventListener('change', () => { ac.dueManual = true; });
    $('#acInv').addEventListener('change', () => $('#acDueF').classList.toggle('hidden', !$('#acInv').checked));
    $('#acRules').addEventListener('change', e => { const x = e.target.closest('input[type=checkbox]'); if (!x) return; x.checked ? ac.picked.add(x.value) : ac.picked.delete(x.value); });
    $('#acSave').addEventListener('click', e => acSave(e.currentTarget));
  }
  function acRender() {
    const p = ref.plans.find(x => x.id === ac.plan);
    $('#acPlan').innerHTML = '<option value="">Pilih paket</option>' + ref.plans.map(x => `<option value="${x.id}" ${x.id === ac.plan ? 'selected' : ''}>${esc(x.name)} · ${rp(x.standard_price)}</option>`).join('');
    if (!ac.end && p && ac.start) { const [y, m, d] = ac.start.split('-').map(Number); ac.end = ymd(new Date(y, m - 1 + (p.duration_months || 1), d - 1)); }
    $('#acStart').value = ac.start; $('#acEnd').value = ac.end || '';
    if (!ac.dueManual) $('#acDue').value = ac.start > today() ? ac.start : today();
    const price = Number(($('#acPrice').value || '').replace(/\D/g, ''));
    $('#acReasonF').classList.toggle('hidden', !p || !price || price >= Number(p.standard_price));
    $('#acBatches').innerHTML = [...new Set(ac.rules.map(r => r.notes).filter(Boolean))].map(n => `<option value="${esc(n)}">`).join('');
    $('#acRules').innerHTML = ac.rules.length ? ac.rules.map(r => `<label class="checkrow"><input type="checkbox" value="${r.id}" ${ac.picked.has(r.id) ? 'checked' : ''}>
        <div><b>${esc(HARI[r.weekday])} ${hm(r.start)}–${hm(r.end)}${r.notes ? ' · ' + esc(r.notes) : ''}</b>${esc(short(r.class))} · ${esc(r.court)}${r.coach ? ' · ' + esc(r.coach.replace('Coach ', '')) : ''}${r.people ? '<br><small style="color:var(--muted)">' + esc(r.people) + '</small>' : ''}</div></label>`).join('')
      : '<p class="hint" style="margin:0 0 12px">Belum ada jadwal batch Academy. Buat dulu di Booking berulang dengan jenis kelas Academy, lalu murid bisa digabungkan di sini.</p>';
  }
  async function acSave(btn) {
    const d = desk; if (!d) return route();
    if (!ac.plan) return toast('Pilih paket Academy', true);
    if (!acCust.ok()) return toast('Isi nama murid', true);
    await busy(btn, async () => {
      const p = Object.assign({ code: null, plan_id: ac.plan, batch_label: $('#acBatch').value.trim() || null, starts_on: ac.start, ends_on: ac.end || null,
        price: ($('#acPrice').value || '').replace(/\D/g, '') || null, quota: $('#acQuota').value.replace(/\D/g, '') || null,
        discount_reason_id: $('#acReason').value || null, rule_ids: [...ac.picked], make_invoice: $('#acInv').checked,
        due_on: $('#acDue').value || null, notes: $('#acNotes').value.trim() || null }, acCust.get());
      const r = await rpcCoded('fn_save_enrollment', { p });
      st.boardCache = {}; toast(`${acCust.name()} terdaftar sampai ${R.dShort(r.ends_on)}`);
      acCust.reset(); ac.picked = new Set(); ac.dueManual = false; $('#acBatch').value = ''; $('#acNotes').value = '';
      location.hash = r.invoice_id ? '#/invoice/' + r.invoice_id : '#/academy';
    });
  }

  // =================================================================== SHIFT BALL BOY
  // shift tanpa malam: pagi & sore saja (jam lain tetap bisa diisi manual)
  const SHIFT = { p: ['07:00', '15:00', 'Pagi'], s: ['14:00', '22:00', 'Sore'] };
  const monday = s => addDays(s, -(isoDow(s) - 1));
  let wk = monday(today()), wkData = null;
  async function loadShifts() {
    const g = $('#shiftGrid'); g.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    const sun = addDays(wk, 6);
    $('#wkLabel').textContent = `${R.dShort(wk).replace(/ \d{4}$/, '')} – ${R.dShort(sun)}`;
    try {
      const [sh, ses] = await Promise.all([
        call(sb.from('ballboy_shifts').select('id,staff_id,shift_date,start_time,end_time').gte('shift_date', wk).lte('shift_date', sun)),
        call(sb.from('sessions').select('session_date,ballboy_id,needs_ballboy,start_time,end_time,status').gte('session_date', wk).lte('session_date', sun).eq('status', 'scheduled').eq('needs_ballboy', true))
      ]);
      wkData = { sh, ses }; drawShifts();
    } catch (e) { g.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  function shiftKind(s) { const a = s.start_time.slice(0, 5), b = s.end_time.slice(0, 5); return Object.keys(SHIFT).find(k => SHIFT[k][0] === a && SHIFT[k][1] === b) || 'x'; }
  function drawShifts() {
    const days = Array.from({ length: 7 }, (_, i) => addDays(wk, i)), bbs = ref.staff.filter(x => x.role === 'ballboy');
    const dn = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    let h = `<div class="sgrid"><div class="h"></div>` + days.map((d, i) => {
      const need = wkData.ses.filter(s => s.session_date === d), open = need.filter(s => !s.ballboy_id).length;
      return `<div class="h ${d === today() ? 'today' : ''}">${dn[i]}<small>${+d.slice(8)}</small>${need.length ? `<span class="need ${open ? 'red' : ''}">${open ? open + ' kosong' : need.length + ' sesi'}</span>` : ''}</div>`;
    }).join('');
    bbs.forEach(b => {
      const mine = wkData.sh.filter(s => s.staff_id === b.id);
      const hrs = mine.reduce((a, s) => a + (toMin(s.end_time.slice(0, 5)) - toMin(s.start_time.slice(0, 5))) / 60, 0);
      h += `<div class="n">${esc(b.name)}<small>${hrs ? hrs.toString().replace('.', ',') + ' jam' : 'belum ada'}</small></div>`;
      days.forEach(d => {
        const s = mine.filter(x => x.shift_date === d), k = s.length === 1 ? shiftKind(s[0]) : (s.length ? 'x' : '');
        const txt = !s.length ? '' : k === 'x' ? s.map(x => `${x.start_time.slice(0, 2)}–${x.end_time.slice(0, 2)}`).join('<br>') : k.toUpperCase();
        h += `<button class="c ${k}" data-bb="${b.id}" data-d="${d}" aria-label="${esc(b.name)} ${d}">${txt}</button>`;
      });
    });
    $('#shiftGrid').innerHTML = h + '</div>';
  }
  $('#shiftGrid').addEventListener('click', async e => {
    const c = e.target.closest('.c'); if (!c) return;
    const b = ref.staff.find(x => x.id === c.dataset.bb), d = c.dataset.d;
    const code = await needCode('Masukkan kode staf untuk mengisi shift.');
    const days = Array.from({ length: 7 }, (_, i) => addDays(wk, i)), dn = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    openSheet(`<h2>${esc(b.name)}</h2><div class="sub">${esc(R.dLong(d))}</div>
      <div class="field"><span>Terapkan juga ke hari</span><div class="chips" id="shDays">${days.map((x, i) => `<button type="button" class="chip ${x === d ? 'on' : ''}" data-day="${x}">${dn[i]}</button>`).join('')}</div></div>
      <div class="menu" style="margin-bottom:12px">${Object.entries(SHIFT).map(([k, v]) => `<a href="#" data-sh="${k}"><span class="tx"><b>${v[2]}</b><small>${hm(v[0])}–${hm(v[1])}</small></span></a>`).join('')}</div>
      <div class="field"><span>Jam lain</span><div class="row"><select class="inp" id="shA">${timeOptions(DAY0, DAY1 - 30, '09:00')}</select><select class="inp" id="shB">${timeOptions(DAY0 + 30, DAY1, '13:00')}</select><button type="button" class="btn sm" data-sh="custom">Simpan</button></div></div>
      <button type="button" class="btn danger" data-sh="off">Libur (hapus shift)</button>`,
      body => {
        const sel = new Set([d]);
        $('#shDays').addEventListener('click', ev => { const x = ev.target.closest('[data-day]'); if (!x) return; sel.has(x.dataset.day) ? sel.delete(x.dataset.day) : sel.add(x.dataset.day); x.classList.toggle('on'); });
        body.addEventListener('click', async ev => {
          const x = ev.target.closest('[data-sh]'); if (!x) return; ev.preventDefault();
          const k = x.dataset.sh; let a = null, z = null;
          if (SHIFT[k]) [a, z] = SHIFT[k]; else if (k === 'custom') { a = $('#shA').value; z = $('#shB').value; }
          if (!sel.size) return toast('Pilih minimal satu hari', true);
          try {
            await rpcCoded('fn_set_ballboy_shift', { p_code: null, p_staff: b.id, p_dates: [...sel], p_start: a, p_end: z });
            closeSheet(); toast(k === 'off' ? 'Shift dihapus' : 'Shift tersimpan'); loadShifts();
          } catch (er) { toast(errMsg(er), true); }
        });
      });
  });
  $('#wkPrev').addEventListener('click', () => { wk = addDays(wk, -7); loadShifts(); });
  $('#wkNext').addEventListener('click', () => { wk = addDays(wk, 7); loadShifts(); });
  $('#wkCopy').addEventListener('click', async e => {
    const code = await needCode('Masukkan kode staf untuk menyalin shift.');
    busy(e.currentTarget, async () => { const r = await rpcCoded('fn_copy_ballboy_week', { p_code: null, p_from: addDays(wk, -7), p_to: wk }); toast(r.copied ? `${r.copied} shift disalin dari minggu lalu` : 'Tidak ada shift baru untuk disalin'); loadShifts(); });
  });
  $('#wkAssign').addEventListener('click', e => busy(e.currentTarget, async () => {
    const from = wk > today() ? wk : today(), to = addDays(wk, 6);
    if (to < from) return toast('Minggu ini sudah lewat', true);
    const n = await call(sb.rpc('fn_assign_ballboys', { p_from: from, p_to: to }));
    st.boardCache = {}; toast(n ? `${n} sesi mendapat ball boy` : 'Tidak ada yang bisa dibagikan. Cek shift dan jam sesi.', !n); loadShifts();
  }));

  // =================================================================== BERANDA
  const IC = {
    list: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1.2"/><circle cx="4.5" cy="12" r="1.2"/><circle cx="4.5" cy="18" r="1.2"/></svg>',
    user: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
    cal: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>',
    plus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>',
    bill: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>',
    chart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>',
    bell: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 0 0 4 0"/></svg>',
    rep: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M17 2l4 4-4 4M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4M21 13v2a3 3 0 0 1-3 3H3"/></svg>',
    star: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>',
    ball: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6c3.5 3.5 3.5 9.3 0 12.8M18.4 5.6c-3.5 3.5-3.5 9.3 0 12.8"/></svg>',
    chat: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 5h16v11H8l-4 4z"/></svg>',
    gear: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1A2 2 0 1 1 7 4.2l.1.1A1.7 1.7 0 0 0 10 3V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 10h.1a2 2 0 1 1 0 4z"/></svg>',
    scan: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/></svg>',
    wa: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2z"/></svg>',
    pin: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 21s7-6.3 7-12a7 7 0 1 0-14 0c0 5.7 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>',
    key: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3"/></svg>',
    lock: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>'
  };
  const MAPS_URL = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent('Golden Grove Society');
  function greet() { const h = new Date().getHours(); return h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam'; }
  // status court saat ini: Available / In session / Closed
  function courtNow(b) {
    const n = new Date(), m = n.getHours() * 60 + n.getMinutes(), live = (b.sessions || []).filter(s => ['scheduled', 'done'].includes(s.status));
    return b.courts.map(c => {
      const mine = live.filter(s => s.court_id === c.id).sort((x, y) => x.start.localeCompare(y.start));
      if (m < DAY0 || m >= DAY1) return { c, k: 'closed', t: 'Closed', sub: m < DAY0 ? 'buka 07.00' : 'buka besok 07.00' };
      const cur = mine.find(s => toMin(s.start) <= m && toMin(s.end) > m);
      if (cur) {
        let end = toMin(cur.end); mine.forEach(s => { if (toMin(s.start) <= end && toMin(s.end) > end) end = toMin(s.end); });
        return { c, k: 'busy', t: 'In session', sub: `sampai ${hm(toHM(end))}${desk ? ' · ' + cur.customer : ''}` };
      }
      const nx = mine.find(s => toMin(s.start) > m);
      return { c, k: 'free', t: 'Available', sub: nx ? `bebas sampai ${hm(nx.start)}` : 'bebas sampai tutup' };
    });
  }
  const courtCards = b => courtNow(b).map(x => `<a class="ct" href="#/papan" style="--c:${courtColor(x.c.id)};text-decoration:none;color:inherit"><span class="cap">${esc(x.c.name)}</span><b class="${x.k}">${x.t}</b><small>${esc(x.sub)}</small></a>`).join('');
  function agendaHtml(b) {
    const n = new Date(), m = n.getHours() * 60 + n.getMinutes();
    const up = (b.sessions || []).filter(s => ['scheduled', 'done'].includes(s.status) && toMin(s.end) > m).sort((x, y) => x.start.localeCompare(y.start)).slice(0, 5);
    if (!up.length) return '<div class="none">Tidak ada sesi lagi hari ini</div>';
    return up.map(s => `<a href="#/papan"><span class="tm">${hm(s.start)}</span><i class="dt" style="--c:${courtColor(s.court_id)}"></i>
      <span class="nm">${desk ? esc(s.customer) : esc(s.court)} <small>· ${esc(desk ? shortClass(s.class) : (CAT[s.category] || ''))}</small></span><span class="tg2">${esc(desk ? s.court : s.coach || '')}</span></a>`).join('');
  }
  // menu beranda = yang TIDAK ada di bilah bawah (Schedule, Booking, Tagihan, Laporan sudah di bawah)
  const APPS = [
    ['sesi', 'list', 'Sesi', 'pri'], ['customer', 'user', 'Customer', 'acc'], ['komunitas', 'user', 'Komunitas'], ['bukti', 'scan', 'Bukti TF'], ['online', 'cal', 'Online', '', 1], ['pengingat', 'bell', 'Reminder', '', 1],
    ['berulang', 'rep', 'Berulang', '', 1], ['academy', 'star', 'Academy', '', 1], ['shift', 'ball', 'Shift', '', 1], ['pesan', 'chat', 'Template', '', 1],
    ['data', 'gear', 'Data usaha', '', 1]
  ];
  // Halaman depan pengunjung: ajakan booking, empat court dilihat dari atas dengan statusnya, lalu jam kosong hari ini.
  // Pengunjung hanya menerima jam terisi per court (tanpa uang dan nomor WA).
  const courtTop = '<svg viewBox="0 0 100 160" aria-hidden="true"><rect x="2" y="2" width="96" height="156" rx="8"/><path d="M10 10H90V150H10Z M10 40H90 M10 120H90 M50 40V120"/><path class="net" d="M4 80H96"/></svg>';
  const arenaCard = (c, x) => `<a class="${x ? x.k : ''}" href="${x && x.k !== 'free' ? '#/papan' : '#/reservasi'}" style="--c:${courtColor(c.id)}">${courtTop}<b>${esc(c.name)}</b><span>${x ? `<em>${esc(x.t)}</em>${esc(x.sub || '')}` : '&nbsp;'}</span></a>`;
  async function renderPublic(el, d0, wa) {
    const S = ref.settings, open = toHM(DAY0).replace(':', '.'), close = toHM(DAY1).replace(':', '.');
    const ig = String(S.instagram || '').replace(/^@/, '').replace(/^https?:\/\/(www\.)?instagram\.com\//, '').replace(/\/.*$/, '');
    el.innerHTML = `<div class="land">
      <section class="stage">
        <div class="intro">
          <p class="live" id="pubLive"><i></i><span id="pubFree">${esc(dateLabel(d0))}</span></p>
          <h2>Lapangan padel di Malang</h2>
          <p>Pilih jam, pilih court, lalu bayar. Buka ${open} sampai ${close} setiap hari.</p>
          <div class="cta">
            <a class="go" href="#/reservasi">${IC.cal}Booking online</a>
            ${wa ? `<a href="${esc(waLink(wa, 'Halo Golden Grove, saya mau booking court.'))}" target="_blank" rel="noopener">${IC.wa}WhatsApp</a>` : ''}
            <a href="#/papan">${IC.cal}Jadwal</a>
          </div>
        </div>
        <div class="arena" id="pubCourts">${ref.courts.map(c => arenaCard(c)).join('')}</div>
      </section>
      <section class="avail">
        <header><h3>Jam kosong hari ini</h3><span><i></i>Kosong<i class="busy"></i>Terisi</span></header>
        <div class="pscroll" id="pubScroll"><div id="pubGrid" class="pgrid"><span class="spin"></span></div></div>
        <p>Ketuk jam yang kosong untuk booking.</p>
      </section>
      <footer class="pfoot">
        <div><h4>Jam buka</h4><p>${open} sampai ${close}, setiap hari</p></div>
        <a href="${MAPS_URL}" target="_blank" rel="noopener"><h4>Lokasi</h4><p>${esc(S.address || 'Golden Grove Society')}</p><u>Buka di Google Maps</u></a>
        ${ig ? `<a href="https://www.instagram.com/${encodeURIComponent(ig)}/" target="_blank" rel="noopener"><h4>Instagram</h4><p>@${esc(ig)}</p><u>Buka profil</u></a>` : ''}
      </footer>
      ${wide.matches ? '' : '<a class="footlink" href="#/staf">Staf · <b>Masuk</b></a>'}</div>`;
    try {
      const b = await getBoard(d0);
      const states = courtNow(b);
      $('#pubCourts').innerHTML = states.map(x => arenaCard(x.c, x)).join('');
      const live = b.sessions.filter(s => ['scheduled', 'done'].includes(s.status));
      const now = new Date(), nowMin = now.getHours() * 60 + now.getMinutes();
      const slots = []; for (let m = DAY0; m < DAY1; m += 60) slots.push(m);
      const free = states.filter(x => x.k === 'free').length, isOpen = nowMin >= DAY0 && nowMin < DAY1;
      $('#pubLive').classList.toggle('shut', !isOpen || !free);
      $('#pubFree').textContent = isOpen ? `${free} dari ${b.courts.length} court kosong sekarang` : `Sedang tutup, buka pukul ${open}`;
      $('#pubGrid').innerHTML = `<span></span>${slots.map(m => `<em>${pad(m / 60)}</em>`).join('')}` + b.courts.map(c => `<b style="--c:${courtColor(c.id)}">${esc(c.name)}</b>` + slots.map(m => {
        const at = `${c.name}, pukul ${pad(m / 60)}.00`;
        if (live.some(s => s.court_id === c.id && toMin(s.start) < m + 60 && toMin(s.end) > m)) return `<s class="busy" title="${esc(at)}: terisi" role="img" aria-label="${esc(at)}: terisi"></s>`;
        if (m <= nowMin) return `<s class="past" role="img" aria-label="${esc(at)}: sudah lewat"></s>`;
        return `<a href="#/reservasi/${pad(m / 60)}:00/${esc(c.id)}" title="${esc(at)}: kosong" aria-label="Booking ${esc(at)}"></a>`;
      }).join('')).join('');
      $('#pubGrid').style.setProperty('--slots', slots.length);
      // Di layar sempit papan bisa digeser: mulai dari jam kosong pertama, bukan dari pagi yang sudah lewat.
      const next = $('#pubGrid a'), name = $('#pubGrid b');
      if (next && name) $('#pubScroll').scrollLeft = next.offsetLeft - name.offsetWidth - 5;
    } catch (e) { const g = $('#pubGrid'); if (g) g.textContent = errMsg(e); }
  }

  async function renderHome() {
    const el = $('#v-home'), S = ref.settings, d0 = today();
    const wm = '<img class="wm" src="img/logo-mark-cream.png" alt="">';
    if (!desk) {
      return renderPublic(el, d0, normPhone(S.whatsapp_confirm));
    }
    if (wide.matches) return renderDash(el, d0);
    const apps = isFull() ? APPS : [];
    el.innerHTML = `<div class="hero">${wm}<span class="cap">Golden Grove Padel</span><span class="rolepill">${esc(ROLE[desk.role] || desk.role)}</span><div class="line"></div>
        <h2>${greet()},<br><em>${esc(desk.name)}</em></h2><p>${esc(dateLabel(d0))}</p>
        <div class="minis"><div><b id="hSes">–</b><span>sesi hari ini</span></div><div><b id="hDue">–</b><span>${isFull() ? 'belum dibayar' : 'sudah selesai'}</span></div><div><b id="hBb">–</b><span>butuh ball boy</span></div></div></div>
      <div class="courts" id="homeCourts"></div>
      <div class="hsec"><span class="cap">Berikutnya hari ini</span></div>
      <div class="agenda" id="homeAgenda"><div class="none"><span class="spin"></span></div></div>
      ${apps.length ? '<div class="hsec"><span class="cap">Menu</span></div>' : ''}
      <div class="apps">${apps.map(a => `<a class="app ${a[3] || ''}" href="#/${a[0]}"><i>${IC[a[1]]}</i>${a[2]}${a[0] === 'bukti' ? '<em id="inboxBadge" class="hidden"></em>' : ''}</a>`).join('')}</div>
      <a class="footlink" href="#" data-lock>Kunci mode staf · <b>${esc(desk.name)}</b></a>`;
    sb.rpc('fn_inbox_count').then(r => { const n = r.data || 0, e = $('#inboxBadge'); if (e && n) { e.textContent = n; e.classList.remove('hidden'); } }, () => { });
    try {
      const b = await getBoard(d0), live = b.sessions.filter(s => ['scheduled', 'done'].includes(s.status));
      $('#homeCourts').innerHTML = courtCards(b); $('#homeAgenda').innerHTML = agendaHtml(b);
      $('#hSes').textContent = live.length;
      const due = live.reduce((a, s) => a + Math.max(0, Number(s.outstanding)), 0);
      if (!isFull()) $('#hDue').textContent = live.filter(s => s.status === 'done').length; else $('#hDue').textContent = due >= 1e6 ? (due / 1e6).toFixed(1).replace('.', ',') + ' jt' : due ? Math.round(due / 1000) + ' rb' : '0';
      $('#hBb').textContent = live.filter(s => s.needs_ballboy && !s.ballboy).length;
    } catch (e) { $('#homeAgenda').innerHTML = `<div class="none">${esc(errMsg(e))}</div>`; }
  }

  // Beranda desktop. Kartu minggu ini memakai fn_board_range; angka hari ini memakai papan hari ini (sama dengan beranda HP).
  const juta = v => v >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' jt' : v ? Math.round(v / 1000) + ' rb' : '0';
  const gaugeSvg = pct => `<svg viewBox="0 0 200 110" aria-hidden="true">${Array.from({ length: 29 }, (_, i) => {
    const a = Math.PI * (1 - i / 28);
    return `<circle cx="${(100 + 88 * Math.cos(a)).toFixed(1)}" cy="${(100 - 88 * Math.sin(a)).toFixed(1)}" r="4" fill="var(${i < Math.round(pct / 100 * 29) ? '--brand-tx' : '--surface3'})"/>`;
  }).join('')}</svg>`;
  async function renderDash(el, d0) {
    const full = isFull();
    el.innerHTML = '<div class="dash"><section class="hello" style="grid-column:1/-1"><span class="spin"></span></section></div>';
    try {
      const from = monday(d0), yest = addDays(d0, -1);
      const [b, range, inbox] = await Promise.all([
        getBoard(d0),
        call(sb.rpc('fn_board_range', { p_from: yest < from ? yest : from, p_to: addDays(from, 6) })),
        full ? sb.rpc('fn_inbox_count').then(r => r.data || 0, () => 0) : 0
      ]);
      const active = s => ['scheduled', 'done'].includes(s.status);
      const live = b.sessions.filter(active);
      const done = live.filter(s => s.status === 'done').length;
      const unpaid = live.filter(s => Number(s.outstanding) > 0);
      const due = unpaid.reduce((a, s) => a + Number(s.outstanding), 0);
      const bb = live.filter(s => s.needs_ballboy && !s.ballboy).length;
      const good = s => full ? !(Number(s.outstanding) > 0) : s.status === 'done';
      const [labA, labB] = full ? ['Lunas', 'Belum lunas'] : ['Selesai', 'Terjadwal'];
      const days = Array.from({ length: 7 }, (_, i) => addDays(from, i)).map(d => {
        const a = range.filter(s => s.date === d && active(s));
        return { d, a: a.filter(good).length, b: a.length - a.filter(good).length };
      });
      const max = Math.max(4, ...days.map(x => x.a + x.b));
      const ticks = [1, .75, .5, .25, 0].map(f => Math.round(max * f));
      const weekTotal = days.reduce((n, x) => n + x.a + x.b, 0);
      const good_n = live.filter(good).length;
      const pct = live.length ? Math.round(good_n / live.length * 100) : 0;
      const hours = [];
      for (let m = DAY0; m < DAY1; m += 60) hours.push({ h: m / 60, n: live.filter(s => toMin(s.start) < m + 60 && toMin(s.end) > m).length });
      const hMax = Math.max(1, ...hours.map(x => x.n));
      const chip = (ico, cls) => `<i class="chipico ${cls || ''}">${ico}</i>`;
      const todo = bb + inbox;
      el.innerHTML = `<div class="dash">
        <section class="hello"><span class="date">${esc(dateLabel(d0))}</span><h2>${greet()}, ${esc(desk.name)}</h2>
          <p>${live.length} sesi hari ini. ${full ? unpaid.length + ' belum lunas. ' : ''}${bb} butuh ball boy.</p>
          <div class="btns"><a class="btn" href="#/booking">${sideIcon('plus')}Booking baru</a><a class="btn ghost" href="#/papan">${IC.cal}Lihat Schedule</a></div></section>
        <a class="stat2" href="#/papan"><small>Sesi hari ini</small>${chip(IC.cal)}<b>${live.length}</b>
          <u aria-hidden="true">${days.map(x => `<i class="${x.d === d0 ? 'now' : ''}"></i>`).join('')}</u>
          <span>Kemarin ${range.filter(s => s.date === yest && active(s)).length} sesi</span></a>
        <a class="stat2" href="#/${full ? 'tagihan' : 'papan'}"><small>${full ? 'Belum dibayar' : 'Sudah selesai'}</small>${chip(full ? sideIcon('bill') : IC.list)}<b>${full ? juta(due) : done}</b><span>${full ? unpaid.length + ' sesi hari ini' : 'sesi hari ini'}</span></a>
        <a class="stat2" href="#/${full && inbox ? 'bukti' : 'papan'}"><small>Perlu tindakan</small>${chip(IC.bell, 'warn')}<b>${todo}</b><span class="go">${todo ? 'Ketuk untuk melihat rinciannya' : 'Tidak ada yang tertunda'}</span></a>
        <section class="chart"><header><h3>Sesi per hari</h3><em>Mingguan</em></header><div class="key"><span><i></i>${labA}</span><span><i class="b"></i>${labB}</span></div>
          <div class="plot"><div class="grid">${ticks.map(t => `<span><small>${t}</small></span>`).join('')}</div>
            <div class="bars">${days.map(x => `<div aria-label="${esc(dateLabel(x.d))}: ${x.a} ${labA}, ${x.b} ${labB}" title="${esc(dateLabel(x.d))}: ${x.a} ${labA}, ${x.b} ${labB}">
              <i class="b" style="height:${x.b / max * 100}%"></i><i style="height:${x.a / max * 100}%"></i><small>${esc(dateLabel(x.d).slice(0, 3))}</small></div>`).join('')}</div>
            ${weekTotal ? '' : '<p class="nodata">Belum ada data untuk grafik ini.</p>'}</div></section>
        <section class="gauge"><h3>${full ? 'Pembayaran hari ini' : 'Sesi selesai hari ini'}</h3>${gaugeSvg(pct)}<div class="pct">${pct}%</div>
          <p>${full ? 'Sesi sudah lunas' : 'Sesi sudah selesai'}</p>
          <dl><div><dt>${labA}</dt><dd>${good_n} dari ${live.length}</dd></div><div><dt>${labB}</dt><dd>${live.length - good_n} sesi</dd></div></dl>
          <a class="note" href="#/${full ? 'tagihan' : 'papan'}">${live.length - good_n ? (live.length - good_n) + ' sesi ' + labB.toLowerCase() : 'Semua sesi sudah ' + labA.toLowerCase()}</a></section>
        <section class="hours"><header><h3>${sideIcon('chart')}Sesi per jam</h3><em>Hari ini</em></header>
          ${live.length ? `<div class="hbars">${hours.map(x => `<div aria-label="${pad(x.h)}.00: ${x.n} sesi" title="${pad(x.h)}.00: ${x.n} sesi"><b>${x.n || ''}</b><i style="height:${x.n / hMax * 100}px"></i><small>${pad(x.h)}</small></div>`).join('')}</div>`
            : `<div class="blank">${sideIcon('chart')}<b>Belum ada sesi hari ini</b><span>Grafik terisi setelah ada booking untuk hari ini.</span></div>`}</section>
        <section class="half"><h3>Court sekarang</h3><div class="courts">${courtCards(b)}</div></section>
        <section class="half"><h3>Berikutnya hari ini</h3><div class="agenda">${agendaHtml(b)}</div></section></div>`;
      loadNotif();
    } catch (e) { el.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== SESI (terjadwal / selesai / batal)
  const ses = { init: false, s: 'scheduled', rows: [], seq: 0 };
  const PAYL = { lunas: 'Lunas', dp: 'DP', belum_bayar: 'Belum', batal: 'Batal' };
  function sesRange(q) {
    const t = today(), [y, m] = t.split('-').map(Number);
    if (q === 'today') return [t, t];
    if (q === 'week') return [monday(t), addDays(monday(t), 6)];
    if (q === 'last') return [ymd(new Date(y, m - 2, 1)), ymd(new Date(y, m - 1, 0))];
    return [ymd(new Date(y, m - 1, 1)), ymd(new Date(y, m, 0))];
  }
  function sesShow() {
    if (!ses.init) {
      ses.init = true; [$('#sesFrom').value, $('#sesTo').value] = sesRange('week');
      $('#sesSeg').addEventListener('click', e => { const b = e.target.closest('[data-s]'); if (!b) return; ses.s = b.dataset.s; $$('#sesSeg button').forEach(x => x.classList.toggle('on', x === b)); sesDraw(); });
      $('#sesQuick').addEventListener('click', e => { const b = e.target.closest('[data-q]'); if (!b) return; $$('#sesQuick .chip').forEach(x => x.classList.toggle('on', x === b)); [$('#sesFrom').value, $('#sesTo').value] = sesRange(b.dataset.q); sesLoad(); });
      ['#sesFrom', '#sesTo'].forEach(k => $(k).addEventListener('change', () => { $$('#sesQuick .chip').forEach(x => x.classList.remove('on')); sesLoad(); }));
      $('#sesQ').addEventListener('input', debounce(sesDraw, 200));
      $('#sesOut').addEventListener('click', e => { if (e.target.closest('#sesDel')) { const q = $('#sesQ').value.trim().toLowerCase(); st.after = sesLoad; return delSessions(ses.rows.filter(r => ['cancelled', 'rescheduled', 'no_show'].includes(r.status) && (!q || [r.customer, r.people, r.coach, r.class, r.court].join(' ').toLowerCase().includes(q)))); }
        const b = e.target.closest('[data-sid]'); if (!b) return; const r = ses.rows.find(x => x.id === b.dataset.sid); if (r) { st.after = sesLoad; openSession(r); } });
    }
    sesLoad();
  }
  async function sesLoad() {
    const from = $('#sesFrom').value, to = $('#sesTo').value, seq = ++ses.seq;
    if (!from || !to || to < from) { $('#sesOut').innerHTML = '<div class="empty">Pilih rentang tanggal.</div>'; return; }
    if ((new Date(to) - new Date(from)) / 864e5 > 62) { $('#sesOut').innerHTML = '<div class="empty">Rentang maksimal 2 bulan.</div>'; return; }
    $('#sesOut').innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try { const r = await call(sb.rpc('fn_board_range', { p_from: from, p_to: to })); if (seq !== ses.seq) return; ses.rows = r || []; sesDraw(); }
    catch (e) { $('#sesOut').innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  function sesDraw() {
    const q = $('#sesQ').value.trim().toLowerCase();
    const ok = r => (ses.s === '' || (ses.s === 'batal' ? ['cancelled', 'rescheduled', 'no_show'].includes(r.status) : r.status === ses.s))
      && (!q || [r.customer, r.people, r.coach, r.class, r.court].join(' ').toLowerCase().includes(q));
    const rows = ses.rows.filter(ok);
    const cnt = k => ses.rows.filter(r => k === 'batal' ? ['cancelled', 'rescheduled', 'no_show'].includes(r.status) : r.status === k).length;
    $$('#sesSeg button').forEach(b => { const k = b.dataset.s; b.innerHTML = (['Semua', 'Terjadwal', 'Selesai', 'Batal'][['', 'scheduled', 'done', 'batal'].indexOf(k)]) + ` <small style="opacity:.6">${k ? cnt(k) : ses.rows.length}</small>`; });
    if (!rows.length) { $('#sesOut').innerHTML = '<div class="empty">Tidak ada sesi.</div>'; return; }
    const by = groupBy(rows, 'date'), hours = rows.reduce((a, r) => a + (toMin(r.end) - toMin(r.start)) / 60, 0);
    $('#sesOut').innerHTML = `<p class="hint" style="margin-top:0">${rows.length} sesi · ${hrs(hours)} jam</p>` + (ses.s === 'batal' ? `<button class="btn ghost" id="sesDel" style="color:var(--bad);margin-bottom:12px">Hapus ${rows.length} sesi batal ini</button>` : '') + Object.keys(by).sort().map(d => `<div class="rbox"><h4><span>${esc(R.dLong(d))}</span><span>${by[d].length} sesi</span></h4>
      ${by[d].map(r => `<button class="srow" data-sid="${r.id}" style="--c:${courtColor(r.court_id)}"><span class="tm">${hm(r.start)}<small>${hm(r.end)}</small></span>
        <span class="bd"><b>${esc(r.customer)}</b><small>${esc(shortClass(r.class))}${r.coach ? ' · ' + esc(r.coach) : ''} · ${esc(r.court || 'Off')}</small></span>
        <span class="rt"><span class="pill st-${r.status}">${STAT[r.status] || r.status}</span>${r.total > 0 && !['cancelled', 'rescheduled', 'no_show'].includes(r.status) ? `<span class="pill ${r.pay_status}">${PAYL[r.pay_status] || ''}</span>` : ''}</span></button>`).join('')}</div>`).join('');
  }

  // =================================================================== KOMUNITAS (keaktifan pemain)
  const COM = { active: ['Active', 'var(--ok)'], returning: ['Returning', '#b7791f'], inactive: ['Inactive', 'var(--bad)'], dormant: ['Dormant', '#7b8794'] };
  const com = { init: false, data: null, s: '' };
  function comDraw() {
    const { summary: m, players } = com.data, q = $('#comQ').value.trim().toLowerCase();
    const hit = players.filter(p => (!com.s || p.status === com.s) && (!q || p.name.toLowerCase().includes(q) || String(p.phone || '').includes(q)));
    $('#comOut').innerHTML = hit.length ? '<div class="list" style="padding:0">' + hit.slice(0, 100).map(p => `<div class="item"><div class="bd"><b>${esc(p.name)}</b>
        <span><em style="font-style:normal;font-weight:700;color:${COM[p.status][1]}">${COM[p.status][0]}</em> · ${p.days} hari lalu · ${p.total}× (coach ${p.coach}, court ${p.court})</span></div>
        <div class="rt">${p.phone ? `<a class="btn light" href="${esc(waLink(p.phone, ''))}" target="_blank" rel="noopener" aria-label="WhatsApp ${esc(p.name)}">WA</a>` : '<small>tanpa WA</small>'}</div></div>`).join('') + '</div>'
      + (hit.length > 100 ? `<p class="hint">Menampilkan 100 dari ${hit.length}. Cari nama untuk mempersempit.</p>` : '') : '<div class="empty">Tidak ada pemain.</div>';
  }
  async function comShow() {
    if (!com.init) {
      com.init = true;
      $('#comQ').addEventListener('input', debounce(() => com.data && comDraw(), 200));
      $('#comSeg').addEventListener('click', e => {
        const b = e.target.closest('[data-s]'); if (!b) return;
        com.s = b.dataset.s; $$('#comSeg button').forEach(x => x.classList.toggle('on', x === b)); if (com.data) comDraw();
      });
    }
    $('#comSum').innerHTML = ''; $('#comOut').innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      com.data = await call(sb.rpc('fn_community'));
      const m = com.data.summary, max = Math.max(1, ...Object.keys(COM).map(k => m[k])), [a, r, i] = m.thresholds;
      const kpi = (label, v) => `<div class="kpi"><span>${label}</span><b>${v}</b></div>`;
      $('#comSum').innerHTML = `<div class="kpis">${kpi('Total komunitas', m.total)}${kpi(`Baru ${m.new_days} hari`, m.new)}${kpi('Total aktivitas', m.activities)}${kpi('Teridentifikasi', m.identified_pct == null ? '-' : String(m.identified_pct).replace('.', ',') + '%')}</div>
        <div class="card" style="margin-bottom:12px">${Object.entries(COM).map(([k, [label, color]]) => `<div style="display:flex;align-items:center;gap:10px;margin:6px 0"><span style="width:84px">${label}</span>
          <span style="flex:1;height:8px;border-radius:9px;background:var(--surface3)"><i style="display:block;height:100%;border-radius:9px;width:${m[k] / max * 100}%;background:${color}"></i></span><b class="num" style="width:40px;text-align:right">${m[k]}</b></div>`).join('')}
          <p class="hint" style="margin:8px 0 0">Kunjungan terakhir: Active ≤ ${a} hari, Returning ≤ ${r}, Inactive ≤ ${i}, selebihnya Dormant.</p></div>`;
      comDraw();
    } catch (e) { $('#comOut').innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== CUSTOMER (sisa tagihan, deposit, paket)
  let cuInit = false;
  function custShow() {
    $('#cuList').classList.remove('hidden'); $('#cuDetail').classList.add('hidden'); setTitle('Customer', 'Sisa tagihan, deposit, paket');
    if (!cuInit) {
      cuInit = true;
      $('#cuQ').addEventListener('input', debounce(custLoad, 300));
      $('#cuOut').addEventListener('click', e => { const b = e.target.closest('[data-cu]'); if (b) location.hash = '#/customer/' + b.dataset.cu; });
    }
    custLoad();
  }
  async function custLoad() {
    const q = $('#cuQ').value.trim(), out = $('#cuOut');
    out.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      const rows = await call(sb.rpc('fn_customer_overview', { p_q: q || null }));
      const due = rows.reduce((a, r) => a + Number(r.due), 0), cr = rows.reduce((a, r) => a + Math.max(0, Number(r.credit)), 0);
      out.innerHTML = (!q ? `<div class="kpis"><div class="kpi"><span>Sisa tagihan</span><b style="color:${due > 0 ? 'var(--bad)' : 'inherit'}">${rp(due)}</b></div><div class="kpi"><span>Deposit / saldo</span><b style="color:${cr > 0 ? 'var(--ok)' : 'inherit'}">${rp(cr)}</b></div></div>
        <p class="hint" style="margin-top:0">Customer yang masih punya sisa tagihan, deposit, atau sisa paket. Cari nama untuk melihat customer lain.</p>` : '')
        + (rows.length ? '<div class="list" style="padding:0">' + rows.map(r => `<button class="item" data-cu="${r.id}"><div class="bd"><b>${esc(r.name)}</b><span>${esc(r.code || '')}${r.phone ? ' · ' + esc(r.phone) : ''}</span></div>
          <div class="rt">${r.due > 0 ? `<span class="num" style="color:var(--bad)">${rp(r.due)}</span><small>sisa tagihan</small>` : ''}${r.credit > 0 ? `<span class="num" style="color:var(--ok)">${rp(r.credit)}</span><small>deposit</small>` : ''}${r.pkg_sessions > 0 ? `<small>${r.pkg_sessions} sesi paket</small>` : ''}${!(r.due > 0 || r.credit > 0 || r.pkg_sessions > 0) ? '<small>tidak ada sisa</small>' : ''}</div></button>`).join('') + '</div>'
          : '<div class="empty">Tidak ditemukan.</div>');
    } catch (e) { out.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  // Paket sesi coaching: coaching gratis saat dipakai, court dan ball boy tetap ditagih (D-050).
  function addPackage(c, done) {
    openSheet(`<h2>Tambah paket sesi</h2><p class="sub">${esc(c.name)}</p>
      <label class="field"><span>Nama paket</span><input class="inp" id="pkName" maxlength="100" placeholder="Paket 10 Private"></label>
      <label class="field"><span>Jumlah sesi</span><input class="inp num" id="pkTotal" inputmode="numeric" value="10"></label>
      <label class="field"><span>Berlaku sampai (kosongkan bila tanpa batas)</span><input class="inp" type="date" id="pkExp" min="${today()}"></label>
      <button class="btn" id="pkSave" type="button">Simpan paket</button>`, () => {
      $('#pkSave').onclick = async e => {
        const btn = e.currentTarget, name = $('#pkName').value.trim(), total = parseInt($('#pkTotal').value, 10);
        if (!name || !(total >= 1 && total <= 100)) return toast('Isi nama paket dan jumlah sesi 1–100', true);
        btn.disabled = true;
        try {
          await call(sb.rpc('fn_add_package', { p_customer: c.id, p: { name, total_sessions: total, expires_on: $('#pkExp').value || null } }));
          closeSheet(); toast('Paket disimpan'); done();
        } catch (err) { btn.disabled = false; toast(errMsg(err), true); }
      };
    });
  }
  async function custDetail(id) {
    $('#cuList').classList.add('hidden'); const el = $('#cuDetail'); el.classList.remove('hidden');
    el.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      const d = await call(sb.rpc('fn_customer_detail', { p_customer: id })), c = d.customer;
      setTitle(c.name, c.code || 'Customer');
      const due = d.invoices.filter(i => i.status !== 'void').reduce((a, i) => a + Number(i.outstanding), 0);
      el.innerHTML = `<div class="kpis"><div class="kpi big"><span>${due > 0 ? 'Sisa tagihan' : 'Tagihan'}</span><b>${due > 0 ? rp(due) : 'Lunas semua'}</b></div>
        <div class="kpi"><span>Deposit / saldo</span><b style="color:${d.credit > 0 ? 'var(--ok)' : d.credit < 0 ? 'var(--bad)' : 'inherit'}">${rp(d.credit)}</b></div>
        <div class="kpi"><span>Sesi terjadwal · selesai</span><b>${d.sessions.scheduled} · ${d.sessions.done}</b></div></div>
        <div class="grid2" style="margin-bottom:12px">${c.phone ? `<a class="btn light" href="${esc(waLink(c.phone, ''))}" target="_blank" rel="noopener">WhatsApp</a>` : ''}<button class="btn ghost" id="cuEdit" ${c.phone ? '' : 'style="grid-column:1/-1"'}>Ubah nama / WA</button></div>
        <div class="sec">Paket sesi</div>${d.packages.length ? `<div class="rbox">${d.packages.map(p => `<div class="rrow"><div class="l"><b>${esc(p.name)}</b><span>${p.used} dari ${p.total} sesi terpakai${p.expires_on ? ' · berlaku s/d ' + esc(R.dMid(p.expires_on)) : ''}</span></div><div class="r">${p.remaining}<small>sisa sesi</small></div></div>`).join('')}</div>` : '<p class="hint">Belum ada paket.</p>'}
        <button class="btn ghost" id="cuPkg" type="button" style="margin-bottom:12px">+ Tambah paket sesi</button>
        <div class="sec">Invoice</div>${d.invoices.length ? `<div class="rbox">${d.invoices.map(i => `<a class="rrow" href="#/invoice/${i.id}" style="color:inherit;text-decoration:none"><div class="l"><b>${esc(i.number)}</b><span>${esc(R.dMid(i.issued_on))} · total ${rp(i.total)}${i.status === 'void' ? ' · dibatalkan' : ''}</span></div><div class="r">${i.outstanding > 0 && i.status !== 'void' ? `<span style="color:var(--bad)">${rp(i.outstanding)}</span>` : rp(i.paid)}<small>${PAYL[i.pay_status] || ''}</small></div></a>`).join('')}</div>` : '<div class="empty">Belum ada invoice.</div>'}
        <div class="sec">Pembayaran</div>${d.payments.length ? `<div class="rbox">${d.payments.map(p => `<div class="rrow"><div class="l"><b>${esc(R.dMid(String(p.paid_at).slice(0, 10)))}</b><span>${esc(MET[p.method] || p.method)}${p.payer ? ' · ' + esc(p.payer) : ''}${p.reference ? ' · ' + esc(p.reference) : ''}</span></div><div class="r">${rp(p.amount)}</div></div>`).join('')}</div>` : '<div class="empty">Belum ada pembayaran.</div>'}
        ${d.credits.length ? `<div class="sec">Riwayat deposit / saldo</div><div class="rbox">${d.credits.map(k => `<div class="rrow"><div class="l"><b>${esc(R.dMid(String(k.at).slice(0, 10)))}</b><span>${esc(k.note || k.kind)}</span></div><div class="r" style="color:${k.amount >= 0 ? 'var(--ok)' : 'var(--bad)'}">${k.amount >= 0 ? '+' : '−'}${rp(Math.abs(k.amount))}</div></div>`).join('')}</div>` : ''}`;
      $('#cuEdit').onclick = () => editCustomer(c, () => custDetail(id));
      $('#cuPkg').onclick = () => addPackage(c, () => custDetail(id));
    } catch (e) { el.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== DATA USAHA
  const SET_FIELDS = [
    ['brand_name', 'Nama brand'], ['brand_tagline', 'Tagline'], ['company_name', 'Nama perusahaan'],
    ['bank_name', 'Bank'], ['bank_account', 'Nomor rekening'], ['bank_holder', 'Atas nama rekening'],
    ['whatsapp_confirm', 'WA front office (konfirmasi & booking umum)'], ['address', 'Alamat'], ['instagram', 'Instagram'],
    ['ticket_note', 'Catatan di tiket', true], ['invoice_terms', 'Syarat di invoice', true]
  ];
  // ---- tarif court (sewa & court di sesi coaching), berlaku mulai tanggal tertentu
  const DAYT = { any: 'Semua', weekday: 'Sen–Jum', weekend: 'Sab–Min' };
  const rateActive = (rows, d, f) => rows.filter(r => r.applies_to === f && r.valid_from <= d && (!r.valid_to || r.valid_to >= d))
    .sort((a, z) => (a.day_type > z.day_type ? 1 : a.day_type < z.day_type ? -1 : String(a.start_time || '').localeCompare(String(z.start_time || ''))));
  const rateLine = r => `<span>${r.start_time ? `${hm(r.start_time)}–${hm(r.end_time)}` : 'Per jam'}${r.day_type !== 'any' ? ` · ${DAYT[r.day_type]}` : ''}</span><b>${rp(r.price_per_hour)}</b>`;
  async function rateLoad() {
    const box = $('#rateBox'); if (!box) return;
    box.innerHTML = '<span class="spin"></span>';
    try {
      const rows = await call(sb.from('court_rates').select('*').order('valid_from'));
      const d = today(), next = [...new Set(rows.filter(r => r.valid_from > d).map(r => r.valid_from))];
      const now = f => rateActive(rows, d, f);
      box.innerHTML = `<div class="rt"><div class="h">Sewa court · berlaku sekarang</div>${now('rental').map(rateLine).join('') || '<span>Belum diatur</span><b></b>'}
          <div class="h">Court di sesi coaching</div>${now('coaching').map(rateLine).join('') || '<span>Belum diatur</span><b></b>'}
          ${next.map(n => `<div class="h">Mulai ${esc(R.dMid(n))}</div>${['rental', 'coaching'].flatMap(f => rateActive(rows, n, f).filter(r => r.valid_from === n).map(r => `<span>${f === 'coaching' ? 'Coaching · ' : ''}${rateLine(r).slice(6)}`)).join('')}`).join('')}</div>
        <div class="grid2"><button class="btn light" data-f="rental">Ubah tarif sewa</button><button class="btn light" data-f="coaching">Ubah tarif coaching</button></div>
        <p class="hint" style="margin:10px 0 0">Harga dihitung per 30 menit sesuai jam main. Booking sebelum tanggal berlaku tidak berubah.</p>`;
      box.querySelectorAll('[data-f]').forEach(x => x.onclick = () => rateEdit(rows, x.dataset.f));
    } catch (e) { box.innerHTML = `<p class="hint" style="color:var(--bad);margin:0">${esc(errMsg(e))}</p>`; }
  }
  function rateEdit(all, f) {
    const coach = f === 'coaching';
    const rowHtml = r => coach ? `<div class="rrow" style="grid-template-columns:1fr"><input class="inp num" data-p inputmode="numeric" placeholder="Harga per jam" value="${r.price_per_hour ? Number(r.price_per_hour).toLocaleString('id-ID') : ''}"></div>`
      : `<div class="rrow"><select class="inp" data-d>${Object.entries(DAYT).map(([k, l]) => `<option value="${k}" ${k === (r.day_type || 'any') ? 'selected' : ''}>${l}</option>`).join('')}</select>
        <select class="inp" data-s>${timeOptions(6 * 60, 23 * 60, r.start_time ? String(r.start_time).slice(0, 5) : '07:00')}</select>
        <select class="inp" data-e>${timeOptions(6 * 60 + 30, 24 * 60 - 30, r.end_time ? String(r.end_time).slice(0, 5) : '22:00')}</select>
        <input class="inp num" data-p inputmode="numeric" placeholder="Rp/jam" value="${r.price_per_hour ? Number(r.price_per_hour).toLocaleString('id-ID') : ''}">
        <button class="x" data-del aria-label="Hapus baris">×</button></div>`;
    const fill = d => { const cur = rateActive(all, d, f).filter(r => coach || r.start_time); return (cur.length ? cur : [{}]).map(rowHtml).join(''); };
    openSheet(`<h2>${coach ? 'Tarif court di sesi coaching' : 'Tarif sewa court'}</h2>
      <p class="sub">${coach ? 'Biaya court per jam untuk sesi coaching yang belum termasuk court.' : 'Harga per jam menurut jam main. Satu sesi yang melewati batas jam dihitung per 30 menit.'}</p>
      <label class="field"><span>Berlaku mulai</span><input class="inp" type="date" id="rtFrom" value="${today()}"></label>
      ${coach ? '' : '<div class="rrow" style="font-size:11.5px;color:var(--muted);margin:0 0 4px"><span>Hari</span><span>Mulai</span><span>Selesai</span><span>Harga / jam</span><span style="width:20px"></span></div>'}
      <div id="rtRows">${fill(today())}</div>
      ${coach ? '' : '<button class="btn ghost" id="rtAdd" style="margin:2px 0 12px">+ Tambah rentang jam</button>'}
      <label style="display:flex;gap:10px;align-items:flex-start;margin:6px 0 14px;font-size:14px;line-height:1.45"><input type="checkbox" id="rtReq" style="-webkit-appearance:checkbox;appearance:auto;width:20px;height:20px;flex:none;margin:1px 0 0;accent-color:#1d3f32">
        <span>Hitung ulang booking ${coach ? 'coaching' : 'sewa'} yang sudah masuk mulai tanggal ini dan <b>belum dibayar</b>. Yang sudah dibayar tetap harga lama.</span></label>
      <div class="grid2"><button class="btn ghost" data-a="back">Batal</button><button class="btn" data-a="save">Simpan tarif</button></div>`,
      b => {
        const money = e => { if (e.target.matches('[data-p]')) e.target.value = e.target.value.replace(/\D/g, '') ? Number(e.target.value.replace(/\D/g, '')).toLocaleString('id-ID') : ''; };
        b.addEventListener('input', money);
        $('#rtFrom').addEventListener('change', e => { if (e.target.value) $('#rtRows').innerHTML = fill(e.target.value); });
        if ($('#rtAdd')) $('#rtAdd').onclick = () => {
          const last = $$('#rtRows .rrow').pop(), st = last ? last.querySelector('[data-e]').value : '15:00';
          $('#rtRows').insertAdjacentHTML('beforeend', rowHtml({ start_time: st, end_time: '22:00' }));
        };
        b.addEventListener('click', e => {
          if (e.target.closest('[data-del]')) { const rows = $$('#rtRows .rrow'); if (rows.length > 1) e.target.closest('.rrow').remove(); return; }
          const a = e.target.closest('[data-a]'); if (!a) return;
          if (a.dataset.a === 'back') return closeSheet();
          busy(a, async () => {
            const rows = $$('#rtRows .rrow').map(r => {
              const p = r.querySelector('[data-p]').value.replace(/\D/g, '');
              if (p === '') throw new Error('Isi harga per jam di setiap baris');
              return coach ? { price: Number(p) } : { day_type: r.querySelector('[data-d]').value, start: r.querySelector('[data-s]').value, end: r.querySelector('[data-e]').value, price: Number(p) };
            });
            const from = $('#rtFrom').value; if (!from) throw new Error('Isi tanggal mulai berlaku');
            const req = $('#rtReq').checked;
            const res = await call(sb.rpc('fn_set_court_rates', { p_from: from, p_for: f, p_rows: rows, p_requote: req }));
            if (res.error) throw new Error(res.error);
            closeSheet(); st.boardCache = {}; st.rangeCache = {};
            toast(`Tarif tersimpan, berlaku ${R.dMid(from)}${req ? ` · ${res.requoted} sesi dihitung ulang` : ''}`);
            rateLoad();
          });
        });
      });
  }

  // Nomor WA coach dan ball boy: dipakai tombol kirim ke masing-masing di Reminder dan Laporan.
  function staffPhones() {
    let el = $('#stfPhones');
    if (!el) { el = document.createElement('div'); el.id = 'stfPhones'; $('#setForm').after(el); }
    el.innerHTML = `<div class="sec">Nomor WA coach &amp; ball boy</div><div class="card">${ref.staff.map(s => `<label class="field"><span>${esc(s.name)}</span><input class="inp" inputmode="tel" data-stf="${s.id}" value="${esc(s.phone || '')}" placeholder="08xx xxxx xxxx"></label>`).join('')}<button class="btn" id="stfSave" type="button">Simpan nomor WA</button></div>`;
    $('#stfSave').onclick = e => busy(e.currentTarget, async () => {
      for (const x of $$('#stfPhones [data-stf]')) {
        const s = ref.staff.find(y => y.id === x.dataset.stf), v = x.value.trim();
        if (!s || v === (s.phone || '')) continue;
        await call(sb.rpc('fn_set_staff_phone', { p_staff: s.id, p_phone: v || null })); s.phone = v;
      }
      toast('Nomor WA tersimpan');
    });
  }
  function dataShow() {
    rateLoad();
    staffPhones();
    const S = ref.settings;
    $('#setForm').innerHTML = SET_FIELDS.map(([k, l, big]) => `<label class="field"><span>${l}</span>${big ? `<textarea class="inp" data-k="${k}">${esc(S[k] || '')}</textarea>` : `<input class="inp" data-k="${k}" value="${esc(S[k] || '')}">`}</label>`).join('')
      + `<button class="btn" id="setSave">Simpan data usaha</button><p class="hint" style="margin:10px 0 0">Langsung dipakai di tiket, invoice, dan pesan WA berikutnya.</p>`;
    $('#gsShow').onclick = e => busy(e.currentTarget, async () => {
      const k = await call(sb.rpc('fn_export_key'));
      if (!k) throw new Error('Kunci ekspor belum ada. Jalankan patch 9 versi terbaru.');
      $('#gsCode').value = window.GGSheetsCode(cfg.SUPABASE_URL, cfg.SUPABASE_ANON_KEY, k); $('#gsBox').classList.remove('hidden');
      try { $('#gsUrl').value = (await call(sb.rpc('fn_sheets_webhook'))) || ''; } catch (err) { }
    });
    $('#gsUrlSave').onclick = e => busy(e.currentTarget, async () => {
      const r = await call(sb.rpc('fn_set_sheets_webhook', { p_url: $('#gsUrl').value.trim() }));
      if (r.error) throw new Error(r.error);
      $('#gsUrlNote').textContent = !r.active ? 'Kirim langsung dimatikan. Log Sesi tetap diperbarui tiap 5 menit.'
        : r.pg_net === false ? 'URL tersimpan, tapi ekstensi pg_net belum aktif di Supabase (Database → Extensions → pg_net). Sementara tetap tiap 5 menit.'
          : 'Tersambung. Sesi masuk ke Log Sesi beberapa detik setelah disimpan.';
      toast(r.active ? 'URL Web App tersimpan' : 'Kirim langsung dimatikan');
    });
    $('#gsCopy').onclick = () => navigator.clipboard.writeText($('#gsCode').value).then(() => toast('Kode disalin'), () => { $('#gsCode').select(); toast('Tekan lama lalu salin', true); });
    $('#setSave').addEventListener('click', e => busy(e.currentTarget, async () => {
      const rows = $$('#setForm [data-k]').map(x => ({ key: x.dataset.k, value: x.value.trim() }));
      await rpcCoded('fn_save_settings', { p_code: null, p_rows: rows });
      rows.forEach(r => ref.settings[r.key] = r.value); toast('Data usaha tersimpan');
    }));
  }

  // =================================================================== TEMPLATE PESAN
  let msgInit = false;
  function msgShow() {
    const have = ref.tpl || {}, ORDER = ['ticket', 'invoice', 'paid_receipt', 'reminder_h1', 'overdue', 'pay_due', 'pay_paid', 'bank_info', 'coach_h1', 'ballboy_h1'];
    const T = ORDER.map(k => have[k] || { key: k, description: TPL_LABEL[k] || k, body: TPL_DEFAULT[k] });
    $('#tplList').innerHTML = T.map(t => `<details class="rbox" data-key="${esc(t.key)}"><summary><span>${esc(t.description || TPL_LABEL[t.key] || t.key)}</span></summary><div style="padding:12px">${TPL_HINT[t.key] ? `<p class="hint" style="margin:0 0 8px">${esc(TPL_HINT[t.key])}</p>` : ''}
      <textarea class="inp" style="min-height:190px;font-size:14px">${esc(t.body)}</textarea>
      <div class="chips" style="margin:8px 0">${TPL_VARS[t.key].map(v => `<button type="button" class="chip" data-ins="${v}" style="min-height:28px;padding:2px 9px;font-size:11.5px">{{${v}}}</button>`).join('')}</div>
      <div class="grid2"><button class="btn ghost sm" data-a="reset" style="width:100%">Kembalikan awal</button><button class="btn sm" data-a="save" style="width:100%">Simpan</button></div></div></details>`).join('') || '<div class="empty">Template belum ada. Jalankan patch 8.</div>';
    if (msgInit) return; msgInit = true;
    $('#tplList').addEventListener('click', e => {
      const card = e.target.closest('[data-key]'); if (!card) return; const ta = card.querySelector('textarea'), k = card.dataset.key;
      const ins = e.target.closest('[data-ins]');
      if (ins) { const p = ta.selectionStart ?? ta.value.length; ta.value = ta.value.slice(0, p) + `{{${ins.dataset.ins}}}` + ta.value.slice(ta.selectionEnd ?? p); ta.focus(); return; }
      const a = e.target.closest('[data-a]'); if (!a) return;
      if (a.dataset.a === 'reset') { ta.value = TPL_DEFAULT[k]; toast('Teks awal dimuat. Tekan Simpan untuk memakainya.'); }
      if (a.dataset.a === 'save') busy(a, async () => {
        const r = await call(sb.from('message_templates').update({ body: ta.value }).eq('key', k).select('key'));
        if (!r || !r.length) throw new Error('Template ini belum ada di database. Jalankan patch 9 terbaru, lalu coba lagi.');
        ref.tpl[k] = Object.assign(ref.tpl[k] || { key: k, description: TPL_LABEL[k] }, { body: ta.value }); toast('Template tersimpan');
      });
    });
  }

  // =================================================================== REMINDER (customer H-1 + grup coach & ball boy)
  let remInit = false, remMode = 'cust';
  async function remShow() {
    if (!remInit) {
      remInit = true; $('#remDate').value = addDays(today(), 1);
      $('#remDate').addEventListener('change', remShow);
      $('#remSeg').addEventListener('click', e => { const b = e.target.closest('[data-m]'); if (!b) return; remMode = b.dataset.m; $$('#remSeg button').forEach(x => x.classList.toggle('on', x === b)); remShow(); });
      $('#msgCopy').addEventListener('click', () => navigator.clipboard.writeText($('#msgOut').value).then(() => toast('Disalin'), () => { $('#msgOut').select(); toast('Tekan lama lalu salin', true); }));
      $('#msgWa').addEventListener('click', () => openWa('', $('#msgOut').value));
    }
    const date = $('#remDate').value || addDays(today(), 1);
    $('#remCust').classList.toggle('hidden', remMode !== 'cust'); $('#remGrp').classList.toggle('hidden', remMode === 'cust');
    if (remMode !== 'cust') {
      $('#msgOut').value = '…'; const pl = $('#remPeople'); pl.innerHTML = '';
      try {
        const b = await getBoard(date, true), coach = remMode === 'coach', key = coach ? 'coach_h1' : 'ballboy_h1';
        const live = b.sessions.filter(x => ['scheduled', 'done'].includes(x.status) && (coach ? x.coach : x.ballboy)).sort((p, q) => (p.start > q.start ? 1 : -1));
        const by = groupBy(live, coach ? 'coach' : 'ballboy'), tgl = R.dLong(date);
        const lines = (a, withHead, n) => (withHead ? [`*${n}* · ${a.length} sesi`] : []).concat(a.map(x => `${hm(x.start)}–${hm(x.end)} · ${coach ? shortClass(x.class) + ' · ' + (x.people || x.customer) : x.customer}`)).join('\n');
        const names = Object.keys(by).sort();
        $('#msgOut').value = names.length ? fillTpl(key, { sapaan: '', tanggal: tgl, jadwal: names.map(n => lines(by[n], true, n)).join('\n\n') }) : `Tidak ada jadwal ${coach ? 'coach' : 'ball boy'} di tanggal ini.`;
        $('#remGrpT').textContent = coach ? 'Kirim ke masing-masing coach' : 'Kirim ke masing-masing ball boy';
        pl.innerHTML = names.map(n => { const sf = ref.staff.find(x => x.name === n) || {};
          return `<div class="item"><div class="bd"><b>${esc(n)}</b><span>${by[n].length} sesi · ${hm(by[n][0].start)}–${hm(by[n][by[n].length - 1].end)}</span></div>
            <div class="rt">${sf.phone ? `<button class="btn sm terra" data-pp="${esc(n)}">Kirim</button>` : '<small>no. WA belum diisi</small>'}</div></div>`; }).join('');
        pl.onclick = e => { const x = e.target.closest('[data-pp]'); if (!x) return; const n = x.dataset.pp, sf = ref.staff.find(y => y.name === n) || {};
          openWa(sf.phone, fillTpl(key, { sapaan: `Halo ${n},`, tanggal: tgl, jadwal: lines(by[n], false) })); x.textContent = 'Kirim lagi'; x.className = 'btn sm ghost'; };
      } catch (e) { $('#msgOut').value = errMsg(e); }
      return;
    }
    const list = $('#remList');
    list.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      const b = await getBoard(date, true), ses = b.sessions.filter(s => s.status === 'scheduled');
      const sent = ses.length ? await call(sb.from('reminder_log').select('session_id,sent_at').eq('kind', 'reminder_h1').in('session_id', ses.map(s => s.id))) : [];
      const done = new Set(sent.map(x => x.session_id));
      list.innerHTML = ses.length ? `<p class="hint">${ses.length} sesi · ${done.size} sudah diingatkan</p><div class="list" style="padding:0">` + ses.map(s => `<div class="item" style="border-left:3px solid ${courtColor(s.court_id)}">
        <div class="tm"><b>${hm(s.start)}</b><small>${hm(s.end)}</small></div>
        <div class="bd"><b>${esc(s.customer)}</b><span>${esc(shortClass(s.class))} · ${esc(s.court)}${s.coach ? ' · ' + esc(s.coach) : ''}</span>${s.outstanding > 0 ? `<span style="color:var(--bad)">sisa ${rp(s.outstanding)}</span>` : ''}</div>
        <div class="rt">${s.phone ? `<button class="btn sm ${done.has(s.id) ? 'ghost' : 'terra'}" data-rem="${s.id}">${done.has(s.id) ? 'Kirim lagi' : 'Kirim'}</button>${done.has(s.id) ? '<span class="sent">Terkirim</span>' : ''}` : '<small style="color:var(--muted)">tanpa no. WA</small>'}</div></div>`).join('') + '</div>'
        : '<div class="empty">Tidak ada sesi terjadwal di tanggal ini.</div>';
      list.onclick = e => {
        const x = e.target.closest('[data-rem]'); if (!x) return; const s = ses.find(y => y.id === x.dataset.rem);
        const m = fillTpl('reminder_h1', {
          nama: s.customer, kelas: s.class, tanggal: R.dLong(s.date), jam: `${hm(s.start)}–${hm(s.end)}`, court: s.court, coach: s.coach ? ' · ' + s.coach : '',
          pembayaran: s.outstanding > 0 ? `Sisa pembayaran *${rp(s.outstanding)}*.\n${rekening()}` : ''
        });
        openWa(s.phone, m); logMsg('reminder_h1', { customer_id: s.customer_id, session_id: s.id, invoice_id: s.invoice_id || null, message: m });
        x.textContent = 'Kirim lagi'; x.className = 'btn sm ghost'; if (!x.nextElementSibling) x.insertAdjacentHTML('afterend', '<span class="sent">Terkirim</span>');
      };
    } catch (e) { list.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }

  // =================================================================== LAPORAN
  const rep = { t: 'income', init: false, rows: [], seq: 0 };
  function repRange(q) {
    const t = today(), [y, m] = t.split('-').map(Number);
    if (q === 'week') return [monday(t), addDays(monday(t), 6)];
    if (q === 'last') { const a = ymd(new Date(y, m - 2, 1)), b = ymd(new Date(y, m - 1, 0)); return [a, b]; }
    return [ymd(new Date(y, m - 1, 1)), ymd(new Date(y, m, 0))];
  }
  function repShow() {
    if (!rep.init) {
      rep.init = true; [$('#repFrom').value, $('#repTo').value] = repRange('month');
      $('#repCoach').innerHTML = '<option value="">Semua coach</option>' + ref.staff.filter(x => /coach/.test(x.role)).map(x => `<option value="${x.id}">${esc(x.name)}</option>`).join('');
      $('#repTabs').addEventListener('click', e => { const b = e.target.closest('[data-t]'); if (!b) return; rep.t = b.dataset.t; $$('#repTabs button').forEach(x => x.classList.toggle('on', x === b)); repLoad(); });
      $('#repQuick').addEventListener('click', e => { const b = e.target.closest('[data-q]'); if (!b) return; $$('#repQuick .chip').forEach(x => x.classList.toggle('on', x === b)); [$('#repFrom').value, $('#repTo').value] = repRange(b.dataset.q); repLoad(); });
      ['#repFrom', '#repTo', '#repCoach', '#repDone'].forEach(k => $(k).addEventListener('change', () => { if (k === '#repFrom' || k === '#repTo') $$('#repQuick .chip').forEach(x => x.classList.remove('on')); repLoad(); }));
      $('#repPdf').addEventListener('click', e => busy(e.currentTarget, repPdf));
      $('#repOut').addEventListener('click', e => { const p = e.target.closest('[data-proof]'); if (p) proofView(p.dataset.proof); const rc = e.target.closest('[data-recap]'); if (rc) busy(rc, () => coachRecap(rc.dataset.recap, !!rc.dataset.send)); });
    }
    repLoad();
  }
  const hrs = h => (Math.round(h * 100) / 100).toString().replace('.', ',');
  const sumBy = (a, k) => a.reduce((s, r) => s + Number(r[k] || 0), 0);
  const groupBy = (a, k) => a.reduce((o, r) => ((o[r[k]] = o[r[k]] || []).push(r), o), {});
  const MET = { transfer: 'Transfer', qris: 'QRIS', cash: 'Tunai', ayo: 'AYO', midtrans: 'Midtrans', unknown: 'Lainnya' };
  async function repLoad() {
    const from = $('#repFrom').value, to = $('#repTo').value, out = $('#repOut'), seq = ++rep.seq;
    $('#repCoachF').classList.toggle('hidden', rep.t !== 'coach'); $('#repDoneF').classList.toggle('hidden', rep.t === 'income');
    if (!from || !to || to < from) { out.innerHTML = '<div class="empty">Pilih rentang tanggal.</div>'; return; }
    out.innerHTML = '<div class="empty"><span class="spin"></span></div>';
    try {
      const only = $('#repDone').checked;
      const rows = rep.t === 'income' ? await call(sb.rpc('fn_income_report', { p_from: from, p_to: to }))
        : rep.t === 'coach' ? await call(sb.rpc('fn_coaching_report', { p_from: from, p_to: to, p_coach: $('#repCoach').value || null, p_only_done: only }))
          : await call(sb.rpc('fn_ballboy_report', { p_from: from, p_to: to, p_only_done: only }));
      if (seq !== rep.seq) return;
      rep.rows = rows || [];
      out.innerHTML = rep.t === 'income' ? repIncomeHtml(rep.rows) : rep.t === 'coach' ? repCoachHtml(rep.rows) : repBbHtml(rep.rows);
      if (rep.t === 'income') repThumbs();
    } catch (e) { out.innerHTML = `<div class="empty">${esc(errMsg(e))}</div>`; }
  }
  function repIncomeHtml(rows) {
    if (!rows.length) return '<div class="empty">Belum ada uang masuk di rentang ini.</div>';
    const byM = groupBy(rows, 'method'), byD = groupBy(rows, 'paid_on');
    return `<div class="kpis"><div class="kpi big"><span>Total uang masuk</span><b>${rp(sumBy(rows, 'amount'))}</b></div>
      ${Object.entries(byM).map(([m, a]) => `<div class="kpi"><span>${MET[m] || m} · ${a.length}</span><b>${rp(sumBy(a, 'amount'))}</b></div>`).join('')}
      <div class="kpi"><span>Dengan bukti TF</span><b>${rows.filter(r => r.proof_path).length} dari ${rows.length}</b></div></div>`
      + Object.keys(byD).sort().reverse().map(d => `<div class="rbox"><h4><span>${esc(R.dLong(d))}</span><span>${rp(sumBy(byD[d], 'amount'))}</span></h4>${byD[d].map(r => `<div class="rrow">
        ${r.proof_path ? `<img class="thumb" data-proof="${esc(r.proof_path)}" alt="Bukti">` : ''}
        <div class="l"><b>${esc(r.payer || r.customer)}</b><span>${r.payer && r.payer !== r.customer ? esc(r.customer) + ' · ' : ''}${esc(MET[r.method] || r.method)}${r.invoices ? ' · ' + esc(r.invoices) : ''}${r.covers ? '<br>' + esc(r.covers) : ''}</span></div>
        <div class="r">${rp(r.amount)}${r.reference ? `<small>${esc(r.reference)}</small>` : ''}</div></div>`).join('')}</div>`).join('');
  }
  async function repThumbs() {
    const imgs = $$('#repOut img[data-proof]').slice(0, 80);
    for (const im of imgs) {
      const { data } = await sb.storage.from('payment-proofs').createSignedUrl(im.dataset.proof.replace(/^payment-proofs\//, ''), 900);
      if (data && data.signedUrl) im.src = data.signedUrl;
    }
  }
  async function proofView(path) {
    const { data } = await sb.storage.from('payment-proofs').createSignedUrl(path.replace(/^payment-proofs\//, ''), 600);
    openSheet(`<h2>Bukti transfer</h2>${data && data.signedUrl ? `<img src="${esc(data.signedUrl)}" alt="Bukti transfer" style="width:100%;border-radius:12px">` : '<p>Gambar tidak bisa dibuka.</p>'}`);
  }
  // ringkasan per jenis kelas (Private, Semi-Private, Academy, ...)
  function byClass(rows) {
    const g = groupBy(rows.map(r => Object.assign({ _k: shortClass(r.class) }, r)), '_k');
    return Object.entries(g).map(([k, a]) => ({ k, n: a.length, h: sumBy(a, 'hours'), c: sumBy(a, 'commission'), net: sumBy(a, 'coaching_net') }))
      .sort((x, y) => y.n - x.n);
  }
  const ST2 = { done: 'Selesai', scheduled: 'Terjadwal' };
  function repCoachHtml(rows) {
    if (!rows.length) return '<div class="empty">Tidak ada sesi coaching di rentang ini.</div>';
    const by = groupBy(rows, 'coach'), cls = byClass(rows);
    return `<div class="kpis"><div class="kpi big"><span>Total komisi coach</span><b>${rp(sumBy(rows, 'commission'))}</b></div>
      <div class="kpi"><span>Sesi</span><b>${rows.length}</b></div><div class="kpi"><span>Jam</span><b>${hrs(sumBy(rows, 'hours'))}</b></div></div>
      <div class="rbox"><h4><span>Per kelas</span></h4><table class="ctable"><tr><th>Kelas</th><th>Sesi</th><th>Jam</th><th>Komisi</th></tr>
        ${cls.map(x => `<tr><td>${esc(x.k)}</td><td>${x.n}</td><td>${hrs(x.h)}</td><td>${rp(x.c)}</td></tr>`).join('')}
        <tr class="tot"><td>Total</td><td>${rows.length}</td><td>${hrs(sumBy(rows, 'hours'))}</td><td>${rp(sumBy(rows, 'commission'))}</td></tr></table></div>
      <div class="sec">Per coach · ketuk untuk rincian</div>`
      + Object.entries(by).sort((a, b) => sumBy(b[1], 'commission') - sumBy(a[1], 'commission')).map(([c, a]) => `<details class="rbox"${Object.keys(by).length === 1 ? ' open' : ''}>
        <summary><span>${esc(c)}<small>${a.length} sesi · ${hrs(sumBy(a, 'hours'))} jam · ${byClass(a).map(x => `${esc(x.k)} ${x.n}`).join(', ')}</small></span><span class="r">${rp(sumBy(a, 'commission'))}</span></summary>
        <div class="recap"><button class="btn sm light" data-recap="${esc(c)}">Gambar rekap</button><button class="btn sm" data-recap="${esc(c)}" data-send="1">Kirim ke coach</button></div>
        ${a.map(r => `<details class="rr"><summary><b>${esc(R.dMid(r.date))} · ${hm(r.start)}–${hm(r.end)}</b><span class="r">${rp(r.commission)}</span></summary>
          <dl><dt>Kelas</dt><dd>${esc(r.class)}</dd><dt>Peserta</dt><dd>${esc(r.people || '-')}</dd><dt>Court</dt><dd>${esc(r.court)}</dd><dt>Durasi</dt><dd>${hrs(r.hours)} jam</dd>
          <dt>Harga coaching</dt><dd>${rp(r.coaching_list)}</dd><dt>Coaching (net)</dt><dd>${rp(r.coaching_net)}</dd><dt>Court</dt><dd>${rp(r.court_net)}</dd>${r.addon ? `<dt>Ball boy</dt><dd>${rp(r.addon)}</dd>` : ''}
          <dt>Total tagihan</dt><dd>${rp(r.total)}</dd><dt>Status</dt><dd>${ST2[r.status] || r.status} · ${PAY[r.pay_status] || r.pay_status}</dd></dl></details>`).join('')}</details>`).join('');
  }
  // rekap per coach: kelas, sesi, jam, komisi (tanpa pendapatan) → gambar untuk dikirim ke coach
  async function coachRecap(coach, send) {
    const rows = rep.rows.filter(r => r.coach === coach), from = $('#repFrom').value, to = $('#repTo').value;
    const cv = await R.drawRecap({ coach, from, to, rows: byClass(rows), made: `Golden Grove Padel · dibuat ${R.dShort(today())}` });
    const blob = await canvasBlob(cv), name = safeName(`Rekap komisi ${coach} ${from} sd ${to}.png`);
    const sf = ref.staff.find(x => x.name === coach) || {};
    const text = `Halo ${coach}, berikut rekap komisi coaching ${R.dMid(from)} – ${R.dMid(to)}: ${rows.length} sesi, total ${rp(sumBy(rows, 'commission'))}.`;
    if (send) return shareFile(blob, name, text);
    const url = URL.createObjectURL(blob);
    openSheet(`<h2>Rekap ${esc(coach)}</h2><p class="sub">${esc(R.dMid(from))} – ${esc(R.dMid(to))}</p>
      <img src="${url}" alt="Rekap komisi" style="width:100%;border-radius:12px;margin-bottom:12px">
      <div class="grid2"><button class="btn" data-a="share">Bagikan</button><button class="btn ghost" data-a="dl">Unduh</button></div>
      ${sf.phone ? `<button class="btn light" data-a="wa" style="margin-top:8px">Buka chat WA ${esc(coach)}</button><p class="hint">Chat terbuka dengan teks; lampirkan gambar dari tombol Bagikan.</p>` : ''}`,
      b => b.addEventListener('click', e => { const x = e.target.closest('[data-a]'); if (!x) return;
        if (x.dataset.a === 'share') shareFile(blob, name, text); if (x.dataset.a === 'dl') downloadBlob(blob, name); if (x.dataset.a === 'wa') openWa(sf.phone, text); }));
  }
  function repBbHtml(rows) {
    if (!rows.length) return '<div class="empty">Tidak ada sesi ball boy di rentang ini.</div>';
    const by = groupBy(rows, 'ballboy');
    return `<div class="kpis"><div class="kpi big"><span>Total komisi ball boy</span><b>${rp(sumBy(rows, 'commission'))}</b></div>
      <div class="kpi"><span>Sesi · jam</span><b>${rows.length} · ${hrs(sumBy(rows, 'hours'))}</b></div><div class="kpi"><span>Ditagih ke customer</span><b>${rp(sumBy(rows, 'billed'))}</b></div></div>
      <div class="sec">Per ball boy · ketuk untuk rincian</div>`
      + Object.entries(by).map(([n, a]) => `<details class="rbox"${Object.keys(by).length === 1 ? ' open' : ''}><summary><span>${esc(n)}<small>${a.length} sesi · ${hrs(sumBy(a, 'hours'))} jam</small></span><span class="r">${rp(sumBy(a, 'commission'))}</span></summary>
        ${a.map(r => `<details class="rr"><summary><b>${esc(R.dMid(r.date))} · ${hm(r.start)}–${hm(r.end)}</b><span class="r">${rp(r.commission)}</span></summary>
          <dl><dt>Court</dt><dd>${esc(r.court)}</dd><dt>Customer</dt><dd>${esc(r.customer)}</dd><dt>Kelas</dt><dd>${esc(r.class || '-')}</dd><dt>Durasi</dt><dd>${hrs(r.hours)} jam</dd><dt>Ditagih</dt><dd>${rp(r.billed)}</dd></dl></details>`).join('')}</details>`).join('');
  }
  async function loadProof(path) {
    const { data, error } = await sb.storage.from('payment-proofs').download(path.replace(/^payment-proofs\//, ''));
    if (error || !data) throw error || new Error('kosong');
    const bmp = await createImageBitmap(data), s = Math.min(1, 900 / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas'); c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    return { url: c.toDataURL('image/jpeg', 0.8), w: c.width, h: c.height };
  }
  async function repPdf() {
    const from = $('#repFrom').value, to = $('#repTo').value;
    if (!rep.rows.length) throw new Error('Tidak ada data untuk dibuat PDF');
    const opts = { from, to, meta: `Dibuat ${desk.name} · ${R.dShort(today())}`, company: ref.settings.company_name, loadProof, progress: m => toast(m), shortClass };
    let blob, name;
    if (rep.t === 'income') { blob = await GGReports.income(rep.rows, opts); name = `Pemasukan ${from} sd ${to}.pdf`; }
    else if (rep.t === 'coach') {
      const cid = $('#repCoach').value, cn = cid ? (ref.staff.find(x => x.id === cid) || {}).name : '';
      blob = await GGReports.coaching(rep.rows, Object.assign(opts, { coachName: cn })); name = `Coaching ${cn ? cn + ' ' : ''}${from} sd ${to}.pdf`;
    } else { blob = await GGReports.ballboy(rep.rows, opts); name = `Komisi ball boy ${from} sd ${to}.pdf`; }
    downloadBlob(blob, name.replace(/[^\w .-]+/g, '-'));
  }

  // =================================================================== BUKTI TRANSFER (dibagikan dari m-banking)
  // Android: aplikasi terpasang di layar utama muncul di menu Bagikan. sw.js menyimpan gambar sebentar lalu membuka halaman ini.
  const SHARE_URL = () => new URL('shared-proof', location.href.split('#')[0]).href;
  async function takeShared() {
    try { if (!('caches' in window)) return null; const c = await caches.open('gg-share'); const r = await c.match(SHARE_URL()); if (!r) return null; const b = await r.blob(); return new File([b], 'bukti.jpg', { type: b.type || 'image/jpeg' }); } catch (e) { return null; }
  }
  const dropShared = () => { try { caches.open('gg-share').then(c => c.delete(SHARE_URL())); } catch (e) { } };
  const b64File = (b64, mime) => { const bin = atob(String(b64).replace(/\s/g, '')), u = new Uint8Array(bin.length); for (let i = 0; i < bin.length; i++) u[i] = bin.charCodeAt(i); return new File([u], 'bukti.jpg', { type: mime || 'image/jpeg' }); };
  async function buktiShow() {
    const el = $('#bkt'), shared = await takeShared();
    el.innerHTML = `<div class="sec" style="margin-top:4px">Kotak masuk <span id="ibN"></span></div><div id="ibList"><div class="empty" style="padding:14px"><span class="spin"></span></div></div>
      <div class="card"><label class="field" style="margin:0"><span>${shared ? 'Bukti dari menu Bagikan' : 'Atau pilih gambar dari galeri'}</span><input class="inp" type="file" id="bktFile" accept="image/*" style="padding:8px"></label>
      <img id="bktImg" class="hidden" alt="Bukti" style="width:100%;max-height:280px;object-fit:contain;border-radius:12px;margin-top:12px;background:var(--surface2)"><div id="bktNote" class="ocrnote hidden" style="margin:12px 0 0"></div></div>
      <div id="bktList"></div>
      ${isFull() ? '<details class="rbox" id="scBox"><summary><span>Pasang pintasan iPhone<small>Bagikan bukti dari WhatsApp / m-banking langsung ke sini</small></span></summary><div style="padding:12px" id="scBody"><span class="spin"></span></div></details>' : ''}`;
    let inboxId = null;
    const run = async (file, ibId) => {
      if (!file) return;
      inboxId = ibId || null;
      $('#bktImg').src = URL.createObjectURL(file); $('#bktImg').classList.remove('hidden');
      $('#bktImg').scrollIntoView({ behavior: 'smooth', block: 'center' });
      const note = $('#bktNote'); note.className = 'ocrnote busy'; note.innerHTML = '<span class="spin" style="width:14px;height:14px;vertical-align:-2px"></span> Membaca nominal, tanggal, dan jam…';
      let r = {};
      try { r = await window.GGOcr.read(file); } catch (e) { }
      note.className = 'ocrnote';
      note.innerHTML = r.amount ? `Terbaca <b>${rp(r.amount)}</b>${r.date ? ' · ' + esc(R.dMid(r.date)) : ''}${r.time ? ' · ' + esc(hm(r.time)) : ''}${r.reference ? ' · ref ' + esc(r.reference) : ''}. Pilih tagihannya di bawah.` : 'Nominal tidak terbaca. Pilih tagihannya, lalu isi manual.';
      const rows = await call(sb.from('v_invoice_balance').select('invoice_id,number,customer,issued_on,outstanding,pay_status').in('pay_status', ['belum_bayar', 'dp']).neq('invoice_status', 'void').order('issued_on', { ascending: false }).limit(300));
      const amt = r.amount || 0;
      // tagihan group (clinic, play with coach): nominal per orang juga dianggap cocok
      rows.forEach(x => { const o = Number(x.outstanding); x._per = amt > 0 && o > amt && o % amt === 0 && o / amt <= 8; x._d = !amt ? 0 : o === amt ? 0 : x._per ? 1 : 2 + Math.abs(o - amt); });
      if (amt) rows.sort((a, b) => a._d - b._d);
      const draw = q => {
        const t = (q || '').toLowerCase(), list = rows.filter(x => !t || (x.customer + ' ' + x.number).toLowerCase().includes(t)).slice(0, 25);
        $('#bktRows').innerHTML = list.map(x => `<button class="item" data-inv="${x.invoice_id}"><div class="bd"><b>${esc(x.customer)}</b><span>${esc(x.number)} · ${esc(R.dShort(x.issued_on))}</span>${amt && Number(x.outstanding) === amt ? '<span class="sent">Nominal cocok</span>' : x._per ? `<span class="sent">Cocok per orang (${Math.round(Number(x.outstanding) / amt)} peserta)</span>` : ''}</div>
          <div class="rt"><span class="num">${rp(x.outstanding)}</span><span class="pill ${x.pay_status}">${PAY[x.pay_status]}</span></div></button>`).join('') || '<div class="empty">Tidak ada tagihan terbuka yang cocok.</div>';
      };
      $('#bktList').innerHTML = `<div class="sec">Untuk tagihan</div><input class="inp" id="bktQ" placeholder="Cari nama customer atau nomor invoice" style="margin-bottom:10px"><div class="list" id="bktRows" style="padding:0"></div>`;
      draw(''); $('#bktQ').addEventListener('input', debounce(() => draw($('#bktQ').value), 200));
      $('#bktRows').onclick = e => {
        const b = e.target.closest('[data-inv]'); if (!b) return;
        const id = inboxId;
        openPay(b.dataset.inv, null, { file, done: () => { dropShared(); if (id) sb.rpc('fn_inbox_done', { p_id: id }).then(() => { }, () => { }); } });
      };
    };
    $('#bktFile').addEventListener('change', e => run(e.target.files[0]));
    // kotak masuk dari Pintasan
    try {
      const items = await call(sb.rpc('fn_inbox_list'));
      $('#ibN').textContent = items.length ? items.length + ' baru' : '';
      $('#ibList').innerHTML = items.length ? `<div class="inbox">${items.map((x, i) => `<button data-ib="${i}"><img src="data:${esc(x.mime)};base64,${String(x.b64).replace(/\s/g, '')}" alt="Bukti ${i + 1}"><small>${esc(new Date(x.created_at).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }))}</small></button>`).join('')}</div>`
        : '<p class="hint" style="margin:0 0 12px">Belum ada bukti masuk. Kirim dari iPhone lewat pintasan "Kirim ke Golden Grove".</p>';
      $('#ibList').onclick = e => { const b = e.target.closest('[data-ib]'); if (!b) return; const x = items[+b.dataset.ib]; run(b64File(x.b64, x.mime), x.id); };
    } catch (e) { $('#ibList').innerHTML = `<p class="hint">${esc(errMsg(e))}</p>`; }
    if (shared) run(shared);
    const box = $('#scBox');
    if (box) box.addEventListener('toggle', async () => {
      if (!box.open || box.dataset.ok) return; box.dataset.ok = 1;
      const key = await call(sb.rpc('fn_inbox_key')).catch(() => null);
      const url = location.origin + '/api/inbox';
      const cb = (lbl, v) => `<div class="cap" style="margin-top:6px">${lbl}</div><div class="codebox"><span>${esc(v)}</span><button class="btn sm light" data-copy="${esc(v)}">Salin</button></div>`;
      $('#scBody').innerHTML = `<ol class="steps">
        <li>Buka app <b>Pintasan</b> (Shortcuts) → <b>+</b> → beri nama <b>Kirim ke Golden Grove</b>.</li>
        <li>Ketuk ⓘ → nyalakan <b>Tampilkan di Lembar Bagikan</b> (Show in Share Sheet), jenis input: <b>Gambar</b>.</li>
        <li>Tambah tindakan <b>Ubah Ukuran Gambar</b> (Resize Image) → lebar 1200.</li>
        <li>Tambah <b>Konversi Gambar</b> (Convert Image) → JPEG.</li>
        <li>Tambah <b>Enkode Base64</b> (Base64 Encode), baris baru: Tidak ada.</li>
        <li>Tambah <b>Dapatkan Isi URL</b> (Get Contents of URL) → URL di bawah, Metode <b>POST</b>.<br>Isi Permintaan <b>JSON</b>: <b>p_key</b> (Teks) = Kunci, <b>p_image</b> (Teks) = hasil Base64.</li>
        <li>Opsional: <b>Tampilkan Pemberitahuan</b> "Bukti terkirim".</li></ol>
        ${cb('URL', url)}${key ? cb('Kunci', key) : ''}
        <p class="hint" style="margin:6px 0 10px">Pakai: dari WhatsApp atau m-banking, tekan Bagikan → <b>Kirim ke Golden Grove</b>. Bukti muncul di Kotak masuk ini. Bukti yang tidak dipakai terhapus sendiri setelah 14 hari.</p>
        <button class="btn sm ghost" id="scNew">Buat kunci baru</button>`;
      $('#scBody').onclick = async e => {
        const c = e.target.closest('[data-copy]'); if (c) return navigator.clipboard.writeText(c.dataset.copy).then(() => toast('Disalin'), () => toast('Tekan lama lalu salin', true));
        if (e.target.id === 'scNew' && await confirmSheet('Buat kunci baru?', 'Pintasan yang memakai kunci lama berhenti bekerja sampai kuncinya diganti.', 'Buat baru', true)) {
          await call(sb.rpc('fn_inbox_new_key')); box.dataset.ok = ''; box.open = false; toast('Kunci baru dibuat. Buka lagi untuk melihat.');
        }
      };
    });
  }

  // ---------------------------------------------------------------- mulai: logo pembuka lalu beranda
  (async () => {
    const t0 = Date.now();
    const done = () => { const wait = Math.max(0, 1600 - (Date.now() - t0)); setTimeout(() => { $('#splash').classList.add('out'); setTimeout(() => $('#splash').remove(), 600); }, wait); };
    if (!cfg.SUPABASE_URL || !cfg.SUPABASE_ANON_KEY) { done(); return showSetup(); }
    setDesk(null);
    try { connect(); await deskCheck(); await loadRef(); if (desk) await loadStaffRef(); }
    catch (e) { toast(errMsg(e), true); }
    if ('serviceWorker' in navigator && location.protocol === 'https:') navigator.serviceWorker.register('sw.js').catch(() => { });
    $('#app').classList.remove('hidden'); route(); done();
  })();
})();
