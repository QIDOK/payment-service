<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Payments\ValueObject;

use App\Domain\Payments\ValueObject\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_adds_amounts_of_same_currency(): void
    {
        $sum = Money::rub(1000)->add(Money::rub(250));

        $this->assertSame(1250, $sum->amount);
    }

    public function test_rejects_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(-100, 'RUB');
    }

    public function test_rejects_currency_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::rub(100)->add(new Money(100, 'USD'));
    }

    public function test_formats_minor_units(): void
    {
        $this->assertSame('12.50 RUB', Money::rub(1250)->format());
    }

    public function test_subtract_below_zero_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::rub(100)->subtract(Money::rub(200));
    }
}
