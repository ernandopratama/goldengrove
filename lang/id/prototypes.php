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
        'portal_login' => ['name' => 'Masuk pelanggan', 'desc' => 'Masuk dengan pesan galat generik dan batas percobaan.'],
        'portal_register' => ['name' => 'Daftar pelanggan', 'desc' => 'Nama, nomor WhatsApp, dan password; keadaan isian tidak valid.'],
        'portal_book' => ['name' => 'Ajukan booking', 'desc' => 'Pilih layanan dan unggah bukti bayar; tombol aktif setelah keduanya terisi.'],
        'portal_ticket' => ['name' => 'Tiket pelanggan', 'desc' => 'Tiket booking yang disetujui, sisa tagihan, dan rekening tujuan.'],
        'portal_invoice' => ['name' => 'Invoice pelanggan', 'desc' => 'Riwayat pembayaran dan sisa tagihan untuk pelanggan.'],
        'portal_reschedule' => ['name' => 'Ubah jadwal', 'desc' => 'Pilih jadwal baru sebelum batas H-1; pembayaran tetap.'],
        'tv' => ['name' => 'Layar TV', 'desc' => 'Tampilan lobi 16:9: jam, ketersediaan court, jadwal berikutnya.'],
        'components' => ['name' => 'Galeri komponen', 'desc' => 'Token warna, tipografi, tombol, form, badge, dialog, toast.'],
    ],
    'tips' => 'Tambahkan ?lang=en atau ?theme=dark di URL untuk mencoba bahasa Inggris atau tema gelap.',
];
