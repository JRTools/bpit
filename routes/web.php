<?php

use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\LearningController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [LearningController::class, 'show'])->name('dashboard');
    Route::patch('learning/track', [LearningController::class, 'selectTrack']);
    Route::put('learning/answers/{exercise}', [LearningController::class, 'saveAnswer']);
});

Route::middleware(['auth', 'verified', 'can:manage-learning-content'])
    ->prefix('admin/learning-content')
    ->name('admin.learning-content.')
    ->group(function () {
        Route::get('/', [LearningContentController::class, 'index'])->name('index');
        Route::get('/{exercise}', [LearningContentController::class, 'show'])->name('show');
        Route::patch('/{exercise}/publication', [LearningContentController::class, 'updatePublication'])->name('publication');
    });

require __DIR__.'/settings.php';
