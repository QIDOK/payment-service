<?php

declare(strict_types=1);

namespace App\Infrastructure\Payments;

use App\Domain\Payments\Contract\PaymentProviderContract;
use App\Domain\Payments\Enum\PaymentProvider;
use App\Infrastructure\Payments\Robokassa\RobokassaSandboxProvider;
use App\Infrastructure\Payments\Support\SandboxGateway;
use App\Infrastructure\Payments\YooKassa\YooKassaSandboxProvider;
use InvalidArgumentException;

final class ProviderFactory
{
    public function make(PaymentProvider $provider): PaymentProviderContract
    {
        $config = config('payments.providers.'.$provider->value);

        if (! is_array($config)) {
            throw new InvalidArgumentException("Provider {$provider->value} is not configured");
        }

        $gateway = new SandboxGateway($provider->value, (int) $config['approve_after']);

        return match ($provider) {
            PaymentProvider::YooKassa => new YooKassaSandboxProvider($gateway),
            PaymentProvider::Robokassa => new RobokassaSandboxProvider($gateway),
        };
    }
}
