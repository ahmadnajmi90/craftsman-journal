<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LabFormController;
use App\Http\Controllers\LabPageController;
use App\Http\Controllers\PostController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/posts');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:login')->name('auth.authenticate');
    Route::get('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/register', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('auth.store');
    Route::get('/forgot-password', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'emailResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/email/verify', fn () => view('auth.verify'))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return to_route('posts.index')->with('status', 'Your email address is verified.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Verification link sent.');
    })->middleware('throttle:6,1')->name('verification.send');
    Route::get('/posts/{post}/attachment', [PostController::class, 'attachment'])->name('posts.attachment');
    Route::resource('posts', PostController::class)->except(['index', 'show']);
});
Route::resource('posts', PostController::class)->only(['index', 'show']);

Route::get('/lab/hello/{name?}', function (string $name = 'Artisan') {
    return response()->json(['message' => "Hello, {$name}!"]);
})->where('name', '[A-Za-z]+')->name('lab.hello');

Route::get('/lab/about', function () {
    return response()->json([
        'app' => config('app.name'),
        'goal' => 'Build and ship a Laravel journal in fourteen lessons.',
    ]);
})->name('lab.about');

Route::get('/lab/posts', [LabPageController::class, 'index'])
    ->name('lab.posts.index');

Route::get('/lab/posts/{id}', [LabPageController::class, 'show'])
    ->whereNumber('id')
    ->name('lab.posts.show');

Route::get('/lab/posts/{id}/summary', [LabPageController::class, 'summary'])
    ->whereNumber('id')
    ->name('lab.posts.summary');

Route::get('/lab/forms', [LabFormController::class, 'create'])
    ->name('lab.forms.create');

Route::post('/lab/forms', [LabFormController::class, 'store'])
    ->name('lab.forms.store');

Route::get('/lab/database', function () {
    return response()->json([
        'connection' => config('database.default'),
        'users' => \App\Models\User::count(),
        'posts' => \App\Models\Post::count(),
        'summary_column' => \Illuminate\Support\Facades\Schema::hasColumn('posts', 'summary'),
    ]);
})->name('lab.database');

// Append to routes/web.php; fully qualified names need no new imports.
Route::get('/lab/search', function (\Illuminate\Http\Request $request) {
    $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
    $q = trim($data['q'] ?? '');
    $posts = collect([
        ['id' => 1, 'title' => 'Learning Laravel'],
        ['id' => 2, 'title' => 'Testing a journal'],
        ['id' => 3, 'title' => 'Laravel relationships'],
    ])->filter(fn ($post) => $q === '' || \Illuminate\Support\Str::contains(
        \Illuminate\Support\Str::lower($post['title']), \Illuminate\Support\Str::lower($q)
    ));

    return view('lab.search', compact('q', 'posts'));
})->name('lab.search');
