<?php

// Prototype index at "/" (APP_ENV=local only). Not the public page of D-040.
return [
    'title' => 'UI prototypes',
    'intro' => 'Every screen below uses fictional sample data and saves nothing. This page only appears on a local machine; the modules stay PLANNED until their OQ gates are resolved.',
    'open' => 'Open :name',
    'groups' => [
        'admin' => 'Admin area',
        'customer' => 'Customer portal',
        'display' => 'Public display',
        'foundation' => 'Foundation',
    ],
    'screens' => [
        'today' => ['name' => 'Today', 'desc' => 'Today’s KPIs, live courts, sessions per hour, outstanding bills, tomorrow’s reminders.'],
        'schedule' => ['name' => 'Schedule', 'desc' => 'Daily and weekly grid per court, session detail and status changes.'],
        'booking_create' => ['name' => 'New booking', 'desc' => 'Mobile booking form, multi-court, sample clash and override.'],
        'bookings' => ['name' => 'Bookings', 'desc' => 'Search and filter by payment status, booking detail, ticket/invoice.'],
        'approvals' => ['name' => 'Approvals', 'desc' => 'Self-booking queue, proof-of-payment preview, Approve and Reject.'],
        'portal_slots' => ['name' => 'Find a slot', 'desc' => 'Free times per court and date, without other players’ names.'],
        'portal' => ['name' => 'My bookings', 'desc' => 'Request status, rejection reason, change or cancel until H-1.'],
        'tv' => ['name' => 'TV screen', 'desc' => '16:9 lobby display: clock, court availability, upcoming sessions.'],
        'components' => ['name' => 'Component gallery', 'desc' => 'Colour tokens, typography, buttons, forms, badges, dialogs, toasts.'],
    ],
    'tips' => 'Add ?lang=en or ?theme=dark to a URL to try English or the dark theme.',
];
