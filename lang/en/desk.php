<?php

return [
    'wrong_code' => 'Wrong code.',
    'too_many' => 'Too many attempts. Try again later.',
    'session_expired' => 'Staff session ended. Enter your code again.',
    'full_only' => 'Admin / finance only.',
    'paid_full_only' => 'This session is already paid. Ask admin / finance to change its status.',
    'inbox' => [
        'not_image' => 'The file must be a JPG, PNG or WebP image (max 5 MB).',
        'full' => 'The inbox is full. Clear the pending proofs first.',
    ],

    'online' => [
        'class' => 'This class cannot be booked online.',
        'coach' => 'Pick an available coach.',
        'participants' => 'Too many participants for this class.',
        'duration' => 'That duration is not available.',
        'taken' => 'That time was just taken. Pick another.',
        'method' => 'This payment method is not available.',
        'too_many' => 'This number still has unfinished bookings. Finish them or contact us.',
        'gateway' => 'Online payment is unavailable. Try again or choose bank transfer.',
        'date' => 'The date is outside the online booking window.',
        'not_found' => 'Booking not found. Check the code and WhatsApp number.',
        'decided' => 'This booking has already been decided.',
    ],

    'booking' => [
        'package_coaching_only' => 'Packages are for coaching classes only.',
        'package_owner' => 'This package belongs to another customer.',
        'package_expired' => 'The package has expired on that date.',
        'package_empty' => 'Not enough sessions left in the package.',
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
