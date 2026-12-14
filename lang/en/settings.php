<?php

return [
    'title' => 'Settings',
    'back' => 'Back',
    'close_after_open' => 'Closing time must be after opening time.',
    'groups' => [
        'business' => 'Business',
        'operating' => 'Operating hours',
        'payment' => 'Payment',
        'pricing' => 'Fees',
        'crm' => 'Player activity status (CRM)',
    ],
    'fields' => [
        'business_name' => 'Business name',
        'operating_open' => 'Opening time',
        'operating_close' => 'Closing time',
        'payment_bank_account' => 'Transfer destination account',
        'ball_boy_fee_per_hour' => 'Ball boy fee per hour (IDR)',
        'crm_active_days' => 'Active: max days since last visit',
        'crm_returning_days' => 'Returning: max days',
    ],
    'hints' => [
        'payment_bank_account' => 'Shown on invoices. Empty = not set.',
        'ball_boy_fee_per_hour' => 'Empty = not set.',
        'crm_active_days' => 'Official thresholds (D-049): Active up to 30 days, Returning up to 90 days, Dormant beyond. Players without sessions are New. Empty = not set.',
    ],
    'flash' => ['updated' => 'Settings saved.'],
    'menu' => 'Settings',
];
