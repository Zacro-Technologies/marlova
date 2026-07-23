<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\ProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): ProfileResource
    {
        return new ProfileResource($request->user()->profile()->firstOrFail());
    }

    public function update(ProfileRequest $request): JsonResponse
    {
        $data = $request->validated();
        $profile = $request->user()->profile()->updateOrCreate([], [
            'date_of_birth' => $data['dateOfBirth'],
            'sex_for_energy_calculation' => $data['sexForEnergyCalculation'],
            'height_cm' => $data['heightCm'],
            'weight_kg' => $data['weightKg'],
            'activity_level' => $data['activityLevel'],
            'preferred_units' => $data['preferredUnits'],
            'hand_length_mm' => $data['handLengthMm'] ?? null,
            'palm_width_mm' => $data['palmWidthMm'] ?? null,
            'hand_setup_skipped' => $data['handSetupSkipped'] ?? false,
            'timezone' => $data['timezone'],
        ]);
        if ($request->user()->onboarding_step === 'profile') {
            $request->user()->update(['onboarding_step' => 'goals']);
        } elseif ($request->user()->onboarding_step === 'hand') {
            $request->user()->update(['onboarding_step' => 'tutorial']);
        }

        return (new ProfileResource($profile))->response()->setStatusCode(200);
    }
}
