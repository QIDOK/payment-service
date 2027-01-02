<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Payments\Enum\PaymentStatus;
use App\Jobs\SyncPaymentStatusJob;
use App\Models\Payment;
use Illuminate\Console\Command;

final class SyncPendingPaymentsCommand extends Command
{
    protected $signature = 'payments:sync {--limit=100}';

    protected $description = 'Dispatch status sync jobs for payments that are not terminal yet';

    public function handle(): int
    {
        $count = 0;

        Payment::where('status', PaymentStatus::Pending->value)
            ->whereNotNull('provider_payment_id')
            ->oldest()
            ->limit((int) $this->option('limit'))
            ->pluck('id')
            ->each(function (string $id) use (&$count) {
                SyncPaymentStatusJob::dispatch($id);
                $count++;
            });

        $this->info("Dispatched {$count} sync jobs.");

        return self::SUCCESS;
    }
}
