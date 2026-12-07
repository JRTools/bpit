<?php

use App\Http\Controllers\LearningController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [LearningController::class, 'show'])->name('dashboard');
    Route::patch('learning/track', [LearningController::class, 'selectTrack']);
    Route::put('learning/answers/{exercise}', [LearningController::class, 'saveAnswer']);
});

require __DIR__.'/settings.php';
