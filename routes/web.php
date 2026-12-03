<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Public\PollPublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.polls.index'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.polls.index'))->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // Read-only routes (accessible to both admin and analyst)
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
        Route::get('/polls/deleted', [PollController::class, 'deleted'])->name('polls.deleted');
        Route::get('/polls/{poll}/links', [ShortLinkController::class, 'index'])->name('polls.links.index');
        Route::get('/polls/{poll}/responses', [ResponseController::class, 'index'])->name('polls.responses.index');
        Route::get('/polls/{poll}/responses/export', [ResponseController::class, 'export'])->name('polls.responses.export');
        Route::get('/polls/{poll}/stats', [StatisticsController::class, 'show'])->name('polls.stats.show');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

        // Mutating routes (admin only — analyst gets 403)
        Route::middleware('admin.role')->group(function () {
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/polls/create', [PollController::class, 'create'])->name('polls.create');
            Route::post('/polls', [PollController::class, 'store'])->name('polls.store');
            Route::get('/polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit');
            Route::put('/polls/{poll}', [PollController::class, 'update'])->name('polls.update');
            Route::post('/polls/{poll}/status', [PollController::class, 'changeStatus'])->name('polls.status');
            Route::post('/polls/{poll}/copy', [PollController::class, 'copy'])->name('polls.copy');
            Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');

            Route::post('/polls/{poll}/links', [ShortLinkController::class, 'store'])->name('polls.links.store');
            Route::post('/polls/{poll}/links/{link}/toggle', [ShortLinkController::class, 'toggle'])->name('polls.links.toggle');
            Route::delete('/polls/{poll}/links/{link}', [ShortLinkController::class, 'destroy'])->name('polls.links.destroy');

            Route::post('/polls/{poll}/responses/{response}/exclude', [ResponseController::class, 'toggleExclude'])
                ->name('polls.responses.exclude');

            Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
            Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
            Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'revoke'])->name('tokens.revoke');
        });
    });
});

// Public poll routes (must stay at the bottom)
Route::get('/{code}/thanks', [PollPublicController::class, 'thanks'])
    ->where('code', '[A-Za-z0-9_-]+')
    ->name('public.poll.thanks');
Route::get('/{code}', [PollPublicController::class, 'show'])
    ->where('code', '[A-Za-z0-9_-]+')
    ->name('public.poll.show');
Route::post('/{code}', [PollPublicController::class, 'submit'])
    ->where('code', '[A-Za-z0-9_-]+')
    ->name('public.poll.submit');
