<?php

// Halaman internal galeri komponen (D-041). Data contoh fiktif, bukan data pemain nyata.
return [
    'title' => 'Galeri komponen',
    'intro' => 'Semua komponen dan keadaannya. Hanya tersedia di lingkungan lokal.',
    'theme_light' => 'Terang',
    'theme_dark' => 'Gelap',
    'theme_system' => 'Ikuti sistem',

    'sections' => [
        'buttons' => 'Tombol',
        'badges' => 'Badge status',
        'kpi' => 'Kartu KPI',
        'sessions' => 'Blok sesi',
        'courts' => 'Kartu live court',
        'forms' => 'Input dan form',
        'table' => 'Tabel data',
        'overlays' => 'Modal, panel samping, toast',
        'misc' => 'Bahasa, tema, Coming soon, memuat',
    ],

    'states' => [
        'normal' => 'Normal',
        'disabled' => 'Nonaktif',
        'loading' => 'Memuat',
        'error' => 'Error',
        'empty' => 'Kosong',
        'long' => 'Teks panjang',
    ],

    'groups' => [
        'session' => 'Status sesi',
        'payment' => 'Status bayar',
        'approval' => 'Status approval',
        'player' => 'Status pemain',
        'court' => 'Status court',
        'other' => 'Lainnya',
    ],

    'sample' => [
        'kpi_sessions' => 'Sesi hari ini',
        'kpi_revenue' => 'Omzet bulan ini',
        'kpi_occupancy' => 'Okupansi court',
        'kpi_followup' => 'Perlu follow-up',
        'kpi_followup_hint' => 'Pemain belum kembali lebih dari 30 hari',
        'class_private' => 'Private (1-on-1)',
        'class_group' => 'Group / Clinic (1:4)',
        'class_rental' => 'Sewa Court (Tanpa Coaching)',
        'class_academy' => 'Academy · Court',
        'badge_gold' => 'Paket 10x',
        'badge_accent' => 'Promo akhir pekan',

        'player' => 'Nama pemain',
        'player_hint' => 'Ketik minimal 2 huruf untuk mencari.',
        'whatsapp' => 'Nomor WhatsApp',
        'whatsapp_error' => 'Nomor WhatsApp harus 10–15 digit.',
        'class' => 'Jenis kelas',
        'choose' => 'Pilih…',
        'ball_boy' => 'Pakai ball boy',
        'ball_boy_hint' => 'Biaya ditambahkan per jam.',
        'date' => 'Tanggal',

        'table_caption' => 'Contoh daftar booking',
        'col_code' => 'Kode booking',
        'col_player' => 'Penanggung tagihan',
        'col_status' => 'Status bayar',
        'col_total' => 'Total',
        'empty_title' => 'Belum ada booking',
        'empty_body' => 'Booking yang dibuat akan tampil di sini.',

        'open_modal' => 'Buka modal',
        'open_drawer' => 'Buka panel samping',
        'modal_title' => 'Tolak bukti bayar',
        'modal_body' => 'Pelanggan akan melihat alasan penolakan. Slot dilepas sesuai aturan yang berlaku.',
        'reason' => 'Alasan penolakan',
        'drawer_title' => 'Detail sesi',
        'toast_success' => 'Tampilkan toast sukses',
        'toast_error' => 'Tampilkan toast bentrok',
        'toast_success_msg' => 'Booking tersimpan.',
        'toast_error_msg' => 'Bentrok: Court 2 sudah terisi pukul 19.00–20.30.',
        'competition' => 'Kompetisi',
    ],
];
