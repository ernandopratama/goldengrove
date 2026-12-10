<?php

return [
    'wrong_code' => 'Kode salah.',
    'too_many' => 'Terlalu banyak percobaan. Coba lagi nanti.',
    'session_expired' => 'Sesi staf berakhir. Masukkan kode lagi.',
    'full_only' => 'Hanya admin / finance.',
    'booking' => [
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
