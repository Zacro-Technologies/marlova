<?php

namespace App\Console\Commands;

use App\Models\IdempotencyKey;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cleanup:idempotency-keys')]
#[Description('Remove expired idempotency response records')]
class CleanupIdempotencyKeys extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = IdempotencyKey::query()->where('expires_at', '<', now())->delete();
        $this->info("Removed {$count} expired idempotency records.");

        return self::SUCCESS;
    }
}
