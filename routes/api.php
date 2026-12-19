<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BulkQuestionController;
use App\Http\Controllers\Api\ResearchApiController;
use App\Http\Middleware\ApiSecureToken;

Route::middleware([ApiSecureToken::class, 'throttle:60,1'])->group(function () {
    Route::post('/upload-questions', [BulkQuestionController::class, 'store']);
});

// Public app-update check. Always reachable so outdated installs can learn they must update.
Route::get('/app-update', [\App\Http\Controllers\Api\AppUpdateController::class, 'show'])
    ->middleware('throttle:60,1');
Route::get('/v1/app-update', [\App\Http\Controllers\Api\AppUpdateController::class, 'show'])
    ->middleware('throttle:60,1');

// Public token issuance
Route::post('/token', [ResearchApiController::class, 'token'])->middleware('throttle:10,1');

// Public read endpoints
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/research', [ResearchApiController::class, 'index']);
    Route::get('/duas', [\App\Http\Controllers\DuaController::class, 'apiIndex']);
    Route::get('/duas/{id}', [\App\Http\Controllers\DuaController::class, 'apiShow']);
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationApiController::class, 'index']);
    Route::get('/research-contributions', [\App\Http\Controllers\QuranResearchContributionController::class, 'apiIndex']);
    Route::get('/categories', [\App\Http\Controllers\CategoryController::class, 'apiIndex']);
});

// Public write endpoints with throttle (no account mutation)
Route::post('/device-token', [\App\Http\Controllers\Api\NotificationApiController::class, 'registerToken'])
    ->middleware('throttle:30,1');
Route::post('/kids/player', [\App\Http\Controllers\KidsGameController::class, 'storePlayer'])
    ->middleware('throttle:30,1');
Route::post('/kids/score', [\App\Http\Controllers\KidsGameController::class, 'storeScore'])
    ->middleware('throttle:30,1');
Route::get('/kids/leaderboard', [\App\Http\Controllers\KidsGameController::class, 'leaderboardJson'])
    ->middleware('throttle:60,1');
Route::get('/kids-of-fajr', [\App\Http\Controllers\KidsFajrController::class, 'apiWall'])
    ->middleware('throttle:60,1');

Route::post('/app-feedback', [\App\Http\Controllers\AppFeedbackController::class, 'store'])
    ->middleware('throttle:10,1');
Route::post('/v1/app-feedback', [\App\Http\Controllers\AppFeedbackController::class, 'store'])
    ->middleware('throttle:10,1');
Route::post('/donate/notify', [\App\Http\Controllers\DonationController::class, 'storeNotification'])
    ->middleware('throttle:10,1');
Route::post('/v1/donate/notify', [\App\Http\Controllers\DonationController::class, 'storeNotification'])
    ->middleware('throttle:10,1');

// Authenticated write endpoints
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/duas', [\App\Http\Controllers\DuaController::class, 'apiStore']);
    Route::post('/categories', [\App\Http\Controllers\CategoryController::class, 'apiStore']);
    Route::post('/research-contributions', [\App\Http\Controllers\QuranResearchContributionController::class, 'apiStore']);
    Route::post('/research', [ResearchApiController::class, 'store']);
    Route::post('/research-contributions/{id}/review', [\App\Http\Controllers\QuranResearchContributionController::class, 'apiReview']);
    Route::post('/research-contributions/{id}/approve', [\App\Http\Controllers\QuranResearchContributionController::class, 'apiApprove']);

    Route::get('/kids-of-fajr/mine', [\App\Http\Controllers\KidsFajrController::class, 'apiMine']);
    Route::get('/kids-of-fajr/family', [\App\Http\Controllers\KidsFajrController::class, 'apiFamily']);
    Route::post('/kids-of-fajr', [\App\Http\Controllers\KidsFajrController::class, 'apiStore'])->middleware('throttle:20,1');
    Route::post('/kids-of-fajr/{post}/review', [\App\Http\Controllers\KidsFajrController::class, 'review'])->whereNumber('post');
});

Route::prefix('v2')->middleware('throttle:60,1')->group(function () {
    Route::post('/circles/child-login', [\App\Http\Controllers\Api\V2\CircleController::class, 'childLogin'])->middleware('throttle:10,1');

    Route::get('/books', [\App\Http\Controllers\Api\V2\BookController::class, 'index']);
    Route::get('/books/{book}', [\App\Http\Controllers\Api\V2\BookController::class, 'show'])->whereNumber('book');
    Route::get('/lectures', [\App\Http\Controllers\Api\V2\LectureController::class, 'index']);
    Route::get('/lectures/{lecture}', [\App\Http\Controllers\Api\V2\LectureController::class, 'show'])->whereNumber('lecture');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/circles', [\App\Http\Controllers\Api\V2\CircleController::class, 'index']);
        Route::post('/circles', [\App\Http\Controllers\Api\V2\CircleController::class, 'store']);
        Route::post('/circles/join', [\App\Http\Controllers\Api\V2\CircleController::class, 'join']);
        Route::get('/circles/{circle}', [\App\Http\Controllers\Api\V2\CircleController::class, 'show']);
        Route::delete('/circles/{circle}', [\App\Http\Controllers\Api\V2\CircleController::class, 'destroy']);
        Route::delete('/circles/{circle}/membership', [\App\Http\Controllers\Api\V2\CircleController::class, 'leave']);
        Route::delete('/circles/{circle}/members/{member}', [\App\Http\Controllers\Api\V2\CircleController::class, 'removeMember']);
        Route::post('/circles/{circle}/children', [\App\Http\Controllers\Api\V2\CircleController::class, 'addChild']);
        Route::post('/circles/{circle}/children/{child}/play', [\App\Http\Controllers\Api\V2\CircleController::class, 'play']);
        Route::post('/circles/exit-kids', [\App\Http\Controllers\Api\V2\CircleController::class, 'exitKids']);
        Route::post('/circles/children/{child}/pin', [\App\Http\Controllers\Api\V2\CircleController::class, 'resetPin']);

        Route::post('/books', [\App\Http\Controllers\Api\V2\BookController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/books/completed', [\App\Http\Controllers\Api\V2\BookController::class, 'completed']);
        Route::post('/books/{book}/join', [\App\Http\Controllers\Api\V2\BookController::class, 'join']);
        Route::post('/books/{book}/goal', [\App\Http\Controllers\Api\V2\BookController::class, 'goal']);
        Route::post('/books/{book}/already-read', [\App\Http\Controllers\Api\V2\BookController::class, 'alreadyRead']);
        Route::delete('/books/{book}/membership', [\App\Http\Controllers\Api\V2\BookController::class, 'leave']);
        Route::post('/books/{book}/progress', [\App\Http\Controllers\Api\V2\BookController::class, 'progress']);
        Route::post('/books/{book}/bookmarks', [\App\Http\Controllers\Api\V2\BookController::class, 'bookmark']);
        Route::post('/books/{book}/review', [\App\Http\Controllers\Api\V2\BookController::class, 'review']);
        Route::get('/books/{book}/notes', [\App\Http\Controllers\Api\V2\BookController::class, 'notes']);
        Route::post('/books/{book}/notes', [\App\Http\Controllers\Api\V2\BookController::class, 'storeNote'])->middleware('throttle:20,1');
        Route::post('/books/{book}/notes/{note}/report', [\App\Http\Controllers\Api\V2\BookController::class, 'reportNote'])->middleware('throttle:20,1');
        Route::post('/books/{book}/report-url', [\App\Http\Controllers\Api\V2\BookController::class, 'reportUrl'])->middleware('throttle:10,1');
        Route::get('/books/{book}/file', [\App\Http\Controllers\Api\V2\BookController::class, 'file']);
    });
});
