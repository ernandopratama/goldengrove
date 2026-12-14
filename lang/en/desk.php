<?php

return [
    'wrong_code' => 'Wrong code.',
    'too_many' => 'Too many attempts. Try again later.',
    'session_expired' => 'Staff session ended. Enter your code again.',
    'full_only' => 'Admin / finance only.',
    'booking' => [
        'end_before_start' => 'End time must be after start time.',
        'coach_required' => 'Choose a coach.',
        'court_required' => 'Choose a court.',
        'one_court' => 'This class uses a single court.',
        'no_court_rate' => 'There is no court rate for that time.',
        'no_class_price' => 'This class has no price yet.',
        'conflict' => 'Conflict: :who is already booked :from–:to (:date).',
        'discount_full_only' => 'Manual discounts and the owner scheme are for admin / finance only.',
    ],
    'billing' => [
        'nothing_to_bill' => 'Nothing to bill in this booking (cancelled, or billed through an Academy plan).',
        'pick_items' => 'Pick at least one session or plan.',
        'invoice_void' => 'This invoice has been voided.',
        'same_customer' => 'Only items of the same customer can be combined.',
        'last_item' => 'This is the last item on the invoice. Void the invoice instead.',
    ],
    'rates' => [
        'coaching_single' => 'The coaching court rate takes a single price.',
        'end_before_start' => 'End time must be after start time.',
        'overlap' => 'Time ranges overlap.',
    ],
];
