<?php

return [
    'max_login_attempts' => (int) env('OPSLEDGER_MAX_LOGIN_ATTEMPTS', 5),
    'lockout_minutes' => (int) env('OPSLEDGER_LOCKOUT_MINUTES', 15),
    'max_active_sessions' => (int) env('OPSLEDGER_MAX_ACTIVE_SESSIONS', 3),
    'payment_webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'dev-secret-change-me'),
    'default_invoice_amount_cents' => (int) env('OPSLEDGER_DEFAULT_INVOICE_AMOUNT_CENTS', 15000),
];
