<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return file_exists(public_path('index.html')) ? response()->file(public_path('index.html')) : view('welcome');
});

Route::get('/email/verify/{id}/{hash}', function (Request $request, string $id, string $hash) {
    $user = User::query()->findOrFail($id);
    abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
    if (! $user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
    }

    return redirect('/verify-email?verified=1');
})->middleware('signed')->name('verification.verify');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return redirect('/reset-password?'.http_build_query(['token' => $token, 'email' => $request->query('email')]));
})->name('password.reset');

Route::get('/{path}', function () {
    abort_unless(file_exists(public_path('index.html')), 404);

    return response()->file(public_path('index.html'));
})->where('path', '^(?!api|sanctum|storage).*$');
