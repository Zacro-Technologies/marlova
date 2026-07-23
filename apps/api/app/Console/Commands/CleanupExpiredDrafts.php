<?php

namespace App\Console\Commands;

use App\Models\Meal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('cleanup:expired-drafts')]
#[Description('Delete expired unsaved meal drafts and their private images')]
class CleanupExpiredDrafts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cutoff = now()->subHours((int) env('DRAFT_RETENTION_HOURS', 24));
        $count = 0;
        Meal::query()->whereIn('status', ['draft', 'uploaded', 'failed'])->where('updated_at', '<', $cutoff)->chunkById(100, function ($meals) use (&$count): void {
            foreach ($meals as $meal) {
                if ($meal->image_object_key) {
                    Storage::disk(config('filesystems.default'))->delete($meal->image_object_key);
                }
                $meal->update(['status' => 'deleted', 'image_object_key' => null]);
                $meal->delete();
                $count++;
            }
        });
        $this->info("Removed {$count} expired draft meals and images.");

        return self::SUCCESS;
    }
}
