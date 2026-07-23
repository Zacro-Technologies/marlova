<?php

namespace App\Providers;

use App\Services\Ai\DemoMealAnalysisProvider;
use App\Services\Ai\GeminiMealAnalysisProvider;
use App\Services\Ai\MealAnalysisProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MealAnalysisProvider::class, function ($app): MealAnalysisProvider {
            return config('services.gemini.driver') === 'gemini'
                ? $app->make(GeminiMealAnalysisProvider::class)
                : $app->make(DemoMealAnalysisProvider::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceRootUrl((string) config('app.url'));
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        RateLimiter::for('identity', fn (Request $request) => [Limit::perMinute(10)->by($request->ip()), Limit::perHour(20)->by(mb_strtolower((string) $request->input('email')))]);
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(12)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('analysis', fn (Request $request) => [Limit::perHour(20)->by($request->user()->id), Limit::perDay(60)->by($request->user()->id)]);
        RateLimiter::for('refinement', function (Request $request): array {
            $meal = $request->route('meal');
            $mealKey = is_object($meal) && isset($meal->id) ? (string) $meal->id : (string) $meal;

            return [
                Limit::perHour(12)->by($request->user()->id),
                Limit::perMinute(4)->by($mealKey ?: $request->user()->id),
            ];
        });
    }
}
