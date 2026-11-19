<?php

// Halaman daftar prototipe di "/" (hanya APP_ENV=local). Bukan halaman publik D-040.
return [
    'title' => 'Prototipe UI',
    'intro' => 'Semua layar di bawah memakai data contoh fiktif dan tidak menyimpan apa pun. Halaman ini hanya muncul di mesin lokal; modulnya tetap PLANNED sampai gate OQ selesai.',
    'open' => 'Buka :name',
    'groups' => [
        'admin' => 'Area admin',
        'customer' => 'Portal pelanggan',
        'display' => 'Layar publik',
        'foundation' => 'Fondasi',
    ],
    'screens' => [
        'today' => ['name' => 'Hari ini', 'desc' => 'KPI hari ini, live court, grafik sesi per jam, tagihan belum lunas, reminder besok.'],
        'schedule' => ['name' => 'Jadwal', 'desc' => 'Grid harian dan mingguan per court, panel detail dan ubah status sesi.'],
        'booking_create' => ['name' => 'Booking baru', 'desc' => 'Form booking mobile, multi-court, contoh jadwal bentrok dan override.'],
        'bookings' => ['name' => 'Daftar booking', 'desc' => 'Cari dan filter status bayar, detail booking, tiket/invoice.'],
        'approvals' => ['name' => 'Approval', 'desc' => 'Antrean self-booking, pratinjau bukti bayar, Setujui dan Tolak.'],
        'portal_slots' => ['name' => 'Pilih jadwal', 'desc' => 'Jam kosong per court dan tanggal, tanpa nama pemain lain.'],
        'portal' => ['name' => 'Booking saya', 'desc' => 'Status pengajuan, alasan tolak, ubah atau batal sampai H-1.'],
        'tv' => ['name' => 'Layar TV', 'desc' => 'Tampilan lobi 16:9: jam, ketersediaan court, jadwal berikutnya.'],
        'components' => ['name' => 'Galeri komponen', 'desc' => 'Token warna, tipografi, tombol, form, badge, dialog, toast.'],
    ],
    'tips' => 'Tambahkan ?lang=en atau ?theme=dark di URL untuk mencoba bahasa Inggris atau tema gelap.',
];
