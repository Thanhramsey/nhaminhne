<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FamilyAccountController;
use App\Http\Controllers\FamilyMemberAccountController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileMediaController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\SpaceController;
use App\Http\Middleware\RequirePasswordChange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

Route::get('v1/health', function () {
    DB::select('SELECT 1');

    return ['status' => 'ok'];
});

Route::post('v1/document-shares/view', [\App\Http\Controllers\DocumentExternalShareController::class, 'view'])
    ->middleware('throttle:60,1');

Route::prefix('v1')->middleware('web')->group(function () {
    Route::post('login', [AccountController::class, 'login'])->middleware('throttle:8,1');
    Route::post('invitations/accept', [InvitationController::class, 'accept'])->middleware(['throttle:12,1', AuthenticateSession::class, RequirePasswordChange::class]);
    Route::middleware(['auth:sanctum', AuthenticateSession::class, RequirePasswordChange::class])->group(function () {
        Route::prefix('family-administration/{family}')->where(['family' => '[1-9][0-9]*', 'user' => '[1-9][0-9]*', 'household' => '[1-9][0-9]*'])->controller(FamilyAccountController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('accounts', 'create')->middleware('throttle:10,1');
            Route::post('accounts/{user}/profile', [FamilyMemberAccountController::class, 'profile'])->middleware('throttle:6,1');
            Route::post('accounts/{user}/password', [FamilyMemberAccountController::class, 'resetPassword'])->middleware('throttle:6,1');
            Route::post('accounts/{user}/state', [FamilyMemberAccountController::class, 'state'])->middleware('throttle:6,1');
            Route::get('accounts/{user}/avatar', [FamilyMemberAccountController::class, 'avatar']);
            Route::post('assignments', 'assign')->middleware('throttle:20,1');
            Route::put('admins/{user}', 'grant')->middleware('throttle:10,1');
            Route::put('households/{household}', 'approve')->middleware('throttle:10,1');
            Route::patch('households/{household}/name', 'renameHousehold')->middleware('throttle:10,1');
        });
        require __DIR__.'/calendar.php';
        require __DIR__.'/finance.php';
        Route::get('outages/gia-lai', \App\Http\Controllers\OutageController::class)->middleware('throttle:20,1');
        Route::match(['get', 'put'], 'me/alerts', \App\Http\Controllers\PersonalAlertController::class)
            ->middleware('throttle:40,1');
        Route::get('tips/{channel}', \App\Http\Controllers\TipFeedController::class)
            ->whereIn('channel', ['life', 'tech', 'travel'])->middleware('throttle:30,1');
        Route::get('podcasts/{show}', \App\Http\Controllers\PodcastController::class)
            ->whereIn('show', ['today', 'explain', 'box', 'innovators', 'green', 'vi', 'talk', 'en', 'stories'])->middleware('throttle:30,1');
        Route::get('kids-stories/{channel}', \App\Http\Controllers\KidsStoryController::class)
            ->whereIn('channel', ['unin', 'fairytales', 'vnpodcast'])->middleware('throttle:40,1');
        Route::get('football/{league}/{view}', \App\Http\Controllers\FootballController::class)
            ->whereIn('league', ['epl', 'ucl', 'vleague'])
            ->whereIn('view', ['results', 'fixtures', 'standings'])
            ->middleware('throttle:30,1');
        Route::get('football/{league}/matches/{match}', [\App\Http\Controllers\FootballController::class, 'detail'])
            ->whereIn('league', ['epl', 'ucl', 'vleague'])
            ->where('match', '[1-9][0-9]{0,8}')->middleware('throttle:30,1');
        require __DIR__.'/activities.php';
        require __DIR__.'/posts.php';
        Route::get('market/{product}', \App\Http\Controllers\MarketController::class)
            ->whereIn('product', ['gold', 'coffee', 'fuel'])->middleware('throttle:40,1');
        require __DIR__.'/tools.php';
        require __DIR__.'/kitchen.php';
        require __DIR__.'/items.php';
        require __DIR__.'/contacts.php';
        require __DIR__.'/trips.php';
        require __DIR__.'/countdowns.php';
        Route::match(['get', 'post'], 'documents/{scope}/{space}', \App\Http\Controllers\DocumentDeadlineController::class)->whereNumber('space')->middleware('throttle:60,1');
        Route::match(['put', 'delete'], 'documents/{scope}/{space}/{id}', \App\Http\Controllers\DocumentDeadlineController::class)->whereNumber(['space', 'id'])->middleware('throttle:20,1');
        Route::get('documents/{scope}/{space}/{id}/files/{file}', \App\Http\Controllers\DocumentFileController::class)->whereNumber(['space', 'id', 'file'])->middleware('throttle:60,1');
        Route::match(['get', 'post'], 'documents/{scope}/{space}/{id}/files/{file}/shares', [\App\Http\Controllers\DocumentExternalShareController::class, 'manage'])->whereNumber(['space', 'id', 'file'])->middleware('throttle:30,1');
        Route::delete('documents/{scope}/{space}/{id}/files/{file}/shares/{share}', [\App\Http\Controllers\DocumentExternalShareController::class, 'manage'])->whereNumber(['space', 'id', 'file', 'share'])->middleware('throttle:30,1');
        require __DIR__.'/savings.php';
        require __DIR__.'/debts.php';
        require __DIR__.'/children.php';
        require __DIR__.'/installments.php';
        require __DIR__.'/comics.php';
        require __DIR__.'/epub-library.php';
        Route::post('calendar/{scope}/{space}/notifications', [InboxController::class, 'sync'])->whereNumber('space');
        Route::put('calendar/{scope}/{space}/notifications/{item}', [InboxController::class, 'read'])->whereNumber(['space', 'item']);
        Route::get('push-subscriptions', [PushController::class, 'index']);
        Route::get('child-notifications', [\App\Http\Controllers\ChildNoticeController::class, 'index']);
        Route::get('child-notifications/{id}', [\App\Http\Controllers\ChildNoticeController::class, 'show'])->whereNumber('id');
        Route::put('child-notifications/{id}', [\App\Http\Controllers\ChildNoticeController::class, 'read'])->whereNumber('id')->middleware('throttle:60,1');
        Route::post('push-subscriptions', [PushController::class, 'store'])->middleware('throttle:10,1');
        Route::post('push-subscriptions/test', [PushController::class, 'test'])->middleware('throttle:3,1');
        Route::delete('push-subscriptions', [PushController::class, 'destroy']);
        Route::get('me', [AccountController::class, 'me']);
        Route::match(['get', 'put'], 'me/lunar-reminders', \App\Http\Controllers\LunarReminderController::class)->middleware('throttle:30,1');
        Route::get('me/avatar', [ProfileMediaController::class, 'avatar']);
        Route::match(['get', 'post', 'delete'], 'me/payment-qr', [\App\Http\Controllers\PaymentQrController::class, 'index'])->middleware('throttle:20,1');
        Route::get('me/payment-qr/image', [\App\Http\Controllers\PaymentQrController::class, 'image'])->middleware('throttle:60,1');
        Route::post('me/avatar', [ProfileMediaController::class, 'avatar'])->middleware('throttle:10,1');
        Route::delete('me/avatar', [ProfileMediaController::class, 'avatar'])->middleware('throttle:10,1');
        Route::get('profile-avatars/{user}', [ProfileMediaController::class, 'avatar'])->whereNumber('user');
        Route::get('me/profile-sharing', [ProfileMediaController::class, 'sharing']);
        Route::put('me/profile-sharing', [ProfileMediaController::class, 'sharing'])->middleware('throttle:10,1');
        Route::post('logout', [AccountController::class, 'logout']);
        Route::put('me/profile', [AccountController::class, 'profile'])->middleware('throttle:6,1');
        Route::put('me/password', [AccountController::class, 'password'])->middleware('throttle:6,1');
        Route::put('me/calendar-basis', [AccountController::class, 'calendarBasis']);
        Route::put('me/appearance', [AccountController::class, 'appearance'])->middleware('throttle:20,1');
        Route::put('me/space', [AccountController::class, 'select']);
        Route::prefix('spaces/{type}')->where(['id' => '[1-9][0-9]*', 'user' => '[1-9][0-9]*', 'invite' => '[1-9][0-9]*'])->group(function () {
            Route::post('/', [SpaceController::class, 'create']);
            Route::get('{id}', [SpaceController::class, 'show']);
            Route::patch('{id}/name', [SpaceController::class, 'rename'])->middleware('throttle:10,1');
            Route::match(['patch', 'delete'], '{id}/members/{user}', [SpaceController::class, 'change']);
            Route::post('{id}/invitations', [InvitationController::class, 'create']);
            Route::delete('{id}/invitations/{invite}', [InvitationController::class, 'revoke']);
        });
    });
});
