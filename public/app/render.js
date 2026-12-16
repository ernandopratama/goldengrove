// =====================================================================
// GOLDEN GROVE — gambar TIKET (PNG) dan INVOICE (PNG / PDF A4)
// Semua digambar di <canvas>, jadi hasilnya sama di semua HP.
// =====================================================================
(function () {
  const C = {
    green: '#1d3f32', green2: '#2a5543', cream: '#f3eee0', cream2: '#e8e6d3', paper: '#fbf9f2',
    terra: '#b66d50', terra2: '#9a5840', sage: '#a5ad91', ink: '#202421', muted: '#6b6f66', line: '#d8d2bd',
    ok: '#2f7a4f', warn: '#b7791f', bad: '#b2453a'
  };
  const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const BLN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const BLN3 = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

  const rp = n => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  const rpSigned = n => (Number(n) < 0 ? '− ' : '') + rp(Math.abs(Number(n) || 0));
  const pd = s => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); };
  const dLong = s => { const d = pd(s); return `${HARI[d.getDay()]}, ${d.getDate()} ${BLN[d.getMonth()]} ${d.getFullYear()}`; };
  const dMid = s => { const d = pd(s); return `${HARI[d.getDay()].slice(0, 3)}, ${d.getDate()} ${BLN3[d.getMonth()]} ${d.getFullYear()}`; };
  const dShort = s => { const d = pd(s); return `${d.getDate()} ${BLN[d.getMonth()]} ${d.getFullYear()}`; };
  const hm = t => String(t || '').slice(0, 5).replace(':', '.');
  const STATUS = { lunas: ['LUNAS', C.ok], dp: ['DP', C.warn], belum_bayar: ['BELUM DIBAYAR', C.bad] };

  async function fontsReady() {
    const list = ['400 30px "Instrument Serif"', 'italic 400 30px "Instrument Serif"', '400 30px Archivo', '600 30px Archivo', '800 30px Archivo',
      '600 30px "Playfair Display"', '700 30px "Playfair Display"', 'italic 600 30px "Playfair Display"',
      '400 30px "DM Sans"', '500 30px "DM Sans"', '700 30px "DM Sans"'];
    try { await Promise.all(list.map(f => document.fonts.load(f))); } catch (e) { /* lanjut dengan font cadangan */ }
  }

  function loadImage(url) {
    return new Promise(res => {
      if (!url) return res(null);
      const im = new Image(); im.crossOrigin = 'anonymous';
      im.onload = () => res(im); im.onerror = () => res(null);
      im.src = url + (url.includes('?') ? '&' : '?') + 'v=' + Date.now().toString().slice(0, -5);
    });
  }

  function wrap(ctx, text, maxW) {
    const out = [];
    String(text || '').split('\n').forEach(par => {
      let line = '';
      par.split(/\s+/).forEach(w => {
        const t = line ? line + ' ' + w : w;
        if (ctx.measureText(t).width > maxW && line) { out.push(line); line = w; } else line = t;
      });
      out.push(line);
    });
    return out;
  }
  function fit(ctx, text, maxW) {
    let t = String(text || '');
    if (ctx.measureText(t).width <= maxW) return t;
    while (t.length > 1 && ctx.measureText(t + '…').width > maxW) t = t.slice(0, -1);
    return t + '…';
  }
  function rrect(ctx, x, y, w, h, r) {
    ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
  }
  function monogram(ctx, cx, cy, r, fg, ring) {
    ctx.save(); ctx.strokeStyle = ring; ctx.lineWidth = Math.max(2, r / 14);
    ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.stroke();
    ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.font = `600 ${Math.round(r * 0.95)}px "Playfair Display", Georgia, serif`;
    ctx.fillText('GG', cx, cy + r * 0.06); ctx.restore();
  }
  function drawLogo(ctx, logo, cx, cy, r, fg, ring, bg) {
    if (!logo) return monogram(ctx, cx, cy, r, fg, ring);
    ctx.save();
    if (bg) { ctx.fillStyle = bg; ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.fill(); }
    const s = Math.min((r * 1.7) / logo.width, (r * 1.7) / logo.height);
    ctx.drawImage(logo, cx - logo.width * s / 2, cy - logo.height * s / 2, logo.width * s, logo.height * s);
    ctx.restore();
  }
  function stamp(ctx, text, color, cx, cy, size, angle) {
    ctx.save(); ctx.translate(cx, cy); ctx.rotate(angle);
    ctx.font = `800 ${size}px Archivo, sans-serif`;
    const w = ctx.measureText(text).width + size * 1.1, h = size * 1.7;
    ctx.strokeStyle = color; ctx.lineWidth = size / 8; ctx.globalAlpha = .9;
    rrect(ctx, -w / 2, -h / 2, w, h, size * .35); ctx.stroke();
    ctx.fillStyle = color; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(text, 0, size * .05);
    ctx.restore();
  }
  function crop(src, h) {
    const c = document.createElement('canvas'); c.width = src.width; c.height = Math.ceil(h);
    c.getContext('2d').drawImage(src, 0, 0); return c;
  }

  // ---------- gabungkan baris rincian per label (agar tiket banyak sesi tetap ringkas)
  function groupLines(lines) {
    const map = new Map();
    lines.forEach(l => {
      const k = l.label + '|' + l.kind;
      const g = map.get(k) || { label: l.label, kind: l.kind, amount: 0, n: 0 };
      g.amount += Number(l.amount); g.n++; map.set(k, g);
    });
    const order = { coaching: 1, court: 2, addon: 3, discount: 4, academy: 0 };
    return [...map.values()].sort((a, b) => (order[a.kind] - order[b.kind]));
  }

  // =====================================================================
  // TIKET  — ringkas: lebar 600 (digambar 2x = 1200px), tinggi mengikuti isi
  // =====================================================================
  async function drawTicket(t) {
    await fontsReady();
    const S = t.settings || {}, K = 2;
    const logo = await loadImage('img/logo.png');
    const W = 480, CARD = 10, P = 22, X = CARD + P, R = W - CARD - P, CW = R - X;
    const big = document.createElement('canvas'); big.width = W * K; big.height = 2400 * K;
    const ctx = big.getContext('2d'); ctx.scale(K, K);
    const sessions = t.sessions || [], first = sessions[0] || {};
    const sameSlot = sessions.every(s => s.date === first.date && s.start === first.start && s.end === first.end);
    const courts = [...new Set(sessions.map(s => s.court))];
    const totals = t.totals || {};
    const payStatus = totals.total <= 0 ? null : (totals.outstanding <= 0 ? 'lunas' : (totals.paid > 0 ? 'dp' : 'belum_bayar'));
    const SANS = (w, px) => `${w} ${px}px Archivo, sans-serif`, SERIF = px => `400 ${px}px "Instrument Serif", Georgia, serif`;
    const ops = [], at = fn => ops.push(fn);
    const hline = yy => at(c => { c.strokeStyle = C.line; c.lineWidth = 1; c.beginPath(); c.moveTo(X, yy); c.lineTo(R, yy); c.stroke(); });
    let y = CARD + 18;

    // kepala: logo kecil kiri, kode booking kanan
    const LH = 34, LW = logo ? Math.round(logo.width * LH / logo.height) : 0;
    { const yy = y; at(c => {
      if (logo) c.drawImage(logo, X, yy, LW, LH);
      else { c.fillStyle = C.green; c.font = SERIF(22); c.textAlign = 'left'; c.fillText(S.brand_name || 'Golden Grove', X, yy + 24); }
      c.textAlign = 'right'; c.fillStyle = C.muted; c.font = SANS(600, 8); c.fillText('K O D E   B O O K I N G', R, yy + 12);
      c.fillStyle = C.ink; c.font = SANS(700, 15); c.fillText(t.booking.code, R, yy + 30);
    }); }
    y += LH + 12; hline(y); y += 26;

    // kelas + status
    ctx.font = SERIF(25);
    const tl = wrap(ctx, t.booking.class, CW - 80);
    tl.forEach((ln, i) => { const yy = y + i * 26; at(c => { c.font = SERIF(25); c.fillStyle = C.green; c.textAlign = 'left'; c.fillText(ln, X, yy); }); });
    if (payStatus) { const yy = y; at(c => {
      const [txt, col] = STATUS[payStatus]; c.font = SANS(700, 8); const pw = c.measureText(txt).width + 14;
      c.fillStyle = payStatus === 'lunas' ? '#dcecdf' : payStatus === 'dp' ? '#f5e7c6' : '#f3d9d3'; rrect(c, R - pw, yy - 13, pw, 17, 8.5); c.fill();
      c.fillStyle = col; c.textAlign = 'center'; c.fillText(txt, R - pw / 2, yy - 1.5);
    }); }
    y += (tl.length - 1) * 26 + 28;

    // jadwal
    if (sameSlot && first.date) {
      const yy = y;
      at(c => {
        const tm = `${hm(first.start)} – ${hm(first.end)}`;
        c.textAlign = 'left'; c.fillStyle = C.ink; c.font = SANS(700, 18); c.fillText(tm, X, yy);
        const w = c.measureText(tm).width; c.fillStyle = C.muted; c.font = SANS(400, 11.5); c.fillText(dLong(first.date), X + w + 10, yy - 1);
      });
      y += 10;
    } else {
      sessions.forEach((s, i) => {
        const ry = y + i * 19;
        at(c => {
          c.textAlign = 'left'; c.font = SANS(400, 11.5); c.fillStyle = C.ink; c.fillText(dMid(s.date), X, ry);
          c.font = SANS(600, 11.5); c.fillText(`${hm(s.start)}–${hm(s.end)}`, X + 150, ry);
          c.textAlign = 'right'; c.font = SANS(400, 11.5); c.fillStyle = C.muted; c.fillText(s.court, R, ry);
        });
      });
      y += (sessions.length - 1) * 19 + 8;
    }

    // info 2 kolom
    const info = [['Nama', t.customer.name], ['Court', courts.join(', ') || '-']];
    if (first.coach) info.push(['Coach', first.coach]);
    if (t.booking.category !== 'rental' && first.people && first.people !== t.customer.name) info.push(['Peserta', first.people]);
    else if (t.booking.category !== 'rental' && first.participant_count > 1) info.push(['Peserta', first.participant_count + ' orang']);
    const colW = (CW - 16) / 2;
    y += 22;
    for (let i = 0; i < info.length; i += 2) {
      let rowH = 0;
      [info[i], info[i + 1]].forEach((it, j) => {
        if (!it) return;
        ctx.font = SANS(500, 12);
        const lines = wrap(ctx, it[1] || '-', colW).slice(0, 2);
        const cx = X + j * (colW + 16), yy = y;
        at(c => {
          c.textAlign = 'left'; c.fillStyle = C.muted; c.font = SANS(600, 7.5); c.fillText(it[0].toUpperCase().split('').join(' '), cx, yy);
          c.fillStyle = C.ink; c.font = SANS(500, 12); lines.forEach((l, k) => c.fillText(l, cx, yy + 15 + k * 15));
        });
        rowH = Math.max(rowH, 15 + (lines.length - 1) * 15 + 12);
      });
      y += rowH + 4;
    }

    // garis sobek
    const perfY = y + 2; y = perfY + 20;

    // rincian
    const groups = groupLines(t.lines || []);
    groups.forEach((g, i) => {
      const yy = y + i * 17;
      at(c => {
        c.textAlign = 'left'; c.font = SANS(400, 11); c.fillStyle = g.kind === 'discount' ? C.ok : '#4a4e47';
        c.fillText(fit(c, g.label + (g.n > 1 ? `  ×${g.n}` : ''), CW - 110), X, yy);
        c.textAlign = 'right'; c.fillText(rpSigned(g.amount), R, yy);
      });
    });
    y += groups.length * 17 - 8; hline(y); y += 20;
    const perPerson = t.booking.category !== 'rental' && first.participant_count > 1 && totals.total > 0;
    if (totals.total > 0) {
    { const yy = y; at(c => {
      c.textAlign = 'left'; c.fillStyle = C.ink; c.font = SANS(600, 11.5); c.fillText('Total', X, yy);
      if (perPerson) { c.fillStyle = C.muted; c.font = SANS(400, 9.5); c.fillText(`${rp(totals.total / Math.max(1, sessions.length) / first.participant_count)} / orang / sesi`, X, yy + 13); }
      c.textAlign = 'right'; c.fillStyle = C.green; c.font = SANS(700, 18); c.fillText(rp(totals.total), R, yy + 2);
    }); }
    y += perPerson ? 30 : 20;
    }
    if (totals.paid > 0) {
      const yy = y;
      at(c => {
        c.font = SANS(400, 11); c.textAlign = 'left'; c.fillStyle = '#4a4e47'; c.fillText('Sudah dibayar', X, yy); c.fillText('Sisa', X, yy + 16);
        c.textAlign = 'right'; c.fillStyle = C.ok; c.fillText(rp(totals.paid), R, yy);
        c.fillStyle = totals.outstanding > 0 ? C.bad : C.ok; c.font = SANS(600, 11); c.fillText(rp(totals.outstanding), R, yy + 16);
      });
      y += 34;
    }

    // transfer (hanya bila masih ada sisa)
    if (totals.outstanding > 0) {
      const yy = y - 4;
      at(c => {
        c.fillStyle = '#f1ecdc'; rrect(c, X, yy, CW, 50, 9); c.fill();
        c.textAlign = 'left'; c.fillStyle = C.terra; c.font = SANS(600, 7.5); c.fillText('T R A N S F E R   K E', X + 12, yy + 15);
        c.fillStyle = C.ink; c.font = SANS(700, 13); c.fillText(`${S.bank_name || 'BCA'}  ${S.bank_account || ''}`, X + 12, yy + 31);
        c.fillStyle = '#4a4e47'; c.font = SANS(400, 10); c.fillText('a.n. ' + (S.bank_holder || ''), X + 12, yy + 44);
        if (S.whatsapp_confirm) {
          c.textAlign = 'right'; c.fillStyle = C.muted; c.font = SANS(400, 9); c.fillText('Bukti transfer ke WA', R - 12, yy + 31);
          c.fillStyle = C.ink; c.font = SANS(600, 10.5); c.fillText(S.whatsapp_confirm, R - 12, yy + 44);
        }
      });
      y += 62;
    }
    if (S.ticket_note) {
      ctx.font = 'italic ' + SERIF(12.5);
      const nl = wrap(ctx, S.ticket_note, CW).slice(0, 3);
      const yy = y + 4;
      at(c => { c.font = 'italic ' + SERIF(12.5); c.fillStyle = C.green2; c.textAlign = 'left'; nl.forEach((l, i) => c.fillText(l, X, yy + i * 15)); });
      y += 4 + (nl.length - 1) * 15 + 10;
    }
    const foot = [S.address, S.instagram].filter(Boolean).join('  ·  ');
    if (foot) { const fy = y + 8; at(c => { c.textAlign = 'center'; c.fillStyle = C.muted; c.font = SANS(400, 8.5); c.fillText(fit(c, foot, W - 2 * CARD - 20), W / 2, fy); }); y = fy + 4; }

    const H = y + 14 + CARD;
    ctx.fillStyle = C.green; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = C.paper; rrect(ctx, CARD, CARD, W - CARD * 2, H - CARD * 2, 12); ctx.fill();
    ctx.fillStyle = C.green;
    ctx.beginPath(); ctx.arc(CARD, perfY, 8, 0, Math.PI * 2); ctx.fill();
    ctx.beginPath(); ctx.arc(W - CARD, perfY, 8, 0, Math.PI * 2); ctx.fill();
    ctx.strokeStyle = C.line; ctx.lineWidth = 1.2; ctx.setLineDash([2, 5]); ctx.lineCap = 'round';
    ctx.beginPath(); ctx.moveTo(CARD + 14, perfY); ctx.lineTo(W - CARD - 14, perfY); ctx.stroke(); ctx.setLineDash([]);
    ops.forEach(fn => { ctx.save(); fn(ctx); ctx.restore(); });
    return crop(big, H * K);
  }

  // =====================================================================
  // INVOICE A4  (1240 × 1754 px per halaman, 150 dpi) — versi ringkas
  // Gambar untuk WA dipotong setinggi isi (pages.preview); PDF tetap A4.
  // =====================================================================
  async function drawInvoice(d) {
    await fontsReady();
    const S = d.settings || {}, inv = d.invoice, cu = d.customer, tot = d.totals;
    const logo = await loadImage('img/logo.png'), mark = await loadImage('img/logo-mark.png');
    const W = 1240, H = 1754, M = 104, CW = W - M * 2, FOOT = 96;
    const F = (w, px, fam) => `${w} ${px}px ${fam === 'serif' ? '"Playfair Display", Georgia, serif' : '"DM Sans", sans-serif'}`;
    const mk = () => { const c = document.createElement('canvas'); c.width = W; c.height = H; const x = c.getContext('2d'); x.fillStyle = C.paper; x.fillRect(0, 0, W, H); return [c, x]; };
    const meas = document.createElement('canvas').getContext('2d');
    const hr = (c, y, col, lw) => { c.strokeStyle = col || C.line; c.lineWidth = lw || 1; c.beginPath(); c.moveTo(M, y); c.lineTo(M + CW, y); c.stroke(); };

    const blocks = [];
    const add = (h, fn, keep) => blocks.push({ h, fn, keep });
    const linesBy = {}; (d.lines || []).forEach(l => { const k = l.session_id || 'academy'; (linesBy[k] = linesBy[k] || []).push(l); });

    add(50, (c, y) => {
      c.fillStyle = C.muted; c.font = F(700, 13); c.textAlign = 'left'; c.fillText('R I N C I A N', M, y + 26);
      c.textAlign = 'right'; c.fillText('J U M L A H', M + CW, y + 26); hr(c, y + 38, C.green, 1.5);
    });
    (d.sessions || []).forEach(s => {
      const ls = linesBy[s.session_id] || [];
      const head = `${dMid(s.date)}  ·  ${hm(s.start)}–${hm(s.end)}  ·  ${s.court}${s.coach ? '  ·  ' + s.coach : ''}`;
      add(46 + ls.length * 31 + 14, (c, y) => {
        c.textAlign = 'left'; c.fillStyle = C.ink; c.font = F(700, 19); c.fillText(fit(c, head, CW - 40), M, y + 30);
        ls.forEach((l, k) => {
          const ly = y + 46 + k * 31;
          c.textAlign = 'left'; c.font = F(400, 17); c.fillStyle = l.kind === 'discount' ? C.ok : '#4a4e47';
          c.fillText(fit(c, l.label, CW - 260), M + 20, ly + 20);
          c.textAlign = 'right'; c.font = F(500, 17); c.fillText(rpSigned(l.amount), M + CW, ly + 20);
        });
        hr(c, y + 46 + ls.length * 31 + 6);
      });
    });
    (d.academy || []).forEach(a => {
      add(78, (c, y) => {
        c.textAlign = 'left'; c.fillStyle = C.ink; c.font = F(700, 19);
        c.fillText(fit(c, 'Academy ' + a.plan + (a.batch ? ' (' + a.batch + ')' : ''), CW - 260), M, y + 30);
        c.fillStyle = C.muted; c.font = F(400, 16); c.fillText(`${dShort(a.starts_on)} – ${dShort(a.ends_on)}  ·  ${a.sessions} sesi`, M, y + 56);
        c.textAlign = 'right'; c.fillStyle = C.ink; c.font = F(500, 17); c.fillText(rp(a.price), M + CW, y + 30);
        hr(c, y + 70);
      });
    });

    // total
    const totH = (tot.paid > 0 ? 64 : 34) + 100;
    add(totH, (c, y) => {
      const bx = M + CW - 420;
      let yy = y + 36;
      c.textAlign = 'left'; c.fillStyle = '#4a4e47'; c.font = F(400, 17); c.fillText('Total tagihan', bx, yy);
      c.textAlign = 'right'; c.font = F(500, 17); c.fillText(rp(tot.total), M + CW, yy);
      if (tot.paid > 0) {
        yy += 30; c.textAlign = 'left'; c.font = F(400, 17); c.fillText('Sudah dibayar', bx, yy);
        c.textAlign = 'right'; c.fillStyle = C.ok; c.font = F(500, 17); c.fillText('− ' + rp(tot.paid), M + CW, yy);
      }
      yy += 22;
      c.strokeStyle = C.green; c.lineWidth = 1.5; rrect(c, bx - 24, yy, CW - (bx - 24 - M), 68, 14); c.stroke();
      c.fillStyle = C.green; c.textAlign = 'left'; c.font = F(700, 13);
      c.fillText(tot.outstanding > 0 ? 'SISA TAGIHAN' : 'TOTAL DIBAYAR', bx, yy + 30);
      c.fillStyle = C.muted; c.font = F(400, 14);
      c.fillText(tot.outstanding > 0 ? (inv.due_on ? 'paling lambat ' + dShort(inv.due_on) : '') : 'terima kasih', bx, yy + 52);
      c.fillStyle = C.green; c.textAlign = 'right'; c.font = F(700, 32, 'serif');
      c.fillText(rp(tot.outstanding > 0 ? tot.outstanding : tot.total), M + CW - 22, yy + 46);
      if (inv.status === 'lunas') stamp(c, 'LUNAS', C.ok, M + 120, y + 64, 26, -0.12);
      else if (inv.status === 'dp') stamp(c, 'DP', C.warn, M + 80, y + 64, 26, -0.12);
    }, true);

    // transfer ke
    add(128, (c, y) => {
      c.fillStyle = '#f1ecdd'; rrect(c, M, y + 16, CW, 96, 14); c.fill();
      c.fillStyle = C.terra; c.textAlign = 'left'; c.font = F(700, 12); c.fillText('T R A N S F E R   K E', M + 24, y + 44);
      c.fillStyle = C.ink; c.font = F(700, 22); c.fillText(`${S.bank_name || 'BCA'}  ${S.bank_account || ''}`, M + 24, y + 74);
      c.fillStyle = '#4a4e47'; c.font = F(400, 15); c.fillText('a.n. ' + (S.bank_holder || ''), M + 24, y + 98);
      if (S.whatsapp_confirm) {
        c.textAlign = 'right'; c.fillStyle = C.muted; c.font = F(400, 14); c.fillText('Konfirmasi pembayaran', M + CW - 24, y + 44);
        c.fillStyle = C.ink; c.font = F(700, 18); c.fillText('WA ' + S.whatsapp_confirm, M + CW - 24, y + 74);
      }
    }, true);

    // riwayat bayar
    const pays = d.payments || [];
    if (pays.length) {
      add(44, (c, y) => { c.fillStyle = C.muted; c.textAlign = 'left'; c.font = F(700, 13); c.fillText('R I W A Y A T   P E M B A Y A R A N', M, y + 30); }, true);
      const MET = { transfer: 'Transfer', qris: 'QRIS', cash: 'Tunai', ayo: 'AYO', midtrans: 'Midtrans', credit: 'Saldo', unknown: 'Pembayaran' };
      pays.forEach(p => add(28, (c, y) => {
        c.textAlign = 'left'; c.fillStyle = '#4a4e47'; c.font = F(400, 15);
        c.fillText(fit(c, `${dShort(p.paid_on)}  ·  ${p.payer ? p.payer + '  ·  ' : ''}${MET[p.method] || p.method}${p.reference ? '  ·  ' + p.reference : ''}`, CW - 220), M, y + 20);
        c.textAlign = 'right'; c.font = F(500, 15); c.fillText(rp(p.amount), M + CW, y + 20);
      }));
    }

    // catatan & syarat
    [inv.notes, S.invoice_terms].filter(Boolean).forEach(n => {
      meas.font = F(400, 14);
      const ls = wrap(meas, n, CW);
      add(26 + ls.length * 20, (c, y) => {
        c.textAlign = 'left'; c.fillStyle = C.muted; c.font = F(400, 14);
        ls.forEach((l, k) => c.fillText(l, M, y + 32 + k * 20));
      });
    });

    // ---- halaman
    const header = (c, first) => {
      if (first) {
        c.fillStyle = '#f3eee1'; c.fillRect(0, 0, W, 214);
        c.fillStyle = C.terra; c.fillRect(0, 211, W, 3);
        const LH = 112;
        if (logo) c.drawImage(logo, M, 50, Math.round(logo.width * LH / logo.height), LH);
        c.textAlign = 'right'; c.fillStyle = C.green; c.font = F('italic 600', 46, 'serif'); c.fillText('Invoice', M + CW, 98);
        c.fillStyle = C.ink; c.font = F(700, 19); c.fillText(inv.number, M + CW, 132);
        c.fillStyle = C.muted; c.font = F(400, 15); c.fillText(S.company_name || '', M + CW, 158);
        const cols = [['DITAGIHKAN KEPADA', cu.name, cu.phone ? '+' + cu.phone : (cu.code || '')], ['TANGGAL', dShort(inv.issued_on), ''], ['JATUH TEMPO', inv.due_on ? dShort(inv.due_on) : '-', '']];
        const xs = [M, M + 560, M + 820];
        cols.forEach((cc, i) => {
          c.textAlign = 'left'; c.fillStyle = C.terra; c.font = F(700, 12); c.fillText(cc[0], xs[i], 262);
          c.fillStyle = C.ink; c.font = F(700, 20); c.fillText(fit(c, cc[1], i ? 220 : 520), xs[i], 292);
          if (cc[2]) { c.fillStyle = C.muted; c.font = F(400, 15); c.fillText(cc[2], xs[i], 316); }
        });
        return 344;
      }
      if (mark) c.drawImage(mark, M, 40, Math.round(mark.width * 56 / mark.height), 56);
      c.textAlign = 'right'; c.fillStyle = C.ink; c.font = F(500, 18); c.fillText(`${inv.number}  ·  lanjutan`, M + CW, 76);
      hr(c, 118);
      return 140;
    };
    const footer = (c, i, n, h) => {
      hr(c, h - FOOT + 24);
      c.textAlign = 'left'; c.fillStyle = C.muted; c.font = F(400, 13);
      c.fillText(fit(c, [S.company_name, S.address, S.instagram].filter(Boolean).join('  ·  '), CW - 200), M, h - FOOT + 56);
      if (n > 1) { c.textAlign = 'right'; c.fillText(`Halaman ${i} dari ${n}`, M + CW, h - FOOT + 56); }
    };
    const pages = [];
    let [cv, cx] = mk(); let y = header(cx, true); pages.push(cv);
    blocks.forEach((b, i) => {
      const need = b.h + (b.keep && blocks[i + 1] && !blocks[i + 1].keep ? blocks[i + 1].h : 0);
      if (y + need > H - FOOT) { [cv, cx] = mk(); y = header(cx, false); pages.push(cv); }
      cx.save(); b.fn(cx, y); cx.restore(); y += b.h;
    });
    // gambar ringkas untuk WhatsApp: satu halaman dipotong setinggi isi
    if (pages.length === 1) {
      const h = Math.max(Math.ceil(y + 30 + FOOT), 1000), c = document.createElement('canvas'); c.width = W; c.height = h;
      const x = c.getContext('2d'); x.fillStyle = C.paper; x.fillRect(0, 0, W, h); x.drawImage(pages[0], 0, 0, W, y + 10, 0, 0, W, y + 10);
      footer(x, 1, 1, h); pages.preview = c;
    }
    pages.forEach((p, i) => footer(p.getContext('2d'), i + 1, pages.length, H));
    return pages;
  }

  function invoicePdf(pages) {
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({ unit: 'mm', format: 'a4', compress: true });
    pages.forEach((p, i) => { if (i) pdf.addPage(); pdf.addImage(p.toDataURL('image/jpeg', 0.93), 'JPEG', 0, 0, 210, 297); });
    return pdf.output('blob');
  }

  function stackPages(pages) {
    if (pages.length === 1) return pages[0];
    const gap = 24, c = document.createElement('canvas');
    c.width = pages[0].width; c.height = pages.reduce((s, p) => s + p.height, 0) + gap * (pages.length - 1);
    const x = c.getContext('2d'); x.fillStyle = '#cfcab7'; x.fillRect(0, 0, c.width, c.height);
    let y = 0; pages.forEach(p => { x.drawImage(p, 0, y); y += p.height + gap; }); return c;
  }


  // =====================================================================
  // REKAP KOMISI COACH (gambar untuk dikirim ke coach)
  // d = { coach, from, to, rows: [{k, n, h, c}], made }
  // =====================================================================
  async function drawRecap(d) {
    await fontsReady();
    const logo = await loadImage('img/logo.png');
    const K = 2, W = 600, CARD = 18, P = 34, X = CARD + P, Rr = W - CARD - P, IW = Rr - X;
    const SANS = (w, px) => `${w} ${px}px Archivo, sans-serif`;
    const rowsH = d.rows.length * 34;
    const H = CARD + 30 + 58 + 22 + 30 + 66 + 40 + 30 + rowsH + 50 + 40 + 40 + CARD;
    const c = document.createElement('canvas'); c.width = W * K; c.height = H * K;
    const x = c.getContext('2d'); x.scale(K, K);
    x.fillStyle = C.green; x.fillRect(0, 0, W, H);
    x.fillStyle = C.paper; rrect(x, CARD, CARD, W - CARD * 2, H - CARD * 2, 16); x.fill();
    let y = CARD + 30;
    if (logo) { const lh = 58, lw = logo.width * lh / logo.height; x.drawImage(logo, X, y, lw, lh); }
    x.textAlign = 'right'; x.fillStyle = C.muted; x.font = SANS(600, 9.5); x.fillText('R E K A P   K O M I S I', Rr, y + 20);
    x.fillStyle = C.ink; x.font = SANS(600, 13); x.fillText(`${dMid(d.from)} – ${dMid(d.to)}`, Rr, y + 42);
    y += 58 + 22;
    x.strokeStyle = C.line; x.lineWidth = 1; x.beginPath(); x.moveTo(X, y); x.lineTo(Rr, y); x.stroke();
    y += 30;
    x.textAlign = 'left'; x.fillStyle = C.muted; x.font = SANS(600, 9); x.fillText('C O A C H', X, y);
    x.fillStyle = C.green; x.font = '400 34px "Instrument Serif", Georgia, serif'; x.fillText(d.coach, X, y + 36);
    y += 66;
    // judul tabel
    const cx = [X, X + IW * 0.52, X + IW * 0.68, Rr];
    x.fillStyle = '#f1ecdc'; rrect(x, X - 10, y, IW + 20, 30, 8); x.fill();
    x.fillStyle = C.green; x.font = SANS(700, 10.5);
    x.textAlign = 'left'; x.fillText('KELAS', cx[0], y + 19);
    x.textAlign = 'right'; x.fillText('SESI', cx[1], y + 19); x.fillText('JAM', cx[2], y + 19); x.fillText('KOMISI', cx[3], y + 19);
    y += 40 + 4;
    d.rows.forEach(r => {
      x.fillStyle = C.ink; x.font = SANS(400, 14); x.textAlign = 'left'; x.fillText(fit(x, r.k, IW * 0.46), cx[0], y + 12);
      x.textAlign = 'right'; x.fillText(String(r.n), cx[1], y + 12); x.fillText(String(Math.round(r.h * 100) / 100).replace('.', ','), cx[2], y + 12);
      x.font = SANS(600, 14); x.fillText(rp(r.c), cx[3], y + 12);
      x.strokeStyle = C.line; x.beginPath(); x.moveTo(X, y + 24); x.lineTo(Rr, y + 24); x.stroke();
      y += 34;
    });
    y += 16;
    x.fillStyle = C.green; rrect(x, X - 10, y, IW + 20, 56, 12); x.fill();
    x.fillStyle = '#cfe0d3'; x.font = SANS(600, 10); x.textAlign = 'left'; x.fillText('TOTAL KOMISI', X + 6, y + 22);
    x.fillStyle = '#e8e6d3'; x.font = SANS(400, 12); x.fillText(`${d.rows.reduce((a, r) => a + r.n, 0)} sesi · ${String(Math.round(d.rows.reduce((a, r) => a + r.h, 0) * 100) / 100).replace('.', ',')} jam`, X + 6, y + 41);
    x.fillStyle = '#fff'; x.font = SANS(700, 24); x.textAlign = 'right'; x.fillText(rp(d.rows.reduce((a, r) => a + r.c, 0)), Rr - 6, y + 37);
    y += 56 + 30;
    x.fillStyle = C.muted; x.font = SANS(400, 10); x.textAlign = 'center'; x.fillText(d.made || '', W / 2, y + 6);
    return c;
  }
  window.GGRender = { drawRecap, drawTicket, drawInvoice, invoicePdf, stackPages, rp, dLong, dMid, dShort, hm };
})();
