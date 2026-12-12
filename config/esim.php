<?php

// US eSIM number pricing extras. Edit here, then run: php artisan config:clear
return [
    // One-time fee charged on a NEW number (not on renewals), in USD.
    'number_fee' => 5.00,

    // Estimated state + local wireless tax in percent (Tax Foundation 2025 study). Actual tax depends on the exact location.
    'tax' => [
        'Alabama' => 12.68, 'Alaska' => 14.67, 'Arizona' => 12.70, 'Arkansas' => 20.64, 'California' => 12.86, 'Colorado' => 14.73,
        'Connecticut' => 8.42, 'Delaware' => 8.66, 'District of Columbia' => 12.28, 'Florida' => 15.10, 'Georgia' => 13.20, 'Hawaii' => 8.17,
        'Idaho' => 3.46, 'Illinois' => 24.96, 'Indiana' => 11.26, 'Iowa' => 10.09, 'Kansas' => 18.77, 'Kentucky' => 11.74, 'Louisiana' => 18.54,
        'Maine' => 9.30, 'Maryland' => 17.14, 'Massachusetts' => 10.75, 'Michigan' => 10.08, 'Minnesota' => 12.33, 'Mississippi' => 13.15,
        'Missouri' => 14.92, 'Montana' => 7.05, 'Nebraska' => 18.29, 'Nevada' => 5.57, 'New Hampshire' => 10.00, 'New Jersey' => 9.32,
        'New Mexico' => 14.32, 'New York' => 20.61, 'North Carolina' => 9.13, 'North Dakota' => 16.46, 'Ohio' => 9.20, 'Oklahoma' => 17.20,
        'Oregon' => 9.17, 'Pennsylvania' => 17.85, 'Rhode Island' => 15.75, 'South Carolina' => 13.61, 'South Dakota' => 16.74, 'Tennessee' => 14.00,
        'Texas' => 17.48, 'Utah' => 18.13, 'Vermont' => 9.16, 'Virginia' => 7.82, 'Washington' => 21.62, 'West Virginia' => 13.13,
        'Wisconsin' => 9.29, 'Wyoming' => 9.37,
    ],
];
