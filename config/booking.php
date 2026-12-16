<?php

// Booking online pelanggan (D-052).
return [
    'hold_hours' => 24,        // slot ditahan selama menunggu bayar atau persetujuan
    'max_days_ahead' => 30,
    'max_active_per_phone' => 2, // supaya satu orang tidak mengunci banyak jam
    'open' => '07:00',
    'close' => '22:00',
];
