<?php

return [
    // Wallet credit (USD) given to the person who invited a client, after the new client's first order.
    'referral_bonus' => (float) env('REFERRAL_BONUS', 10),
    // Wallet credit (USD) given to the new client on their first order. 0 = off.
    'referral_welcome' => (float) env('REFERRAL_WELCOME', 0),
    // WhatsApp number for the "Talk to an expert" button, digits only with country code (e.g. 8801700000000). Empty = hidden.
    'whatsapp' => env('SUPPORT_WHATSAPP', ''),
    'support_email' => env('SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', 'support@example.com')),
];
