'use strict';
// Booking online pelanggan (#/reservasi) dan daftarnya untuk admin (#/online). Data langsung dari server, tanpa data contoh.
window.GGReserve = (() => {
  const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const fmt = (s, opt) => new Date(s + 'T00:00:00').toLocaleDateString('id-ID', opt);
  const longDate = s => fmt(s, { weekday: 'long', day: 'numeric', month: 'long' });
  const cookie = name => { const hit = document.cookie.split('; ').find(c => c.startsWith(name + '=')); return hit ? decodeURIComponent(hit.slice(name.length + 1)) : ''; };

  async function api(path, body) {
    const res = await fetch('/api/' + path, {
      method: body ? 'POST' : 'GET',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
      body: body ? JSON.stringify(body) : undefined
    });
    const json = await res.json().catch(() => null);
    if (res.ok) return json;
    if (res.status === 429) throw new Error('Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.');
    throw new Error((json && json.message) || `Server tidak bisa dihubungi (${res.status}). Coba lagi.`);
  }

  // Foto dikecilkan di HP sebelum dikirim: hemat kuota, dan data lokasi di dalam foto ikut terbuang.
  async function shrink(file) {
    const img = await createImageBitmap(file);
    const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
    const c = document.createElement('canvas');
    c.width = Math.round(img.width * scale);
    c.height = Math.round(img.height * scale);
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    return c.toDataURL('image/jpeg', .85);
  }

  let opt = null, f = null, seq = 0, timer = 0;

  const cls = () => opt.classes.find(c => c.id === f.cls);
  const rental = () => cls().category === 'rental';
  const slot = () => f.slots.find(s => s.start === f.start);
  const endOf = start => { const [h, m] = start.split(':').map(Number), t = h * 60 + m + f.minutes; return `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(t % 60).padStart(2, '0')}`; };

  const pick = (name, value, on, label, extra = '') => `<label class="pick ${extra}"><input type="radio" name="${name}" value="${esc(value)}" ${on ? 'checked' : ''}><span>${label}</span></label>`;

  // Court digambar dari atas (garis servis dan net), supaya memilih lapangan terasa seperti memilih di tempatnya.
  const courtArt = '<svg viewBox="0 0 100 190" aria-hidden="true"><rect x="3" y="3" width="94" height="184" rx="3"/><path d="M3 41H97M3 149H97M50 41V149"/><path class="net" d="M0 95H100"/></svg>';

  async function show(el, parts) {
    clearInterval(timer);
    if (parts[0] === 'status' && parts[1]) return statusPage(el, parts[1]);
    el.innerHTML = '<div class="rsv"><span class="spin"></span></div>';
    try { opt = await api('online/options'); } catch (e) { el.innerHTML = `<div class="rsv"><p class="rerr">${esc(e.message)}</p></div>`; return; }
    if (!f || !opt.classes.some(c => c.id === f.cls)) {
      f = { cls: opt.classes[0] && opt.classes[0].id, coach: '', people: 1, date: iso(new Date()), minutes: 60, start: '', court: '', slots: [], method: opt.midtrans ? 'midtrans' : 'transfer', proof: '', name: '', phone: '' };
    }
    // datang dari papan "jam kosong" di halaman depan: #/reservasi/14:00/<court>
    if (/^\d\d:00$/.test(parts[0] || '')) { f.date = iso(new Date()); f.start = parts[0]; f.court = parts[1] || ''; }
    if (!f.cls) { el.innerHTML = '<div class="rsv"><p class="rerr">Booking online belum dibuka. Hubungi kami lewat WhatsApp.</p></div>'; return; }
    form(el);
  }

  const arrow = d => `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${d < 0 ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7'}"/></svg>`;
  const lastDay = () => { const d = new Date(); d.setDate(d.getDate() + opt.max_days); return iso(d); };

  // Satu bulan, Senin di kiri. Tanggal di luar masa booking tidak bisa dipilih.
  function calendar(el) {
    const today = iso(new Date()), last = lastDay();
    const [y, m] = f.month.split('-').map(Number);
    const lead = (new Date(y, m - 1, 1).getDay() + 6) % 7;
    const cells = [...Array(new Date(y, m, 0).getDate())].map((_, i) => {
      const d = `${f.month}-${String(i + 1).padStart(2, '0')}`;
      return `<label class="pick calday ${d === today ? 'caltoday' : ''}" ${i ? '' : `style="grid-column-start:${lead + 1}"`}><input type="radio" name="date" value="${d}" aria-label="${esc(longDate(d))}" ${d === f.date ? 'checked' : ''} ${d < today || d > last ? 'disabled' : ''}><span>${i + 1}</span></label>`;
    }).join('');
    el.querySelector('#rsvCal').innerHTML = `<div class="calhead">
        <button type="button" data-month="-1" aria-label="Bulan sebelumnya" ${f.month <= today.slice(0, 7) ? 'disabled' : ''}>${arrow(-1)}</button>
        <b aria-live="polite">${esc(fmt(f.month + '-01', { month: 'long', year: 'numeric' }))}</b>
        <button type="button" data-month="1" aria-label="Bulan berikutnya" ${f.month >= last.slice(0, 7) ? 'disabled' : ''}>${arrow(1)}</button></div>
      <div class="calgrid">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(d => `<abbr>${d}</abbr>`).join('')}${cells}</div>`;
  }

  const classNote = c => c.category === 'rental' ? 'Lapangan saja, 1 sampai 3 jam' : `${c.max_participants < 2 ? '1 orang' : `Sampai ${c.max_participants} orang`}, ${c.default_duration_min} menit`;

  function form(el) {
    f.month = f.date.slice(0, 7);
    el.innerHTML = `<div class="rsv">
      <form id="rsvForm" novalidate>
        <fieldset><legend>Main apa</legend><div class="picks">${opt.classes.map(c => pick('cls', c.id, c.id === f.cls, `<b>${esc(c.name)}</b><small>${esc(classNote(c))}</small>`)).join('')}</div>
          <div id="rsvCoach"></div></fieldset>
        <fieldset><legend>Kapan</legend>
          <div class="rwhenbox"><div class="rwhengrid">
            <div class="cal" id="rsvCal"></div>
            <div class="rslots"><div id="rsvDur"></div>
              <div id="rsvTimes" class="times" aria-live="polite"></div></div>
          </div></div></fieldset>
        <fieldset><legend>Pilih court</legend><div id="rsvCourts" class="rcourts"></div></fieldset>
        <fieldset><legend>Data kamu</legend>
          <label class="field"><span>Nama lengkap</span><input class="inp" name="name" autocomplete="name" maxlength="80" value="${esc(f.name)}"></label>
          <label class="field"><span>Nomor WhatsApp</span><input class="inp" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="08…" value="${esc(f.phone)}"></label></fieldset>
        <fieldset><legend>Bayar</legend>
          <div class="picks pays">${opt.midtrans ? pick('method', 'midtrans', f.method === 'midtrans', '<b>QRIS, e-wallet, atau virtual account</b><small>Lewat Midtrans. Booking langsung terkonfirmasi.</small>') : ''}
            ${pick('method', 'transfer', f.method === 'transfer', '<b>Transfer bank manual</b><small>Unggah bukti, lalu tunggu persetujuan admin.</small>')}</div>
          <div id="rsvBank"></div></fieldset>
      </form>
      <aside class="rsum">
        <div id="rsvSum" aria-live="polite"></div>
        <p class="rerr" id="rsvErr" role="alert"></p>
        <button class="rbtn" id="rsvGo" type="submit" form="rsvForm"></button>
        <p class="rnote">Lunas di muka. Slot ditahan 24 jam selama pembayaran diproses.</p>
      </aside>
      <details class="rfind"><summary>Sudah booking? Cek status</summary>
        <form id="rsvFind" novalidate>
          <label class="field"><span>Kode booking</span><input class="inp" name="code" autocapitalize="characters" autocomplete="off" maxlength="12"></label>
          <label class="field"><span>Nomor WhatsApp</span><input class="inp" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20"></label>
          <button class="rbtn ghost">Cek status</button><p class="rerr" role="alert"></p>
        </form></details>
    </div>`;

    const q = s => el.querySelector(s);
    q('#rsvForm').addEventListener('input', e => {
      const { name, value } = e.target;
      if (name === 'name' || name === 'phone') { f[name] = value; return; }
      if (name === 'proof') { proof(el, e.target); return; }
      if (name === 'cls') { f.cls = value; f.coach = ''; f.start = ''; f.court = ''; f.people = 1; options(el); load(el); }
      else if (name === 'coach' || name === 'date' || name === 'minutes' || name === 'people') { f[name] = name === 'minutes' || name === 'people' ? Number(value) : value; if (name === 'date') f.start = ''; load(el); }
      else if (name === 'start') { f.start = value; courts(el); summary(el); }
      else if (name === 'court') { f.court = value; summary(el); }
      else if (name === 'method') { f.method = value; bank(el); summary(el); }
    });
    q('#rsvCal').addEventListener('click', e => {
      const btn = e.target.closest('[data-month]');
      if (!btn) return;
      const [y, m] = f.month.split('-').map(Number);
      f.month = iso(new Date(y, m - 1 + Number(btn.dataset.month), 1)).slice(0, 7);
      calendar(el);
      const same = q(`#rsvCal [data-month="${btn.dataset.month}"]`);
      (same.disabled ? q('#rsvCal [data-month]:not(:disabled)') : same)?.focus();
    });
    q('#rsvForm').addEventListener('submit', e => { e.preventDefault(); submit(el); });
    q('#rsvFind').addEventListener('submit', async e => {
      e.preventDefault();
      const form = e.currentTarget, err = form.querySelector('.rerr');
      err.textContent = '';
      if (!form.code.value.trim() || !form.phone.value.trim()) { err.textContent = 'Isi kode booking dan nomor WhatsApp.'; return; }
      try { const r = await api('online/status', { code: form.code.value, phone: form.phone.value }); location.hash = '#/reservasi/status/' + r.token; }
      catch (ex) { err.textContent = ex.message; }
    });
    calendar(el); options(el); bank(el); load(el);
  }

  // Coach, jumlah orang, dan durasi bergantung pada kelas yang dipilih.
  function options(el) {
    const c = cls();
    f.minutes = rental() ? 60 : c.default_duration_min;
    el.querySelector('#rsvCoach').innerHTML = (rental() || !c.uses_coach ? '' : `<p class="rlab">Coach</p><div class="chips2">${opt.coaches.map(x => pick('coach', x.id, x.id === f.coach, esc(x.name), 'chip2')).join('')}</div>`)
      + (rental() || c.max_participants < 2 ? '' : `<p class="rlab">Jumlah orang</p><div class="chips2">${[...Array(c.max_participants)].map((_, i) => pick('people', i + 1, i + 1 === f.people, i + 1, 'chip2')).join('')}</div>`);
    el.querySelector('#rsvDur').innerHTML = rental()
      ? `<p class="rlab">Lama main</p><div class="chips2">${[60, 90, 120, 180].map(m => pick('minutes', m, m === f.minutes, `${String(m / 60).replace('.', ',')} jam`, 'chip2')).join('')}</div>`
      : `<p class="rlab">Lama sesi ${c.default_duration_min} menit</p>`;
  }

  function bank(el) {
    const b = opt.bank, box = el.querySelector('#rsvBank');
    if (f.method !== 'transfer') { box.innerHTML = ''; return; }
    box.innerHTML = `${b.account ? `<div class="rbank"><span>${esc(b.name)}</span><b>${esc(b.account)}</b><span>a.n. ${esc(b.holder)}</span><button type="button" class="rcopy">Salin nomor</button></div>` : '<p class="rlab">Nomor rekening belum tersedia. Minta lewat WhatsApp sebelum transfer.</p>'}
      <label class="field"><span>Foto atau tangkapan layar bukti transfer</span><input class="inp" name="proof" type="file" accept="image/*"></label>
      <p class="rlab" id="rsvProof">${f.proof ? 'Bukti siap dikirim.' : ''}</p>`;
    const copy = box.querySelector('.rcopy');
    if (copy) copy.addEventListener('click', () => navigator.clipboard.writeText(b.account).then(() => { copy.textContent = 'Tersalin'; }));
  }

  async function proof(el, input) {
    const note = el.querySelector('#rsvProof');
    f.proof = '';
    if (!input.files[0]) { note.textContent = ''; return; }
    try { f.proof = await shrink(input.files[0]); note.textContent = 'Bukti siap dikirim.'; }
    catch (e) { note.textContent = 'Berkas ini bukan gambar yang bisa dibaca. Pilih foto atau tangkapan layar.'; }
  }

  async function load(el) {
    const box = el.querySelector('#rsvTimes'), mine = ++seq;
    f.slots = [];
    summary(el);
    if (cls().uses_coach && !rental() && !f.coach) { box.innerHTML = '<p class="rlab">Pilih coach dulu untuk melihat jam kosong.</p>'; courts(el); return; }
    box.classList.add('busy');
    try {
      const query = new URLSearchParams({ class: f.cls, date: f.date, minutes: f.minutes, participants: f.people });
      if (!rental() && f.coach) query.set('coach', f.coach);
      const r = await api('online/slots?' + query);
      if (mine !== seq) return; // pilihan sudah diganti
      f.slots = r.slots;
      if (!slot()) f.start = '';
      box.innerHTML = r.slots.length
        ? [['Pagi', '00:00', '11:00'], ['Siang', '11:00', '15:00'], ['Sore', '15:00', '18:00'], ['Malam', '18:00', '24:00']].map(([label, from, to]) => {
          const group = r.slots.filter(s => s.start >= from && s.start < to);
          return group.length ? `<div class="tgroup"><p class="rlab">${label}</p>${group.map(s => pick('start', s.start, s.start === f.start, `<b>${esc(s.start)}</b><small>${rp(s.total)}</small>`, 'time')).join('')}</div>` : '';
        }).join('')
        : '<p class="rlab">Tidak ada jam kosong di tanggal ini. Pilih tanggal lain.</p>';
    } catch (e) { if (mine === seq) box.innerHTML = `<p class="rerr">${esc(e.message)}</p>`; }
    if (mine !== seq) return;
    box.classList.remove('busy');
    courts(el); summary(el);
  }

  function courts(el) {
    const free = slot() ? slot().courts : [];
    if (!free.includes(f.court)) f.court = free.length === 1 ? free[0] : '';
    el.querySelector('#rsvCourts').innerHTML = opt.courts.map(c => {
      const open = free.includes(c.id);
      return `<label class="pick court"><input type="radio" name="court" value="${esc(c.id)}" ${c.id === f.court ? 'checked' : ''} ${open ? '' : 'disabled'}><span>${courtArt}<b>${esc(c.name)}</b><small>${!slot() ? 'Pilih jam dulu' : open ? 'Kosong' : 'Terisi'}</small></span></label>`;
    }).join('');
  }

  function summary(el) {
    const s = slot(), court = opt.courts.find(c => c.id === f.court), coach = opt.coaches.find(c => c.id === f.coach);
    el.querySelector('#rsvSum').innerHTML = `<p class="rwhat">${esc(cls().name)}${!rental() && coach ? `, coach ${esc(coach.name)}` : ''}</p>
      <p class="rwhen">${esc(longDate(f.date))}${s ? `<br>${esc(s.start)}–${esc(endOf(s.start))}${court ? `, ${esc(court.name)}` : ''}` : ''}</p>
      <p class="rtotal">${s ? rp(s.total) : '<span>Pilih jam untuk melihat harga</span>'}</p>`;
    el.querySelector('#rsvGo').textContent = f.method === 'midtrans' ? 'Lanjut bayar' : 'Kirim booking';
    el.querySelector('#rsvErr').textContent = '';
  }

  async function submit(el) {
    const err = el.querySelector('#rsvErr'), btn = el.querySelector('#rsvGo');
    const missing = !slot() ? 'Pilih jam main dulu.' : !f.court ? 'Pilih court.' : f.name.trim().length < 3 ? 'Isi nama lengkap.' : f.phone.replace(/\D/g, '').length < 9 ? 'Isi nomor WhatsApp yang aktif.' : f.method === 'transfer' && !f.proof ? 'Unggah bukti transfer dulu.' : '';
    if (missing) { err.textContent = missing; return; }
    err.textContent = '';
    btn.disabled = true;
    btn.textContent = 'Mengirim…';
    try {
      const r = await api('online/orders', {
        class: f.cls, coach: rental() ? null : f.coach, participants: f.people, date: f.date, start: f.start, minutes: f.minutes, court: f.court,
        name: f.name, phone: f.phone, method: f.method, proof: f.method === 'transfer' ? f.proof : null
      });
      f = null;
      location.hash = '#/reservasi/status/' + r.token;
      if (r.payment_url) location.assign(r.payment_url);
    } catch (e) {
      summary(el);
      err.textContent = e.message;
      btn.disabled = false;
      load(el).then(() => { err.textContent = e.message; });
    }
  }

  const STATUS = {
    pending: ['Menunggu pembayaran', 'Selesaikan pembayaran sebelum batas waktu. Halaman ini memperbarui sendiri.'],
    review: ['Menunggu persetujuan admin', 'Bukti transfer sudah masuk. Booking sah setelah admin menyetujui.'],
    paid: ['Booking terkonfirmasi', 'Pembayaran sudah diterima. Datang 10 menit sebelum jadwal.'],
    rejected: ['Booking ditolak', 'Slot sudah dilepas. Hubungi kami bila kamu sudah membayar.'],
    expired: ['Booking kedaluwarsa', 'Pembayaran tidak selesai, jadi slot dilepas. Silakan booking lagi.'],
    refund_needed: ['Perlu dicek admin', 'Uang kamu sudah atau mungkin sudah masuk, tetapi slot tidak bisa dipakai. Hubungi kami.']
  };

  async function statusPage(el, token) {
    el.innerHTML = '<div class="rsv"><span class="spin"></span></div>';
    let last = '';
    const paint = async () => {
      if (!el.classList.contains('on') || !location.hash.includes(token)) { clearInterval(timer); return; }
      try {
        const [o, extra] = await Promise.all([api('online/orders/' + encodeURIComponent(token)), opt ? opt : api('online/options')]);
        opt = extra;
        const [title, text] = STATUS[o.status] || [o.status, ''];
        const key = o.status + o.code;
        if (o.status !== 'pending' && o.status !== 'review') clearInterval(timer);
        if (key === last) return;
        last = key;
        const wa = String(opt.whatsapp || '').replace(/\D/g, '').replace(/^0/, '62');
        el.innerHTML = `<div class="rsv rdone">
          <div class="rticket" data-status="${esc(o.status)}">
            <h2>${esc(title)}</h2><p>${esc(text)}</p>
            <p class="rcode"><span>Kode booking</span><b>${esc(o.code)}</b></p>
            <dl><dt>Nama</dt><dd>${esc(o.name)}</dd><dt>Main</dt><dd>${esc(o.class)}${o.coach ? `, coach ${esc(o.coach)}` : ''}</dd>
              <dt>Jadwal</dt><dd>${esc(longDate(o.date))}<br>${esc(o.start)}–${esc(o.end)}${o.court ? `, ${esc(o.court)}` : ''}</dd>
              <dt>Total</dt><dd>${rp(o.amount)}</dd>
              ${o.status === 'pending' || o.status === 'review' ? `<dt>Batas</dt><dd>${esc(new Date(o.expires_at).toLocaleString('id-ID', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }))}</dd>` : ''}</dl>
          </div>
          ${o.payment_url ? `<a class="rbtn" href="${esc(o.payment_url)}">Bayar sekarang</a>` : ''}
          ${wa ? `<a class="rbtn ghost" target="_blank" rel="noopener" href="https://wa.me/${wa}?text=${encodeURIComponent('Halo Golden Grove, saya mau tanya booking ' + o.code + '.')}">Tanya lewat WhatsApp</a>` : ''}
          <a class="rbtn ghost" href="#/reservasi">Booking lagi</a>
          <p class="rnote">Simpan kode booking. Status bisa dicek lagi dengan kode dan nomor WhatsApp.</p>
        </div>`;
      } catch (e) { if (!last) el.innerHTML = `<div class="rsv rdone"><p class="rerr">${esc(e.message)}</p><a class="rbtn ghost" href="#/reservasi">Ke halaman booking</a></div>`; }
    };
    timer = setInterval(paint, 15000);
    el.classList.add('on');
    await paint();
  }

  const BADGE = { review: 'Perlu persetujuan', refund_needed: 'Perlu dikembalikan', pending: 'Menunggu bayar', paid: 'Lunas', rejected: 'Ditutup', expired: 'Kedaluwarsa' };

  // Admin: daftar booking online, terutama yang menunggu keputusan.
  async function desk(el, confirmSheet, toast) {
    el.innerHTML = '<div class="rsv"><span class="spin"></span></div>';
    let rows;
    try { rows = await api('online-orders'); } catch (e) { el.innerHTML = `<div class="rsv"><p class="rerr">${esc(e.message)}</p></div>`; return; }
    el.innerHTML = `<div class="rsv rlist">${rows.length ? rows.map(o => `<article class="card" data-status="${esc(o.status)}">
      <header><b>${esc(o.customer)}</b><span class="rbadge">${esc(BADGE[o.status] || o.status)}</span></header>
      <p>${esc(o.class)}, ${o.date ? esc(longDate(o.date)) : ''} ${esc(o.start)}–${esc(o.end)}</p>
      <p>${esc(o.code)}, ${rp(o.amount)}, ${o.method === 'transfer' ? 'transfer manual' : 'Midtrans'}, WA ${esc(o.phone)}</p>
      <footer>
        ${o.proof_path ? `<a class="btn ghost" target="_blank" rel="noopener" href="/api/proofs/${o.proof_path.split('/').map(encodeURIComponent).join('/')}">Lihat bukti</a>` : ''}
        ${o.status === 'review' ? `<button class="btn" data-act="approve" data-id="${esc(o.id)}">Setujui</button><button class="btn ghost" data-act="reject" data-id="${esc(o.id)}">Tolak</button>` : ''}
        ${o.status === 'pending' ? `<button class="btn ghost" data-act="reject" data-id="${esc(o.id)}">Batalkan</button>` : ''}
        ${o.status === 'refund_needed' ? `<button class="btn ghost" data-act="reject" data-id="${esc(o.id)}">Uang sudah dikembalikan</button>` : ''}
      </footer></article>`).join('') : '<p class="rlab">Belum ada booking online.</p>'}</div>`;
    el.querySelectorAll('[data-act]').forEach(b => b.addEventListener('click', async () => {
      const approve = b.dataset.act === 'approve';
      const ok = await confirmSheet(approve ? 'Setujui booking?' : 'Tutup booking ini?', approve ? 'Pastikan uang sudah masuk ke rekening. Pembayaran akan dicatat lunas.' : 'Slot dilepas atau kasusnya ditutup. Ini tidak bisa dibatalkan.', approve ? 'Setujui' : 'Ya, tutup', !approve);
      if (!ok) return;
      b.disabled = true;
      try { await api(`online-orders/${encodeURIComponent(b.dataset.id)}/${b.dataset.act}`, {}); toast('Tersimpan'); } catch (e) { toast(e.message, true); }
      desk(el, confirmSheet, toast);
    }));
  }

  return { show, desk };
})();
