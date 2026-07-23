<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::query()->create([
            'email' => mb_strtolower($request->string('email')->toString()),
            'email_verified_at' => config('auth.auto_verify_emails') ? now() : null,
            'password' => $request->string('password')->toString(),
            'status' => 'active',
            'onboarding_step' => 'profile',
        ]);
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json($this->account($user), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        if (! Auth::attempt($request->safe()->only(['email', 'password']), true)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are invalid.']]);
        }
        $request->session()->regenerate();

        return response()->json($this->account($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(status: 204);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->account($request->user()));
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email:rfc']]);
        Password::sendResetLink($request->only('email'));

        return response()->json(status: 202);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:10', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required', 'string'],
        ]);
        $status = Password::reset([
            'email' => $data['email'],
            'token' => $data['token'],
            'password' => $data['password'],
            'password_confirmation' => $data['passwordConfirmation'],
        ], function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(status: 204);
    }

    /** @return array<string, mixed> */
    private function account(User $user): array
    {
        return ['id' => $user->id, 'email' => $user->email, 'emailVerified' => $user->hasVerifiedEmail(), 'onboardingStep' => $user->onboarding_step, 'status' => $user->status];
    }
}
