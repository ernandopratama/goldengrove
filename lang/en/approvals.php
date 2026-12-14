<?php

return [
    'title' => 'Approvals',
    'count' => '{0} Nothing waiting|{1} 1 awaiting approval|[2,*] :count awaiting approval',
    'sorted' => 'Oldest first.',
    'duty_note' => 'Who may approve, and separation of duties with Finance, await OQ-35.',
    'hold_note' => 'How long a slot is held and when it expires await OQ-29.',
    'empty_title' => 'Queue is empty',
    'empty_body' => 'Customer bookings awaiting approval will appear here.',
    'back' => 'Back to queue',
    'submitted' => 'Submitted :time',
    'open' => 'Open request :code from :name',

    'flags' => [
        'duplicate' => 'Same proof used on another booking',
        'duplicate_body' => 'The file hash matches proof on another booking (SR-34). Check before approving; a hash does not prove authenticity.',
        'conflict' => 'Slot already taken',
        'conflict_body' => 'Since it was submitted, this slot was taken by another booking. Approval is blocked; reject with a reason or contact the customer.',
    ],

    'service' => [
        'rental' => 'Court rental',
        'coaching' => 'Coaching',
    ],

    'detail' => [
        'submitted_at' => 'Submitted at',
        'proof' => 'Payment proof',
        'proof_file' => ':type · :size KB',
        'proof_open' => 'Open full size',
        'proof_note' => 'In the real app the file opens through an authorised route, never a direct URL (SR-32).',
        'booking' => 'Request',
        'customer' => 'Customer',
        'slot' => 'Schedule',
        'service' => 'Service',
        'amount' => 'Amount',
        'code' => 'Booking code',
        'approve' => 'Approve',
        'reject' => 'Reject',
        'approve_blocked' => 'Cannot be approved because the slot conflicts.',
        'reject_title' => 'Reject request :code?',
        'reject_body' => 'The customer will see this reason. The slot is released (BR-98). The customer is notified by manual WhatsApp (FR-84).',
        'reason' => 'Rejection reason',
        'reason_hint' => 'Required and recorded in the activity log.',
        'reject_confirm' => 'Yes, reject',
        'keep' => 'Go back',
        'approved_prototype' => 'Prototype: the request was not actually approved.',
        'rejected_prototype' => 'Prototype: the request was not actually rejected.',
        'taken' => 'Another admin processed this request a few seconds ago. No changes were saved.',
        'demo_taken' => 'See example: already processed by another admin',
    ],
];
