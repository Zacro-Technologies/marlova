<?php

namespace Tests\Feature;

use App\Actions\AnalyzeMeal;
use App\Models\Meal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalysisActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_provider_persists_validated_immutable_analysis(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local', 'services.gemini.driver' => 'demo']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->profile()->create([
            'date_of_birth' => '1990-01-01', 'sex_for_energy_calculation' => 'female', 'height_cm' => 165,
            'weight_kg' => 62, 'activity_level' => 'moderate', 'preferred_units' => 'metric',
            'hand_setup_skipped' => true, 'timezone' => 'Asia/Tokyo',
        ]);
        $key = "users/{$user->id}/meals/test/image.jpg";
        Storage::disk('local')->put($key, 'synthetic-image-bytes');
        $meal = Meal::query()->create([
            'user_id' => $user->id, 'logged_at_utc' => now(), 'local_date' => now()->toDateString(), 'timezone' => 'Asia/Tokyo',
            'category' => 'lunch', 'source_type' => 'prepared', 'status' => 'uploaded', 'image_object_key' => $key,
            'image_sha256' => hash('sha256', 'synthetic-image-bytes'), 'image_mime' => 'image/jpeg', 'user_description' => 'Chicken curry with rice',
        ]);

        $analysis = app(AnalyzeMeal::class)->execute($meal, (string) Str::uuid());

        $this->assertSame(1, $analysis->version_number);
        $this->assertSame(560, $analysis->calories);
        $this->assertSame('needs_review', $meal->refresh()->status);
        $this->assertDatabaseCount('meal_components', 1);
    }

    public function test_commercial_analysis_persists_source_backed_product_candidates(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local', 'services.gemini.driver' => 'demo']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $key = "users/{$user->id}/meals/product/image.jpg";
        Storage::disk('local')->put($key, 'synthetic-package-image');
        $meal = Meal::query()->create([
            'user_id' => $user->id, 'logged_at_utc' => now(), 'local_date' => now()->toDateString(), 'timezone' => 'UTC',
            'category' => 'snack', 'source_type' => 'commercial', 'status' => 'uploaded', 'image_object_key' => $key,
            'image_sha256' => hash('sha256', 'synthetic-package-image'), 'image_mime' => 'image/jpeg',
            'user_description' => 'Chocolate protein bar', 'product_name' => 'Protein Bar', 'product_brand' => 'Demo Foods',
        ]);

        $analysis = app(AnalyzeMeal::class)->execute($meal, (string) Str::uuid());

        $this->assertCount(1, $analysis->productMatches);
        $this->assertSame('likely_match', $analysis->productMatches->first()->match_confidence);
        $this->assertDatabaseCount('product_sources', 1);
    }
}
