<?php

declare(strict_types=1);

namespace App\Infrastructure\Payments\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Simulates the acquiring side of a payment provider.
 *
 * The lifecycle is deterministic so tests and local development do not
 * depend on any external system:
 *
 *  - a payment stays pending for `$approveAfterSeconds` after creation;
 *  - after that it becomes paid;
 *  - amounts ending in 77 kopecks are declined instead;
 *  - amounts ending in 66 kopecks never leave the pending state.
 */
final class SandboxGateway
{
    private const STATUS_PENDING = 'pending';

    private const STATUS_PAID = 'paid';

    private const STATUS_FAILED = 'failed';

    public function __construct(
        private readonly string $driver,
        private readonly int $approveAfterSeconds = 30,
    ) {}

    /**
     * @return array{external_id: string, confirmation_url: string}
     */
    public function createPayment(string $reference, int $amountMinor, string $currency): array
    {
        $externalId = sprintf('sb-%s-%s', $this->driver, Str::uuid()->toString());

        Cache::put($this->key($externalId), [
            'reference' => $reference,
            'amount_minor' => $amountMinor,
            'currency' => $currency,
            'created_at' => time(),
        ], now()->addDay());

        return [
            'external_id' => $externalId,
            'confirmation_url' => sprintf('https://sandbox.%s.test/pay/%s', $this->driver, $externalId),
        ];
    }

    /**
     * @return array{status: string}|null
     */
    public function fetchPayment(string $externalId): ?array
    {
        $record = Cache::get($this->key($externalId));

        if (! is_array($record)) {
            return null;
        }

        return ['status' => $this->deriveStatus($record)];
    }

    /**
     * @param  array{amount_minor: int, created_at: int}  $record
     */
    private function deriveStatus(array $record): string
    {
        $tail = $record['amount_minor'] % 100;

        if ($tail === 66) {
            return self::STATUS_PENDING;
        }

        if ($tail === 77) {
            return time() - $record['created_at'] >= $this->approveAfterSeconds
                ? self::STATUS_FAILED
                : self::STATUS_PENDING;
        }

        return time() - $record['created_at'] >= $this->approveAfterSeconds
            ? self::STATUS_PAID
            : self::STATUS_PENDING;
    }

    private function key(string $externalId): string
    {
        return 'sandbox:'.$this->driver.':'.$externalId;
    }
}
