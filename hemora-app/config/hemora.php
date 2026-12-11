<?php

return [
    'donation_interval_days' => (int) env('DONATION_INTERVAL_DAYS', 90),
    'setup_key' => env('INSTALL_KEY'),
    'blood_groups' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
];
