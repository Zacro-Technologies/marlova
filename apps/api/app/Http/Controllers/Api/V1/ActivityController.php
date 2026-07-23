<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityRequest;
use App\Http\Resources\ActivityResource;
use App\Models\ActivityEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function store(ActivityRequest $request): ActivityResource
    {
        $this->authorize('create', ActivityEntry::class);

        return new ActivityResource($request->user()->activities()->create($this->attributes($request)));
    }

    public function update(ActivityRequest $request, ActivityEntry $activity): ActivityResource
    {
        $this->authorize('update', $activity);
        $activity->update($this->attributes($request));

        return new ActivityResource($activity->refresh());
    }

    public function destroy(Request $request, ActivityEntry $activity): JsonResponse
    {
        $this->authorize('delete', $activity);
        $activity->delete();

        return response()->json(status: 204);
    }

    /** @return array<string, mixed> */
    private function attributes(ActivityRequest $request): array
    {
        $data = $request->validated();
        $timezone = $data['timezone'] ?? $request->user()->profile?->timezone ?? 'UTC';
        $occurred = CarbonImmutable::parse($data['occurredAt']);

        return ['occurred_at_utc' => $occurred->utc(), 'local_date' => $occurred->setTimezone($timezone)->toDateString(), 'name' => $data['name'], 'calories_burned' => $data['caloriesBurned'], 'duration_minutes' => $data['durationMinutes'] ?? null, 'notes' => $data['notes'] ?? null, 'affects_daily_target' => $data['affectsDailyTarget']];
    }
}
