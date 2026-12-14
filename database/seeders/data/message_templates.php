<?php

// [kunci, keterangan, isi] — urutan menentukan sort_order.
return [
    ['ticket', 'Tiket booking', 'Halo {{nama}}, booking kamu di Golden Grove sudah tercatat.

*{{kelas}}*
{{jadwal}}
Kode booking: {{kode}}

{{pembayaran}}

Mohon datang 10 menit sebelum jadwal. Tiket terlampir.'],
    ['invoice', 'Invoice', 'Halo {{nama}}, berikut invoice {{nomor}} dari Golden Grove.

{{rincian}}

{{pembayaran}}

PDF invoice terlampir.'],
    ['paid_receipt', 'Konfirmasi pembayaran', 'Halo {{nama}}, pembayaran *{{jumlah}}* sudah kami terima pada {{tanggal_bayar}}.

Invoice {{nomor}}: {{status}}.
{{sisa_kalimat}}

Terima kasih.'],
    ['reminder_h1', 'Reminder H-1', 'Halo {{nama}}, pengingat jadwal kamu besok.

*{{kelas}}*
{{tanggal}} · {{jam}}
{{court}}{{coach}}

{{pembayaran}}'],
    ['overdue', 'Pengingat tagihan', 'Halo {{nama}}, invoice {{nomor}} masih menunggu pembayaran *{{sisa}}*.

{{rekening}}

Terima kasih.'],
    ['coach_h1', 'Jadwal coach (grup atau per coach)', '{{sapaan}}
Jadwal coaching *{{tanggal}}*

{{jadwal}}

Mohon hadir 15 menit sebelum sesi pertama.'],
    ['ballboy_h1', 'Jadwal ball boy (grup atau per orang)', '{{sapaan}}
Jadwal ball boy *{{tanggal}}*

{{jadwal}}

Mohon siap di court 10 menit sebelum sesi.'],
    ['pay_due', 'Bagian pembayaran (belum lunas)', 'Total: *{{total}}*
Sudah dibayar: {{dibayar}}
Sisa: *{{sisa}}*
Jatuh tempo: {{jatuh_tempo}}

{{rekening}}'],
    ['pay_paid', 'Bagian pembayaran (lunas)', 'Total: *{{total}}*
Status: *Lunas*. Terima kasih.'],
    ['bank_info', 'Info rekening transfer', 'Transfer ke {{bank}} {{no_rekening}}
a.n. {{atas_nama}}
Bukti transfer kirim ke WA {{wa}}.'],
];
