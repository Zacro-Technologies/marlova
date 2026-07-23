<?php

namespace App\Actions;

use App\Models\AuditEvent;
use App\Models\Meal;
use Illuminate\Support\Facades\Storage;

final class DeleteMeal
{
    public function execute(Meal $meal): void
    {
        $objectKey = $meal->image_object_key;
        $meal->update(['status' => 'deleted', 'image_object_key' => null]);
        $meal->delete();
        if ($objectKey !== null) {
            Storage::disk(config('filesystems.default'))->delete($objectKey);
        }
        AuditEvent::query()->create([
            'actor_user_id' => $meal->user_id,
            'event_type' => 'meal_deleted',
            'resource_type' => Meal::class,
            'resource_id' => $meal->id,
            'metadata_json' => ['imageDeleted' => $objectKey !== null],
            'occurred_at' => now(),
        ]);
    }
}
