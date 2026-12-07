<?php

use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\CurriculumController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [LearningController::class, 'show'])->name('dashboard');
    Route::patch('learning/track', [LearningController::class, 'selectTrack']);
    Route::put('learning/answers/{exercise}', [LearningController::class, 'saveAnswer']);
});

Route::middleware(['auth', 'verified'])->prefix('curricula')->name('curricula.')->group(function () {
    Route::get('/', [CurriculumController::class, 'index'])->name('index');
    Route::post('/', [CurriculumController::class, 'savePlan'])->name('save');
    Route::get('/{curriculum}', [CurriculumController::class, 'show'])->whereNumber('curriculum')->name('show');
    Route::post('/{curriculum}/items', [CurriculumController::class, 'saveItem'])->whereNumber('curriculum');
    Route::post('/{curriculum}/objectives', [CurriculumController::class, 'saveObjective'])->whereNumber('curriculum');
    Route::patch('/{curriculum}/links', [CurriculumController::class, 'setLink'])->whereNumber('curriculum');
    Route::get('/{curriculum}/exercises/{exercise}', [CurriculumController::class, 'exercise'])->whereNumber('curriculum')->name('exercise');
    Route::put('/{curriculum}/exercises/{exercise}', [CurriculumController::class, 'saveAnswer'])->whereNumber('curriculum');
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
