<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class Idempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && Str::isUuid($key), 422, 'A valid Idempotency-Key header is required.');
        $action = $request->method().' '.$request->route()->uri();
        $requestHash = hash('sha256', implode('|', [$request->method(), $request->path(), $request->getContent(), (string) $request->input('sha256')]));
        $record = IdempotencyKey::query()->where('user_id', $request->user()->id)->where('key', $key)->where('action', $action)->first();
        if ($record) {
            abort_if($record->request_hash !== $requestHash, 409, 'This idempotency key was already used for a different request.');
            abort_if($record->response_status === null, 409, 'The original request is still processing.');

            return response()->json($record->response_body_json, $record->response_status)->header('Idempotency-Replayed', 'true');
        }
        $record = IdempotencyKey::query()->create([
            'user_id' => $request->user()->id,
            'key' => $key,
            'action' => $action,
            'request_hash' => $requestHash,
            'expires_at' => now()->addDay(),
        ]);

        try {
            $response = $next($request);
            if ($response->getStatusCode() < 500) {
                $decoded = json_decode($response->getContent(), true);
                $record->update(['response_status' => $response->getStatusCode(), 'response_body_json' => is_array($decoded) ? $decoded : []]);
            } else {
                $record->delete();
            }

            return $response;
        } catch (\Throwable $exception) {
            $record->delete();
            throw $exception;
        }
    }
}
