<?php

use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarReminderSettingsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\ChristmasLotteryController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FamilyPearlController;
use App\Http\Controllers\NamedaysController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SpecialDayController;
use App\Http\Controllers\SurnamedaysController;
use App\Http\Controllers\SiteUpdateController;
use App\Http\Controllers\SiteThemeController;
use App\Http\Controllers\UserStatusController;
use App\Http\Middleware\EnsureUserIsApproved;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,60');
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,60');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,60');
Route::middleware('auth:sanctum')->post('/logout-all', [AuthenticatedSessionController::class, 'destroyAll']);
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:6,1')
    ->name('verification.send');
Route::middleware('auth:sanctum')->post('/logout', [AuthenticatedSessionController::class, 'destroy']);
Route::get('/site-theme', SiteThemeController::class)->middleware('throttle:60,1');

Route::middleware(['auth:sanctum', 'verified', EnsureUserIsApproved::class])->group(function () {
    Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:3,10');
    Route::put('/user/password', [PasswordResetController::class, 'updatePassword'])->middleware('throttle:5,60');

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::patch('/user/calendar-reminders', [CalendarReminderSettingsController::class, 'update']);

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy']);

    // AUTH routes

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/avatar', [ProfileController::class, 'showAvatar']);
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1');
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:10,1');
    Route::get('/users/{user}/avatar', [ProfileController::class, 'showUserAvatar']);
    Route::get('/users/{user}/cover', [ProfileController::class, 'showUserCover']);

    // Calendar days, namedays, surnames, special days routes
    Route::get('/calendar/month', [CalendarController::class, 'month']);
    Route::get('/namedays', [NamedaysController::class, 'index']);
    Route::get('/surnames', [SurnamedaysController::class, 'index']);
    Route::get('/site-updates', [SiteUpdateController::class, 'index']);

    Route::get('/special-days', [SpecialDayController::class, 'index']);
    Route::post('/special-days', [SpecialDayController::class, 'store']);
    Route::get('/user/special-days', [SpecialDayController::class, 'userSpecialDays']);
    Route::put('/special-days/{specialDay}', [SpecialDayController::class, 'update']);
    Route::delete('/special-days/{specialDay}', [SpecialDayController::class, 'destroy']);

    // User routes
    Route::get('/users', [UserStatusController::class, 'getUsers']);
    Route::get('/users/status', [UserStatusController::class, 'index']);

    // Family chat routes
    Route::get('/chat-messages', [ChatMessageController::class, 'index']);
    Route::post('/chat-messages', [ChatMessageController::class, 'store']);
    Route::get('/chat-messages/{message}/photo', [ChatMessageController::class, 'photo']);

    // Album routes
    Route::get('/albums', [AlbumController::class, 'index']);
    Route::post('/albums', [AlbumController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/albums/{album}', [AlbumController::class, 'show']);
    Route::get('/albums/{album}/photos/{photo}/file', [AlbumController::class, 'photo']);
    Route::put('/albums/{album}', [AlbumController::class, 'update']);
    Route::post('/albums/{album}/photos', [AlbumController::class, 'addPhoto'])->middleware('throttle:60,1');
    Route::put('/albums/{album}/photos/{photo}', [AlbumController::class, 'updatePhoto']);
    Route::post('/albums/{album}/photos/{photo}/react', [AlbumController::class, 'reactToPhoto']);
    Route::delete('/albums/{album}/photos/{photo}/react', [AlbumController::class, 'removeReaction']);
    Route::delete('/albums/{album}/photos/{photo}', [AlbumController::class, 'destroyPhoto']);
    Route::delete('/albums/{album}', [AlbumController::class, 'destroy']);

    // Christmas lottery routes
    Route::get('/christmas-lottery', [ChristmasLotteryController::class, 'index']);

    // Family pearls
    Route::get('/family-pearls/options', [FamilyPearlController::class, 'options']);
    Route::get('/family-pearls', [FamilyPearlController::class, 'index']);
    Route::post('/family-pearls', [FamilyPearlController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/family-pearls/media/{media}/file', [FamilyPearlController::class, 'media']);
    Route::post('/family-pearls/{pearl}/react', [FamilyPearlController::class, 'react']);
    Route::delete('/family-pearls/{pearl}/react', [FamilyPearlController::class, 'removeReaction']);
    Route::get('/family-pearls/{pearl}', [FamilyPearlController::class, 'show']);
});
