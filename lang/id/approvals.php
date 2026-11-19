<?php

// Antrean approval self-booking (FR-81, BR-95 s.d. BR-98, SR-31 s.d. SR-35).
return [
    'title' => 'Approval',
    'count' => '{0} Tidak ada yang menunggu|{1} 1 menunggu approval|[2,*] :count menunggu approval',
    'sorted' => 'Urut dari yang paling lama menunggu.',
    'duty_note' => 'Siapa yang boleh menyetujui dan pemisahan tugas dengan Finance menunggu OQ-35.',
    'hold_note' => 'Lama penahanan slot dan kedaluwarsa menunggu OQ-29.',
    'empty_title' => 'Antrean kosong',
    'empty_body' => 'Booking pelanggan yang menunggu approval akan muncul di sini.',
    'back' => 'Kembali ke antrean',
    'submitted' => 'Diajukan :time',
    'open' => 'Buka pengajuan :code dari :name',

    'flags' => [
        'duplicate' => 'Bukti sama dipakai booking lain',
        'duplicate_body' => 'Hash file sama dengan bukti di booking lain (SR-34). Periksa sebelum menyetujui; hash bukan bukti keaslian.',
        'conflict' => 'Slot sudah terisi',
        'conflict_body' => 'Sejak diajukan, slot ini terisi booking lain. Approve diblokir; tolak dengan alasan atau hubungi pelanggan.',
    ],

    'service' => [
        'rental' => 'Sewa court',
        'coaching' => 'Coaching',
    ],

    'detail' => [
        'submitted_at' => 'Waktu pengajuan',
        'proof' => 'Bukti bayar',
        'proof_file' => ':type · :size KB',
        'proof_open' => 'Buka ukuran penuh',
        'proof_note' => 'Di aplikasi nyata file dibuka lewat route terotorisasi, bukan URL langsung (SR-32).',
        'booking' => 'Pengajuan',
        'customer' => 'Pelanggan',
        'slot' => 'Jadwal',
        'service' => 'Layanan',
        'amount' => 'Nominal',
        'code' => 'Kode booking',
        'approve' => 'Setujui',
        'reject' => 'Tolak',
        'approve_blocked' => 'Tidak bisa disetujui karena slot bentrok.',
        'reject_title' => 'Tolak pengajuan :code?',
        'reject_body' => 'Pelanggan akan melihat alasan ini. Slot dilepas (BR-98). Cara memberi tahu pelanggan: WhatsApp manual (FR-84).',
        'reason' => 'Alasan penolakan',
        'reason_hint' => 'Wajib diisi dan tercatat di activity log.',
        'reject_confirm' => 'Ya, tolak',
        'keep' => 'Kembali',
        'approved_prototype' => 'Prototipe: pengajuan tidak benar-benar disetujui.',
        'rejected_prototype' => 'Prototipe: pengajuan tidak benar-benar ditolak.',
        'taken' => 'Pengajuan ini sudah diproses admin lain beberapa detik lalu. Tidak ada perubahan yang disimpan.',
        'demo_taken' => 'Lihat contoh: sudah diproses admin lain',
    ],
];
