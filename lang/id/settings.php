<?php

return [
    'title' => 'Pengaturan',
    'back' => 'Kembali',
    'close_after_open' => 'Jam tutup harus setelah jam buka.',
    'groups' => [
        'business' => 'Usaha',
        'operating' => 'Jam operasional',
        'payment' => 'Pembayaran',
        'pricing' => 'Biaya',
        'crm' => 'Status keaktifan pemain (CRM)',
    ],
    'fields' => [
        'business_name' => 'Nama usaha',
        'operating_open' => 'Jam buka',
        'operating_close' => 'Jam tutup',
        'payment_bank_account' => 'Rekening tujuan transfer',
        'ball_boy_fee_per_hour' => 'Fee ball boy per jam (Rp)',
        'crm_active_days' => 'Active: maksimal hari sejak kunjungan terakhir',
        'crm_returning_days' => 'Returning: maksimal hari',
    ],
    'hints' => [
        'payment_bank_account' => 'Tampil di invoice. Kosong = belum diatur.',
        'ball_boy_fee_per_hour' => 'Kosong = belum diatur.',
        'crm_active_days' => 'Ambang resmi (D-049): Active sampai 30 hari, Returning sampai 90 hari, di atasnya Dormant. Pemain tanpa sesi berstatus Baru. Kosong = belum diatur.',
    ],
    'flash' => ['updated' => 'Pengaturan disimpan.'],
    'menu' => 'Pengaturan',
];
