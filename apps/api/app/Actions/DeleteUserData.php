<?php

namespace App\Actions;

use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class DeleteUserData
{
    public function execute(User $user): void
    {
        $keys = $user->meals()->withTrashed()->whereNotNull('image_object_key')->pluck('image_object_key')->all();
        $userId = $user->id;

        DB::transaction(function () use ($user): void {
            $user->update(['status' => 'deletion_pending']);
            $user->tokens()->delete();
            $user->meals()->delete();
            $user->activities()->delete();
            $user->nutritionGoals()->delete();
            $user->profile()->delete();
            $user->delete();
        });

        foreach ($keys as $key) {
            Storage::disk(config('filesystems.default'))->delete($key);
        }
        AuditEvent::query()->create([
            'actor_user_id' => null,
            'event_type' => 'account_deleted',
            'resource_type' => User::class,
            'resource_id' => null,
            'metadata_json' => ['formerUserPseudonym' => hash('sha256', $userId.config('app.key')), 'objectCount' => count($keys)],
            'occurred_at' => now(),
        ]);
    }
}
