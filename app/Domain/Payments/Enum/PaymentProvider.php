<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enum;

enum PaymentProvider: string
{
    case YooKassa = 'yookassa';
    case Robokassa = 'robokassa';

    public function label(): string
    {
        return match ($this) {
            self::YooKassa => 'YooKassa (sandbox)',
            self::Robokassa => 'Robokassa (sandbox)',
        };
    }
}
