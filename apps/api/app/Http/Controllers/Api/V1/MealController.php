<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DeleteMeal;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateMealRequest;
use App\Http\Resources\MealResource;
use App\Models\Meal;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MealController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Meal::class);
        $query = $request->user()->meals()->where('status', 'confirmed')->with('confirmedAnalysis.components')->latest('logged_at_utc');
        $request->whenFilled('category', fn ($value) => $query->where('category', $value));
        $request->whenFilled('sourceType', fn ($value) => $query->where('source_type', $value));
        $request->whenFilled('from', fn ($value) => $query->whereDate('local_date', '>=', $value));
        $request->whenFilled('to', fn ($value) => $query->whereDate('local_date', '<=', $value));

        return MealResource::collection($query->cursorPaginate(20));
    }

    public function store(CreateMealRequest $request): MealResource
    {
        $this->authorize('create', Meal::class);
        $data = $request->validated();
        $loggedAt = CarbonImmutable::parse($data['loggedAt']);
        $meal = $request->user()->meals()->create([
            'logged_at_utc' => $loggedAt->utc(),
            'local_date' => $loggedAt->setTimezone($data['timezone'])->toDateString(),
            'timezone' => $data['timezone'],
            'category' => $data['category'],
            'source_type' => $data['sourceType'],
            'status' => 'draft',
            'user_description' => $data['userDescription'] ?? null,
            'product_name' => data_get($data, 'product.name'),
            'product_brand' => data_get($data, 'product.brand'),
            'product_variant' => data_get($data, 'product.variant'),
            'package_size' => data_get($data, 'product.packageSize'),
        ]);

        return new MealResource($meal);
    }

    public function show(Meal $meal): MealResource
    {
        $this->authorize('view', $meal);

        return new MealResource($meal->load('analyses.components', 'analyses.productMatches.sources', 'confirmedAnalysis.components'));
    }

    public function update(Request $request, Meal $meal): MealResource
    {
        $this->authorize('update', $meal);
        $data = $request->validate(['category' => ['required', Rule::in(['breakfast', 'lunch', 'dinner', 'snack'])]]);
        $meal->update(['category' => $data['category']]);

        return new MealResource($meal->load('confirmedAnalysis.components'));
    }

    public function uploadImage(Request $request, Meal $meal): MealResource
    {
        $this->authorize('update', $meal);
        $data = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 'sha256' => ['required', 'regex:/^[a-f0-9]{64}$/']]);
        $image = $data['image'];
        [$width, $height] = getimagesize($image->getRealPath()) ?: [0, 0];
        abort_if($width < 1 || $height < 1 || max($width, $height) > 2000, 422, 'The processed image dimensions are invalid.');
        $extension = $image->getMimeType() === 'image/webp' ? 'webp' : 'jpg';
        $key = "users/{$request->user()->id}/meals/{$meal->id}/".(string) Str::ulid().".{$extension}";
        Storage::disk(config('filesystems.default'))->put($key, $image->getContent(), ['visibility' => 'private']);
        if ($meal->image_object_key) {
            Storage::disk(config('filesystems.default'))->delete($meal->image_object_key);
        }
        $meal->update(['image_object_key' => $key, 'image_sha256' => $data['sha256'], 'image_byte_size' => $image->getSize(), 'image_width' => $width, 'image_height' => $height, 'image_mime' => $image->getMimeType(), 'status' => 'uploaded']);

        return new MealResource($meal);
    }

    public function showImage(Meal $meal): StreamedResponse
    {
        $this->authorize('view', $meal);
        abort_unless($meal->image_object_key && Storage::disk(config('filesystems.default'))->exists($meal->image_object_key), 404);
        $stream = Storage::disk(config('filesystems.default'))->readStream($meal->image_object_key);
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $meal->image_mime ?: 'image/jpeg',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Meal $meal, DeleteMeal $action): JsonResponse
    {
        $this->authorize('delete', $meal);
        $action->execute($meal);

        return response()->json(status: 202);
    }

    public function destroyImage(Meal $meal): JsonResponse
    {
        $this->authorize('update', $meal);
        if ($meal->image_object_key) {
            Storage::disk(config('filesystems.default'))->delete($meal->image_object_key);
        }
        $meal->update(['image_object_key' => null, 'image_sha256' => null, 'image_byte_size' => null, 'image_width' => null, 'image_height' => null, 'image_mime' => null]);

        return response()->json(status: 202);
    }
}
