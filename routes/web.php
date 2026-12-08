<?php

use App\Http\Controllers\Admin\LearningContentController;
use App\Http\Controllers\Admin\ExerciseEditorController;
use App\Http\Controllers\Admin\SiteEditorController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\LearningPathController;
use App\Http\Controllers\RequiredPasswordChangeController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\CurriculumController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SitePageController::class, 'home'])->name('home');
Route::get('/info/{slug}', [SitePageController::class, 'show'])->name('site.show');

Route::middleware('auth')->prefix('change-required-password')->name('password.change-required.')->group(function () {
    Route::get('/', [RequiredPasswordChangeController::class, 'show'])->name('show');
    Route::put('/', [RequiredPasswordChangeController::class, 'update'])->middleware('throttle:6,1')->name('update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('learn', LearningPathController::class)->name('learn');
    Route::put('learn/answers/{curriculum}/{exercise}', [CurriculumController::class, 'saveAnswer'])
        ->whereNumber('curriculum')->name('learn.answers');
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
        Route::get('/create', [ExerciseEditorController::class, 'create'])->name('create');
        Route::post('/', [ExerciseEditorController::class, 'store'])->name('store');
        Route::get('/objectives/search', [ExerciseEditorController::class, 'search'])->name('objectives.search');
        Route::get('/{exercise}/edit', [ExerciseEditorController::class, 'edit'])->name('edit');
        Route::put('/{exercise}', [ExerciseEditorController::class, 'update'])->name('update');
        Route::get('/{exercise}', [LearningContentController::class, 'show'])->name('show');
        Route::patch('/{exercise}/publication', [LearningContentController::class, 'updatePublication'])->name('publication');
    });

Route::middleware(['auth', 'verified', 'can:manage-learning-content'])
    ->prefix('admin/site-pages')->name('admin.site-pages.')->group(function () {
        Route::get('/', [SiteEditorController::class, 'index'])->name('index');
        Route::get('/create', [SiteEditorController::class, 'create'])->name('create');
        Route::post('/', [SiteEditorController::class, 'store'])->name('store');
        Route::get('/trainer', [SiteEditorController::class, 'trainer']);
        Route::patch('/trainer', [SiteEditorController::class, 'trainer']);
        Route::get('/{page}/edit', [SiteEditorController::class, 'edit'])->name('edit');
        Route::put('/{page}', [SiteEditorController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'verified', 'can:manage-learning-content'])
    ->prefix('admin/users')->name('admin.users.')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('index');
        Route::get('/create', [UsersController::class, 'create'])->name('create');
        Route::post('/', [UsersController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UsersController::class, 'edit'])->whereNumber('user')->name('edit');
        Route::patch('/{user}', [UsersController::class, 'update'])->whereNumber('user')->name('update');
        Route::put('/{user}/temporary-password', [UsersController::class, 'setTemporaryPassword'])->whereNumber('user');
        Route::post('/{user}/password-link', [UsersController::class, 'sendPasswordLink'])->whereNumber('user');
    });

require __DIR__.'/settings.php';
