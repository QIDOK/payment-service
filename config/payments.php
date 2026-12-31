<?php

declare(strict_types=1);

use App\Domain\Payments\Enum\PaymentProvider;

return [
    'default' => env('PAYMENT_PROVIDER', PaymentProvider::YooKassa->value),

    'providers' => [
        'yookassa' => [
            'shop_id' => env('YOOKASSA_SHOP_ID', 'sandbox-shop'),
            'secret' => env('YOOKASSA_SECRET', 'sandbox-secret'),
            'approve_after' => (int) env('SANDBOX_APPROVE_AFTER', 30),
        ],
        'robokassa' => [
            'login' => env('ROBOKASSA_LOGIN', 'sandbox-login'),
            'password' => env('ROBOKASSA_PASSWORD', 'sandbox-password'),
            'approve_after' => (int) env('SANDBOX_APPROVE_AFTER', 30),
        ],
    ],
];
