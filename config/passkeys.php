<?php

// Passkeys of the admin area. Everything not listed here keeps the default of laravel/passkeys.
return [
    'relying_party_id' => parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST),

    // Browsers report the origin without a trailing slash
    'allowed_origins' => [rtrim((string) env('APP_URL', 'http://localhost'), '/')],
];
