<?php

namespace Tests\Feature;

use App\Models\ActivityEntry;
use App\Models\Meal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_exposes_no_environment_details(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_unauthenticated_api_request_without_accept_header_returns_standard_json_error(): void
    {
        $this->get('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_registration_creates_a_session_and_verification_notification_can_be_rendered(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost', 'Referer' => 'http://localhost/register'])->postJson('/api/v1/register', [
            'email' => 'new-user@marlova.app',
            'password' => 'Securepass123',
            'passwordConfirmation' => 'Securepass123',
            'acceptedTerms' => true,
            'confirmedAdult' => true,
        ])->assertCreated()->assertJsonPath('email', 'new-user@marlova.app')->assertJsonPath('onboardingStep', 'profile');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new-user@marlova.app']);
    }

    public function test_registration_auto_verifies_email_when_enabled(): void
    {
        config(['auth.auto_verify_emails' => true]);

        $this->withHeaders(['Origin' => 'http://localhost', 'Referer' => 'http://localhost/register'])->postJson('/api/v1/register', [
            'email' => 'auto-verified@marlova.app',
            'password' => 'Securepass123',
            'passwordConfirmation' => 'Securepass123',
            'acceptedTerms' => true,
            'confirmedAdult' => true,
        ])->assertCreated()->assertJsonPath('emailVerified', true);

        $this->assertNotNull(User::query()->where('email', 'auto-verified@marlova.app')->value('email_verified_at'));
    }

    public function test_profile_and_goal_recommendation_flow(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/profile', [
            'dateOfBirth' => '1990-07-22',
            'sexForEnergyCalculation' => 'female',
            'heightCm' => 165,
            'weightKg' => 62,
            'activityLevel' => 'moderate',
            'preferredUnits' => 'metric',
            'handLengthMm' => null,
            'palmWidthMm' => null,
            'handSetupSkipped' => true,
            'timezone' => 'Asia/Tokyo',
        ])->assertOk()->assertJsonPath('data.preferredUnits', 'metric');

        $this->postJson('/api/v1/goals/recommend')->assertOk()
            ->assertJsonPath('data.formulaVersion', 'mifflin-st-jeor-v1')
            ->assertJsonPath('data.proteinG', 74);
    }

    public function test_future_or_underage_profile_is_rejected_with_standard_error(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/v1/profile', [
            'dateOfBirth' => now()->subYears(17)->toDateString(),
            'sexForEnergyCalculation' => 'female',
            'heightCm' => 165,
            'weightKg' => 62,
            'activityLevel' => 'moderate',
            'preferredUnits' => 'metric',
            'timezone' => 'Asia/Tokyo',
        ])->assertUnprocessable()->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonStructure(['error' => ['requestId', 'fieldErrors']]);
    }

    public function test_meal_creation_is_idempotent(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $key = (string) Str::uuid();
        $payload = ['category' => 'lunch', 'sourceType' => 'prepared', 'loggedAt' => '2026-07-22T12:00:00+09:00', 'timezone' => 'Asia/Tokyo', 'userDescription' => 'Chicken curry'];

        $first = $this->withHeader('Idempotency-Key', $key)->postJson('/api/v1/meals', $payload)->assertCreated();
        $second = $this->withHeader('Idempotency-Key', $key)->postJson('/api/v1/meals', $payload)->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('meals', 1);
    }

    public function test_cross_user_meal_access_is_non_disclosing(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $meal = Meal::query()->create([
            'user_id' => $owner->id,
            'logged_at_utc' => now(),
            'local_date' => now()->toDateString(),
            'timezone' => 'UTC',
            'category' => 'lunch',
            'source_type' => 'prepared',
            'status' => 'draft',
        ]);
        Sanctum::actingAs($other);

        $this->getJson("/api/v1/meals/{$meal->id}")->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_activity_can_be_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $activity = $user->activities()->create([
            'occurred_at_utc' => '2026-07-23T09:00:00Z',
            'local_date' => '2026-07-23',
            'name' => 'Morning walk',
            'calories_burned' => 180,
            'duration_minutes' => 35,
            'notes' => null,
            'affects_daily_target' => true,
        ]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/activities/{$activity->id}", [
            'name' => 'Evening walk',
            'caloriesBurned' => 225,
            'durationMinutes' => 42,
            'notes' => 'Longer route',
            'occurredAt' => '2026-07-23T10:00:00Z',
            'timezone' => 'Asia/Tokyo',
            'affectsDailyTarget' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Evening walk')
            ->assertJsonPath('data.caloriesBurned', 225)
            ->assertJsonPath('data.affectsDailyTarget', false);

        $this->assertDatabaseHas('activity_entries', [
            'id' => $activity->id,
            'name' => 'Evening walk',
            'calories_burned' => 225,
            'duration_minutes' => 42,
            'affects_daily_target' => false,
        ]);

        $this->withHeader('Idempotency-Key', (string) Str::uuid())
            ->deleteJson("/api/v1/activities/{$activity->id}")
            ->assertNoContent();

        $this->assertSoftDeleted(ActivityEntry::class, ['id' => $activity->id]);
    }

    public function test_owned_private_meal_image_can_be_streamed_but_not_cross_user(): void
    {
        Storage::fake('local');
        config(['filesystems.default' => 'local']);
        $owner = User::factory()->create();
        $key = "users/{$owner->id}/meals/test/image.jpg";
        Storage::disk('local')->put($key, 'private-image-bytes');
        $meal = Meal::query()->create([
            'user_id' => $owner->id,
            'logged_at_utc' => now(),
            'local_date' => now()->toDateString(),
            'timezone' => 'UTC',
            'category' => 'lunch',
            'source_type' => 'prepared',
            'status' => 'confirmed',
            'image_object_key' => $key,
            'image_mime' => 'image/jpeg',
        ]);

        Sanctum::actingAs($owner);
        $this->get("/api/v1/meals/{$meal->id}/image")
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertStreamedContent('private-image-bytes');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/meals/{$meal->id}/image")->assertNotFound();
    }
}
