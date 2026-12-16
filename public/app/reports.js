// =====================================================================
// GOLDEN GROVE — PDF laporan: pemasukan (+ bukti transfer), coaching per coach, komisi ball boy
// =====================================================================
(function () {
  const G = [29, 63, 50], T = [182, 109, 80], MUTED = [103, 107, 98], LINE = [220, 215, 196];
  const rp = n => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
  const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'], BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const pd = s => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d); };
  const dS = s => { const d = pd(s); return `${d.getDate()} ${BLN[d.getMonth()]} ${d.getFullYear()}`; };
  const dD = s => { const d = pd(s); return `${HARI[d.getDay()]}, ${d.getDate()} ${BLN[d.getMonth()]}`; };
  const hm = t => String(t || '').slice(0, 5).replace(':', '.');
  const jam = h => (Math.round(h * 100) / 100).toString().replace('.', ',');
  const MET = { transfer: 'Transfer', qris: 'QRIS', cash: 'Tunai', ayo: 'AYO', midtrans: 'Midtrans', credit: 'Saldo', unknown: 'Lainnya' };

  let logoData = null;
  async function logo() {
    if (logoData) return logoData;
    const im = await new Promise(r => { const i = new Image(); i.onload = () => r(i); i.onerror = () => r(null); i.src = 'img/logo.png'; });
    if (!im) return null;
    const c = document.createElement('canvas'); c.width = im.width; c.height = im.height; c.getContext('2d').drawImage(im, 0, 0);
    logoData = { url: c.toDataURL('image/png'), w: im.width, h: im.height }; return logoData;
  }
  async function start(title, sub, orient, meta) {
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({ unit: 'mm', format: 'a4', orientation: orient || 'portrait', compress: true });
    const W = pdf.internal.pageSize.getWidth();
    const L = await logo();
    if (L) pdf.addImage(L.url, 'PNG', 14, 10, 24, 24 * L.h / L.w);
    pdf.setTextColor(...G); pdf.setFont('helvetica', 'bold'); pdf.setFontSize(17); pdf.text(title, W - 14, 18, { align: 'right' });
    pdf.setFont('helvetica', 'normal'); pdf.setFontSize(10); pdf.setTextColor(...MUTED);
    pdf.text(sub, W - 14, 24, { align: 'right' });
    pdf.text(meta, W - 14, 29, { align: 'right' });
    pdf.setDrawColor(...T); pdf.setLineWidth(.8); pdf.line(14, 36, W - 14, 36);
    return { pdf, W, y: 42 };
  }
  function footer(pdf, company) {
    const n = pdf.getNumberOfPages(), W = pdf.internal.pageSize.getWidth(), H = pdf.internal.pageSize.getHeight();
    for (let i = 1; i <= n; i++) {
      pdf.setPage(i); pdf.setFontSize(8); pdf.setTextColor(...MUTED);
      pdf.text(company || 'Golden Grove Padel', 14, H - 8); pdf.text(`Halaman ${i} dari ${n}`, W - 14, H - 8, { align: 'right' });
    }
  }
  const tableStyle = {
    theme: 'plain', styles: { font: 'helvetica', fontSize: 8.5, cellPadding: { top: 1.8, bottom: 1.8, left: 2, right: 2 }, lineColor: LINE, lineWidth: { bottom: .2 }, textColor: [32, 36, 33] },
    headStyles: { fillColor: [242, 239, 228], textColor: G, fontStyle: 'bold', lineWidth: 0 }, footStyles: { fillColor: G, textColor: 255, fontStyle: 'bold' },
    margin: { left: 14, right: 14 }
  };
  // judul & total kolom angka ikut rata kanan
  const tbl = o => { const t = Object.assign({}, tableStyle, o), cs = o.columnStyles || {};
    t.didParseCell = d => { const c = cs[d.column.index]; if (d.section !== 'body' && c && c.halign) d.cell.styles.halign = c.halign; }; return t; };
  function kpis(pdf, W, y, items) {
    const w = (W - 28 - (items.length - 1) * 4) / items.length;
    items.forEach(([l, v], i) => {
      const x = 14 + i * (w + 4);
      pdf.setFillColor(...(i === 0 ? G : [244, 241, 231])); pdf.roundedRect(x, y, w, 17, 2.5, 2.5, 'F');
      pdf.setFontSize(7.5); pdf.setTextColor(...(i === 0 ? [207, 224, 211] : MUTED)); pdf.text(l, x + 4, y + 6);
      pdf.setFontSize(12); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...(i === 0 ? [255, 255, 255] : [32, 36, 33])); pdf.text(v, x + 4, y + 13);
      pdf.setFont('helvetica', 'normal');
    });
    return y + 23;
  }

  // ---------------------------------------------------------------- pemasukan
  async function income(rows, opts) {
    const { pdf, W } = await start('Laporan Pemasukan', `${dS(opts.from)} – ${dS(opts.to)}`, 'portrait', opts.meta);
    const total = rows.reduce((a, r) => a + Number(r.amount), 0);
    const byM = {}; rows.forEach(r => { byM[r.method] = (byM[r.method] || 0) + Number(r.amount); });
    let y = kpis(pdf, W, 42, [['Total uang masuk', rp(total)], ['Transaksi', String(rows.length)], ['Dengan bukti TF', String(rows.filter(r => r.proof_path).length)]]);
    pdf.autoTable(tbl({
      startY: y, head: [['Metode', 'Transaksi', 'Jumlah']], body: Object.entries(byM).map(([m, v]) => [MET[m] || m, rows.filter(r => r.method === m).length, rp(v)]),
      columnStyles: { 1: { halign: 'right' }, 2: { halign: 'right' } }, tableWidth: 110
    }));
    pdf.autoTable(tbl({
      startY: pdf.lastAutoTable.finalY + 8,
      head: [['#', 'Tanggal', 'Customer', 'Metode', 'Untuk', 'Invoice / Ref', 'Jumlah']],
      body: rows.map((r, i) => [i + 1, `${dD(r.paid_on)}\n${hm(new Date(r.paid_at).toTimeString())}`, r.payer && r.payer !== r.customer ? `${r.payer}\n(${r.customer})` : r.customer, MET[r.method] || r.method, r.covers || '-', [r.invoices, r.reference].filter(Boolean).join('\n') || '-', rp(r.amount)]),
      foot: [['', '', '', '', '', 'Total', rp(total)]],
      columnStyles: { 0: { cellWidth: 8, textColor: MUTED }, 1: { cellWidth: 24 }, 6: { halign: 'right', cellWidth: 26 } }
    }));
    // lampiran bukti transfer, 4 per halaman
    const withProof = rows.map((r, i) => Object.assign({ no: i + 1 }, r)).filter(r => r.proof_path);
    if (withProof.length) {
      opts.progress && opts.progress('Menyiapkan bukti transfer…');
      const imgs = await Promise.all(withProof.map(r => opts.loadProof(r.proof_path).catch(() => null)));
      const H = pdf.internal.pageSize.getHeight(), cw = (W - 28 - 8) / 2, ch = (H - 30 - 8 - 20) / 2;
      withProof.forEach((r, k) => {
        if (k % 4 === 0) { pdf.addPage(); pdf.setFontSize(12); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text('Lampiran bukti transfer', 14, 16); pdf.setFont('helvetica', 'normal'); }
        const col = k % 2, row = Math.floor((k % 4) / 2), x = 14 + col * (cw + 8), y0 = 22 + row * (ch + 8);
        pdf.setDrawColor(...LINE); pdf.setLineWidth(.3); pdf.roundedRect(x, y0, cw, ch, 2, 2);
        pdf.setFontSize(8.5); pdf.setTextColor(32, 36, 33); pdf.text(`#${r.no}  ${r.payer || r.customer}`, x + 3, y0 + 5);
        pdf.setTextColor(...MUTED); pdf.text(`${dS(r.paid_on)} · ${rp(r.amount)}`, x + 3, y0 + 9.5);
        const im = imgs[k];
        if (im) {
          const bw = cw - 6, bh = ch - 15, s = Math.min(bw / im.w, bh / im.h), w = im.w * s, h = im.h * s;
          pdf.addImage(im.url, 'JPEG', x + 3 + (bw - w) / 2, y0 + 12 + (bh - h) / 2, w, h);
        } else { pdf.text('Gambar tidak bisa dimuat', x + 3, y0 + 20); }
      });
    }
    footer(pdf, opts.company);
    return pdf.output('blob');
  }

  // ---------------------------------------------------------------- coaching
  async function coaching(rows, opts) {
    const { pdf, W } = await start('Laporan Coaching', `${dS(opts.from)} – ${dS(opts.to)}${opts.coachName ? ' · ' + opts.coachName : ''}`, 'landscape', opts.meta);
    const by = {}; rows.forEach(r => { (by[r.coach] = by[r.coach] || []).push(r); });
    const sum = (a, k) => a.reduce((s, r) => s + Number(r[k] || 0), 0);
    let y = kpis(pdf, W, 42, [['Total komisi coach', rp(sum(rows, 'commission'))], ['Sesi', String(rows.length)], ['Jam', jam(sum(rows, 'hours'))], ['Pendapatan coaching', rp(sum(rows, 'coaching_net'))], ['Total tagihan sesi', rp(sum(rows, 'total'))]]);
    // ringkasan per kelas: Private, Semi-Private, Academy, ...
    const sc = opts.shortClass || (x => x);
    const byC = {}; rows.forEach(r => { const k = sc(r.class); (byC[k] = byC[k] || []).push(r); });
    const clsRows = Object.entries(byC).sort((a, b) => b[1].length - a[1].length);
    pdf.setFontSize(10); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text('Ringkasan per kelas', 14, y); pdf.setFont('helvetica', 'normal');
    pdf.autoTable(tbl({
      startY: y + 2, head: [['Kelas', 'Sesi', 'Jam', 'Pendapatan coaching', 'Komisi']],
      body: clsRows.map(([k, a]) => [k, a.length, jam(sum(a, 'hours')), rp(sum(a, 'coaching_net')), rp(sum(a, 'commission'))]),
      foot: [['Total', rows.length, jam(sum(rows, 'hours')), rp(sum(rows, 'coaching_net')), rp(sum(rows, 'commission'))]],
      columnStyles: { 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' } }, tableWidth: 170
    }));
    // per coach × kelas
    const cx = []; Object.entries(by).forEach(([c, a]) => { const g = {}; a.forEach(r => { const k = sc(r.class); (g[k] = g[k] || []).push(r); }); Object.entries(g).forEach(([k, b], i) => cx.push([i ? '' : c, k, b.length, jam(sum(b, 'hours')), rp(sum(b, 'commission'))])); });
    y = pdf.lastAutoTable.finalY + 8;
    pdf.setFontSize(10); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text('Per coach per kelas', 14, y); pdf.setFont('helvetica', 'normal');
    pdf.autoTable(tbl({
      startY: y + 2, head: [['Coach', 'Kelas', 'Sesi', 'Jam', 'Komisi']], body: cx,
      columnStyles: { 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' } }, tableWidth: 170
    }));
    y = pdf.lastAutoTable.finalY + 8;
    pdf.setFontSize(10); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text('Per coach', 14, y); pdf.setFont('helvetica', 'normal');
    pdf.autoTable(tbl({
      startY: y + 2, head: [['Coach', 'Sesi', 'Jam', 'Pendapatan coaching', 'Total tagihan', 'Komisi']],
      body: Object.entries(by).map(([c, a]) => [c, a.length, jam(sum(a, 'hours')), rp(sum(a, 'coaching_net')), rp(sum(a, 'total')), rp(sum(a, 'commission'))]),
      foot: [['Total', rows.length, jam(sum(rows, 'hours')), rp(sum(rows, 'coaching_net')), rp(sum(rows, 'total')), rp(sum(rows, 'commission'))]],
      columnStyles: { 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' }, 5: { halign: 'right' } }
    }));
    const ST = { done: 'Selesai', scheduled: 'Terjadwal' }, PS = { lunas: 'Lunas', dp: 'DP', belum_bayar: 'Belum', batal: 'Batal' };
    Object.entries(by).forEach(([c, a], ci) => {
      let sy = pdf.lastAutoTable.finalY + 10;
      if (ci === 0 || sy > pdf.internal.pageSize.getHeight() - 40) { pdf.addPage(); sy = 16; }
      pdf.setFontSize(11); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text(c, 14, sy); pdf.setFont('helvetica', 'normal');
      pdf.autoTable(tbl({
        startY: sy + 3,
        head: [['Tanggal', 'Jam', 'Kelas', 'Peserta', 'Court', 'Harga coaching', 'Coaching (net)', 'Court', 'Ball boy', 'Total', 'Bayar', 'Status', 'Komisi']],
        body: a.map(r => [dD(r.date), `${hm(r.start)}–${hm(r.end)}`, r.class, r.people || '-', r.court, rp(r.coaching_list), rp(r.coaching_net), rp(r.court_net), rp(r.addon), rp(r.total), PS[r.pay_status] || r.pay_status, ST[r.status] || r.status, rp(r.commission)]),
        foot: [['', jam(sum(a, 'hours')) + ' jam', `${a.length} sesi`, '', '', rp(sum(a, 'coaching_list')), rp(sum(a, 'coaching_net')), rp(sum(a, 'court_net')), rp(sum(a, 'addon')), rp(sum(a, 'total')), '', '', rp(sum(a, 'commission'))]],
        columnStyles: { 3: { cellWidth: 38 }, 5: { halign: 'right' }, 6: { halign: 'right' }, 7: { halign: 'right' }, 8: { halign: 'right' }, 9: { halign: 'right' }, 12: { halign: 'right', fontStyle: 'bold' } },
        styles: Object.assign({}, tableStyle.styles, { fontSize: 7.8 })
      }));
    });
    footer(pdf, opts.company);
    return pdf.output('blob');
  }

  // ---------------------------------------------------------------- ball boy
  async function ballboy(rows, opts) {
    const { pdf, W } = await start('Komisi Ball Boy', `${dS(opts.from)} – ${dS(opts.to)}`, 'portrait', opts.meta);
    const by = {}; rows.forEach(r => { (by[r.ballboy] = by[r.ballboy] || []).push(r); });
    const sum = (a, k) => a.reduce((s, r) => s + Number(r[k] || 0), 0);
    const y = kpis(pdf, W, 42, [['Total komisi', rp(sum(rows, 'commission'))], ['Sesi', String(rows.length)], ['Jam', jam(sum(rows, 'hours'))], ['Ditagih ke customer', rp(sum(rows, 'billed'))]]);
    pdf.autoTable(tbl({
      startY: y, head: [['Ball boy', 'Sesi', 'Jam', 'Ditagih ke customer', 'Komisi']],
      body: Object.entries(by).map(([n, a]) => [n, a.length, jam(sum(a, 'hours')), rp(sum(a, 'billed')), rp(sum(a, 'commission'))]),
      foot: [['Total', rows.length, jam(sum(rows, 'hours')), rp(sum(rows, 'billed')), rp(sum(rows, 'commission'))]],
      columnStyles: { 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right' } }
    }));
    Object.entries(by).forEach(([n, a]) => {
      let sy = pdf.lastAutoTable.finalY + 10;
      if (sy > pdf.internal.pageSize.getHeight() - 40) { pdf.addPage(); sy = 16; }
      pdf.setFontSize(11); pdf.setFont('helvetica', 'bold'); pdf.setTextColor(...G); pdf.text(n, 14, sy); pdf.setFont('helvetica', 'normal');
      pdf.autoTable(tbl({
        startY: sy + 3, head: [['Tanggal', 'Jam', 'Durasi', 'Court', 'Customer', 'Ditagih', 'Komisi']],
        body: a.map(r => [dD(r.date), `${hm(r.start)}–${hm(r.end)}`, jam(r.hours) + ' jam', r.court, r.customer, rp(r.billed), rp(r.commission)]),
        foot: [['', '', jam(sum(a, 'hours')) + ' jam', '', `${a.length} sesi`, rp(sum(a, 'billed')), rp(sum(a, 'commission'))]],
        columnStyles: { 5: { halign: 'right' }, 6: { halign: 'right', fontStyle: 'bold' } }
      }));
    });
    footer(pdf, opts.company);
    return pdf.output('blob');
  }

  window.GGReports = { income, coaching, ballboy };
})();
