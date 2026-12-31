<?php
// Defaults match a fresh XAMPP install. Environment variables override them.
return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'b2burger',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
    // A Stripe TEST key (sk_test_...). Set it as an environment variable, never in this file.
    'stripe_key' => getenv('STRIPE_SECRET_KEY') ?: '',
    'stripe_api' => getenv('STRIPE_API') ?: 'https://api.stripe.com',
];
