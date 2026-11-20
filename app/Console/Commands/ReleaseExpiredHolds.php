<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Console\Command;

class ReleaseExpiredHolds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:release-expired-holds';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire unpaid bookings whose hold window has passed and return their units to the catalog';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $released = 0;

        Order::query()
            ->holdExpired()
            ->chunkById(100, function ($orders) use (&$released): void {
                foreach ($orders as $order) {
                    if ($order->release(OrderStatus::Expired)) {
                        $released++;
                    }
                }
            });

        $this->info("Released {$released} expired hold(s).");

        return self::SUCCESS;
    }
}
