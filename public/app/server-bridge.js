// =====================================================================
// Jembatan ke backend Laravel (D-047/D-048), bertahap.
// Sudah dari server (MySQL): login staf, data master, data usaha, template, tarif court, customer,
// booking, sesi, harga, invoice, pembayaran, saldo, bukti transfer, Academy, booking berulang,
// shift ball boy, catatan reminder, dan laporan.
// Semua perubahan ditulis ke server. demo/supabase-demo.js hanya membaca salinannya untuk menyusun layar.
// Berkas ini dimuat setelah supabase-demo.js dan membungkus createClient-nya.
// =====================================================================
(function () {
  'use strict';

  const TABLES = ['courts', 'class_types', 'class_prices', 'court_rates', 'staff', 'discount_reasons',
    'business_settings', 'academy_plans', 'message_templates'];
  const demoClient = window.supabase.createClient;

  const cookie = name => {
    const hit = document.cookie.split('; ').find(c => c.startsWith(name + '='));
    return hit ? decodeURIComponent(hit.slice(name.length + 1)) : '';
  };

  async function request(method, path, body) {
    if (method !== 'GET' && !cookie('XSRF-TOKEN')) await fetch('/api/desk/session', { credentials: 'same-origin' });
    const res = await fetch('/api/' + path, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
      body: body ? JSON.stringify(body) : undefined
    });
    const json = await res.json().catch(() => null);
    if (res.ok) return json;
    return { error: (json && (json.error || json.message)) || 'Server tidak bisa dihubungi (' + res.status + ')' };
  }

  // Salin data server ke data contoh, supaya hitungan tiruan memakai data master yang sama.
  async function sync(table) {
    const rows = await request('GET', 'ref/' + table);
    if (!Array.isArray(rows)) throw new Error(rows.error);
    // Pengunjung hanya menerima sebagian setelan, dan daftar kosong untuk harga.
    const partial = table === 'business_settings' || rows.length === 0;
    window.GGDemo.setTable(table, rows, partial);
  }

  // Salinan jadwal untuk bagian yang masih tiruan. Disegarkan paling sering tiap 3 detik.
  let staffSignedIn = false, syncedAt = 0;
  async function snapshot(force) {
    if (!staffSignedIn || (!force && Date.now() - syncedAt < 3000)) return;
    const data = await request('GET', 'snapshot');
    if (data.error) throw new Error(data.error);
    window.GGDemo.setSnapshot(data);
    syncedAt = Date.now();
  }
  function signedIn(desk) {
    staffSignedIn = !!desk;
    syncedAt = 0;
    window.GGDemo.setDesk(desk);
    if (!desk) window.GGDemo.clearSnapshot();
  }

  const days = (a, b) => request('GET', 'public-board?from=' + a + '&to=' + b);
  const ok = r => { if (r && r.error) throw new Error(r.error); return r; };

  // Parameter kosong tidak dikirim; boolean dikirim sebagai 1/0.
  const params = a => new URLSearchParams(Object.entries(a).filter(([, v]) => v != null && v !== '').map(([k, v]) => [k, typeof v === 'boolean' ? +v : v])).toString();

  // Tulis ke server, lalu segarkan salinan.
  async function write(method, path, body) {
    const r = await request(method, path, body);
    if (!(r && r.error)) await snapshot(true);
    return r;
  }

  // Bukti transfer disimpan dan dibaca lewat server.
  const proofUrl = path => '/api/proofs/' + path.split('/').map(encodeURIComponent).join('/');
  const proofs = {
    from: () => ({
      async upload(name, blob) {
        const form = new FormData();
        form.append('file', blob, 'bukti.jpg');
        const res = await fetch('/api/proofs', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') }, body: form });
        const json = await res.json().catch(() => null);
        return res.ok ? { data: { path: json.path }, error: null } : { data: null, error: new Error((json && (json.error || json.message)) || 'Bukti gagal diunggah') };
      },
      createSignedUrl: async path => ({ data: { signedUrl: proofUrl(path) }, error: null }),
      async download(path) {
        const res = await fetch(proofUrl(path), { credentials: 'same-origin' });
        return res.ok ? { data: await res.blob(), error: null } : { data: null, error: new Error('Berkas tidak ada') };
      }
    })
  };

  // update(...).eq('id', ...) langsung dari app.js
  const updater = (method, path) => values => {
    let id = null;
    const chain = {
      eq: (column, value) => { id = value; return chain; },
      select: () => chain,
      then: (done, fail) => asResult(write(method, path + '/' + id, values).then(ok)).then(done, fail)
    };
    return chain;
  };

  // Rpc yang sepenuhnya (atau lebih dulu) dilayani server.
  const SERVER = {
    fn_public_board: async a => ok(await days(a.p_date, a.p_date)),
    fn_public_board_range: async a => ok(await days(a.p_from, a.p_to)).sessions,
    fn_quote_session: async a => ok(await request('POST', 'quote', a)),
    fn_quick_customers: async a => ok(await request('POST', 'customers/quick', a)),
    async fn_create_booking(a) {
      const r = await request('POST', 'bookings', a.p);
      if (!r.error) await snapshot(true);
      return r;
    },
    async fn_update_session(a) {
      const r = await request('PUT', 'court-sessions/' + a.p_session, a.p);
      if (!r.error && !a.p.preview) await snapshot(true);
      return r;
    },
    fn_delete_sessions: a => write('DELETE', 'court-sessions', { p_ids: a.p_ids }),
    fn_update_customer: a => write('PUT', 'customers/' + a.p_customer, { p_name: a.p_name, p_phone: a.p_phone }),

    // ---- tagihan: galat dilempar, kecuali yang di v6 dikembalikan sebagai {error}
    fn_invoice_for_booking: async a => ok(await write('POST', 'bookings/' + a.p_booking + '/invoice')),
    fn_settle_ayo: a => write('POST', 'bookings/' + a.p_booking + '/settle-ayo'),
    fn_create_invoice: async a => ok(await write('POST', 'invoices', {
      p_customer: a.p_customer, p_session_ids: a.p_session_ids || [], p_enrollment_ids: a.p_enrollment ? [a.p_enrollment] : [], p_due_on: a.p_due_on
    })).invoice_id,
    fn_create_combined_invoice: a => write('POST', 'invoices', a),
    fn_invoice_add_items: a => write('POST', 'invoices/' + a.p_invoice + '/items', a),
    fn_invoice_remove_item: a => write('DELETE', 'invoices/' + a.p_invoice + '/items', a),
    fn_record_payment: async a => ok(await write('POST', 'invoices/' + a.p_invoice + '/payments', a)),
    fn_save_enrollment: a => write('POST', 'enrollments', a.p),
    fn_set_staff_phone: async a => ok(await request('PUT', 'staff/' + a.p_staff + '/phone', { phone: a.p_phone })),
    fn_inbox_list: async () => ok(await request('GET', 'inbox')),
    fn_inbox_count: async () => ok(await request('GET', 'inbox?count=1')).count,
    fn_inbox_done: async a => ok(await request('DELETE', 'inbox/' + a.p_id)),
    fn_inbox_key: async () => ok(await request('GET', 'inbox-key')).key,
    fn_inbox_new_key: async () => ok(await request('POST', 'inbox-key')).key,
    fn_add_package: async a => ok(await write('POST', 'customers/' + a.p_customer + '/packages', a.p)),

    // ---- booking berulang, shift ball boy, laporan
    fn_save_recurring_rule: a => write('POST', 'recurring-rules', a.p),
    fn_recurring_action: a => write('POST', 'recurring-rules/' + a.p_rule + '/actions', a),
    fn_set_ballboy_shift: a => write('PUT', 'shifts', a),
    fn_copy_ballboy_week: a => write('POST', 'shifts/copy-week', a),
    fn_assign_ballboys: async a => ok(await write('POST', 'shifts/assign', a)),
    fn_community: async () => ok(await request('GET', 'community')),
    fn_income_report: async a => ok(await request('GET', 'reports/income?' + params(a))),
    fn_coaching_report: async a => ok(await request('GET', 'reports/coaching?' + params(a))),
    fn_ballboy_report: async a => ok(await request('GET', 'reports/ballboy?' + params(a))),
  };

  // Ubah status sesi dan penunjukan ball boy (app.js menulis langsung ke tabel sessions).
  function sessionWrite(values) {
    let id = null;
    const run = async () => {
      const body = values.status ? { status: values.status } : { ballboy_id: values.ballboy_id || null };
      ok(await request('PATCH', 'court-sessions/' + id, body));
      await snapshot(true);
      return null;
    };
    const write = {
      eq: (column, value) => { id = value; return write; },
      select: () => write,
      then: (done, fail) => asResult(run()).then(done, fail)
    };
    return write;
  }

  const RPC = {
    async fn_desk_auth() {
      const r = await request('GET', 'desk/session');
      signedIn(r.error ? null : r);
      if (!r.error) await sync('court_rates'); // dipakai hitungan harga tiruan
      return r;
    },
    async fn_desk_login(args) {
      const r = await request('POST', 'desk/session', { code: args.p_code });
      if (!r.error) {
        signedIn(r);
        await sync('court_rates');
        await snapshot(true);
      }
      return r;
    },
    async fn_desk_logout() {
      const r = await request('DELETE', 'desk/session');
      signedIn(null);
      return r;
    },
    fn_staff_contacts: () => request('GET', 'staff-contacts'),
    fn_save_settings: args => request('PUT', 'settings', { p_rows: args.p_rows }),
    fn_set_court_rates: args => request('POST', 'court-rates', args)
  };

  const asResult = promise => promise.then(
    data => ({ data, error: null }),
    e => ({ data: null, error: { message: e.message } })
  );

  window.supabase.createClient = function () {
    const client = demoClient();

    return {
      auth: client.auth,
      storage: proofs,
      rpc: (fn, args) => {
        const own = RPC[fn] || SERVER[fn];
        if (own) return asResult(own(args || {}));
        // bagian tiruan: pastikan jadwalnya segar dulu
        return snapshot().then(() => client.rpc(fn, args), e => ({ data: null, error: { message: e.message } }));
      },
      from(table) {
        const query = client.from(table);
        const run = query.then.bind(query);
        const first = TABLES.includes(table) ? () => sync(table) : () => snapshot();
        query.then = (done, fail) => first().then(() => new Promise(run)).then(done, fail);
        if (table === 'sessions') query.update = sessionWrite;
        if (table === 'invoices') query.update = updater('PATCH', 'invoices');
        if (table === 'payments') query.update = updater('PATCH', 'payments');
        if (table === 'reminder_log') query.insert = values => asResult(write('POST', 'reminders', values).then(ok));
        if (!TABLES.includes(table)) return query;

        // Satu-satunya penulisan langsung ke data master: isi template pesan.
        if (table === 'message_templates') {
          query.update = values => {
            let key = null;
            const write = {
              eq: (column, value) => { key = value; return write; },
              select: () => write,
              then: (ok, bad) => request('PUT', 'templates/' + encodeURIComponent(key), values)
                .then(r => (r.error ? { data: null, error: { message: r.error } } : { data: r, error: null }))
                .then(ok, bad)
            };
            return write;
          };
        }
        return query;
      }
    };
  };
})();
