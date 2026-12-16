<?php

return [
    'wrong_code' => 'Kode salah.',
    'too_many' => 'Terlalu banyak percobaan. Coba lagi nanti.',
    'session_expired' => 'Sesi staf berakhir. Masukkan kode lagi.',
    'full_only' => 'Hanya admin / finance.',
    'paid_full_only' => 'Sesi ini sudah dibayar. Minta admin / finance untuk mengubah statusnya.',
    'inbox' => [
        'not_image' => 'Kiriman harus gambar JPG, PNG, atau WebP (maks 5 MB).',
        'full' => 'Kotak masuk penuh. Proses dulu bukti yang ada.',
    ],

    'online' => [
        'class' => 'Kelas ini tidak bisa dipesan online.',
        'coach' => 'Pilih coach yang tersedia.',
        'participants' => 'Jumlah peserta melebihi kapasitas kelas.',
        'duration' => 'Durasi tidak tersedia.',
        'taken' => 'Jam itu baru saja terisi. Pilih jam lain.',
        'method' => 'Cara bayar ini belum tersedia.',
        'too_many' => 'Nomor ini masih punya booking yang belum selesai. Selesaikan dulu atau hubungi kami.',
        'gateway' => 'Pembayaran online sedang tidak bisa dipakai. Coba lagi atau pilih transfer.',
        'date' => 'Tanggal di luar jangkauan booking online.',
        'not_found' => 'Booking tidak ditemukan. Periksa kode dan nomor WA.',
        'decided' => 'Booking ini sudah diputuskan.',
    ],

    'booking' => [
        'package_coaching_only' => 'Paket hanya untuk kelas coaching.',
        'package_owner' => 'Paket ini milik customer lain.',
        'package_expired' => 'Paket sudah tidak berlaku di tanggal itu.',
        'package_empty' => 'Sisa sesi paket tidak cukup.',
        'end_before_start' => 'Jam selesai harus setelah jam mulai.',
        'coach_required' => 'Pilih coach.',
        'court_required' => 'Pilih court.',
        'one_court' => 'Kelas ini memakai satu court.',
        'no_court_rate' => 'Belum ada tarif court untuk jam tersebut.',
        'no_class_price' => 'Harga kelas ini belum diisi.',
        'conflict' => 'Bentrok: :who sudah terpakai :from–:to (:date).',
        'discount_full_only' => 'Diskon manual dan skema owner hanya untuk admin / finance.',
    ],
    'billing' => [
        'nothing_to_bill' => 'Tidak ada yang ditagih di booking ini (sesi batal atau ditagih lewat paket Academy).',
        'pick_items' => 'Pilih minimal satu sesi atau paket.',
        'invoice_void' => 'Invoice ini sudah dibatalkan.',
        'same_customer' => 'Hanya item milik customer yang sama yang bisa digabung.',
        'last_item' => 'Ini item terakhir di invoice. Batalkan invoicenya saja.',
    ],
    'rates' => [
        'coaching_single' => 'Tarif court sesi coaching cukup satu harga.',
        'end_before_start' => 'Jam selesai harus setelah jam mulai.',
        'overlap' => 'Ada rentang jam yang tumpang tindih.',
    ],
];
