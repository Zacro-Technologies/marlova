<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->foreignUlid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->date('date_of_birth');
            $table->string('sex_for_energy_calculation');
            $table->decimal('height_cm', 6, 2);
            $table->decimal('weight_kg', 7, 2);
            $table->string('activity_level');
            $table->string('preferred_units');
            $table->unsignedSmallInteger('hand_length_mm')->nullable();
            $table->unsignedSmallInteger('palm_width_mm')->nullable();
            $table->boolean('hand_setup_skipped')->default(false);
            $table->string('timezone', 64);
            $table->timestamps();
        });

        Schema::create('nutrition_goals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->date('effective_from');
            $table->unsignedInteger('base_calories');
            $table->decimal('protein_g', 7, 2)->nullable();
            $table->decimal('carbohydrates_g', 7, 2)->nullable();
            $table->decimal('fat_g', 7, 2)->nullable();
            $table->string('source');
            $table->string('formula_version');
            $table->json('calculation_inputs_json')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'effective_from']);
        });

        Schema::create('meals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('logged_at_utc');
            $table->date('local_date');
            $table->string('timezone', 64);
            $table->string('category');
            $table->string('source_type');
            $table->string('status')->default('draft');
            $table->string('image_object_key')->nullable();
            $table->string('image_sha256', 64)->nullable();
            $table->unsignedInteger('image_byte_size')->nullable();
            $table->unsignedSmallInteger('image_width')->nullable();
            $table->unsignedSmallInteger('image_height')->nullable();
            $table->string('image_mime', 50)->nullable();
            $table->text('user_description')->nullable();
            $table->text('current_description')->nullable();
            $table->string('product_name')->nullable();
            $table->string('product_brand')->nullable();
            $table->string('product_variant')->nullable();
            $table->string('package_size')->nullable();
            $table->ulid('confirmed_analysis_version_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'local_date', 'logged_at_utc']);
            $table->index(['user_id', 'source_type', 'local_date']);
        });

        Schema::create('meal_analysis_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('meal_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('type');
            $table->string('model');
            $table->string('prompt_version');
            $table->unsignedSmallInteger('schema_version');
            $table->json('input_snapshot_json');
            $table->text('description');
            $table->unsignedInteger('calories');
            $table->decimal('protein_g', 7, 2);
            $table->decimal('carbohydrates_g', 7, 2);
            $table->decimal('fat_g', 7, 2);
            $table->unsignedInteger('calories_min');
            $table->unsignedInteger('calories_max');
            $table->string('confidence');
            $table->json('confidence_reasons_json');
            $table->json('assumptions_json');
            $table->json('clarification_question_json')->nullable();
            $table->json('validated_response_json');
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->decimal('estimated_cost', 12, 6)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();
            $table->unique(['meal_id', 'version_number']);
        });

        Schema::table('meals', function (Blueprint $table) {
            $table->foreign('confirmed_analysis_version_id')->references('id')->on('meal_analysis_versions')->nullOnDelete();
        });

        Schema::create('meal_components', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('analysis_version_id')->constrained('meal_analysis_versions')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('quantity_value', 10, 3)->nullable();
            $table->string('quantity_unit')->nullable();
            $table->decimal('estimated_grams', 10, 2)->nullable();
            $table->string('preparation')->nullable();
            $table->unsignedInteger('calories');
            $table->decimal('protein_g', 7, 2);
            $table->decimal('carbohydrates_g', 7, 2);
            $table->decimal('fat_g', 7, 2);
            $table->string('source_type');
            $table->string('confidence');
            $table->timestamps();
        });

        Schema::create('product_matches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('analysis_version_id')->constrained('meal_analysis_versions')->cascadeOnDelete();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('variant')->nullable();
            $table->string('package_size')->nullable();
            $table->string('serving_size')->nullable();
            $table->string('match_confidence');
            $table->unsignedSmallInteger('rank');
            $table->boolean('confirmed_by_user')->default(false);
            $table->timestamp('retrieved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_sources', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_match_id')->constrained()->cascadeOnDelete();
            $table->string('source_type');
            $table->string('title');
            $table->string('publisher');
            $table->text('source_reference')->nullable();
            $table->json('nutrition_json')->nullable();
            $table->timestamp('retrieved_at');
            $table->timestamp('retention_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->timestampTz('occurred_at_utc');
            $table->date('local_date');
            $table->string('name');
            $table->decimal('calories_burned', 8, 2);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('affects_daily_target')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'local_date']);
        });

        Schema::create('analysis_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('meal_id')->constrained()->cascadeOnDelete();
            $table->uuid('idempotency_key');
            $table->string('status')->default('pending');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('retry_after')->nullable();
            $table->string('failure_code')->nullable();
            $table->text('failure_message')->nullable();
            $table->json('provider_metadata_json')->nullable();
            $table->timestamps();
            $table->unique(['meal_id', 'idempotency_key']);
            $table->index(['meal_id', 'status']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('key');
            $table->string('action');
            $table->string('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_body_json')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['user_id', 'key', 'action']);
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('actor_user_id')->nullable()->index();
            $table->string('event_type');
            $table->string('resource_type')->nullable();
            $table->ulid('resource_id')->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamp('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::table('meals', function (Blueprint $table) {
            $table->dropForeign(['confirmed_analysis_version_id']);
        });
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('analysis_jobs');
        Schema::dropIfExists('activity_entries');
        Schema::dropIfExists('product_sources');
        Schema::dropIfExists('product_matches');
        Schema::dropIfExists('meal_components');
        Schema::dropIfExists('meal_analysis_versions');
        Schema::dropIfExists('meals');
        Schema::dropIfExists('nutrition_goals');
        Schema::dropIfExists('user_profiles');
    }
};
