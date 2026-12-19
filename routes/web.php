<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordLinkController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ClanSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FundCategoryController;
use App\Http\Controllers\FundController;
use App\Http\Controllers\FundReportController;
use App\Http\Controllers\FundTransactionController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MemberAvatarController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberImportController;
use App\Http\Controllers\MemberRelationController;
use App\Http\Controllers\MemberSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileAvatarController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TreeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Công khai: chỉ đăng nhập, quên mật khẩu, nhận lời mời.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['signed', 'throttle:10,1'])->group(function () {
    Route::get('/password-link/{user}/{stamp}', [PasswordLinkController::class, 'show'])->name('password.link');
    Route::post('/password-link/{user}/{stamp}', [PasswordLinkController::class, 'update']);
});

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->middleware('throttle:20,1')->name('invitations.show');
Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitations.accept');

// Riêng tư mặc định: mọi thứ còn lại yêu cầu đăng nhập.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Phải đứng trước resource để search không bị hiểu là {member}.
    Route::get('/members/import', [MemberImportController::class, 'create'])->name('members.import');
    Route::get('/members/import/template', [MemberImportController::class, 'template'])->name('members.import.template');
    Route::post('/members/import/preview', [MemberImportController::class, 'preview'])->middleware('throttle:10,1')->name('members.import.preview');
    Route::post('/members/import', [MemberImportController::class, 'store'])->middleware('throttle:10,1')->name('members.import.store');
    Route::get('/members/search', MemberSearchController::class)->middleware('throttle:60,1')->name('members.search');
    Route::resource('members', MemberController::class);
    Route::get('/members/{member}/avatar', MemberAvatarController::class)->name('members.avatar');
    Route::get('/members/{member}/history', [MemberController::class, 'history'])->name('members.history');
    Route::post('/members/{member}/link-user', [MemberController::class, 'link'])->name('members.link');
    Route::delete('/members/{member}/link-user', [MemberController::class, 'unlink'])->name('members.unlink');

    Route::get('/events/calendar', [EventController::class, 'calendar'])->name('events.calendar');
    Route::resource('events', EventController::class);
    Route::post('/events/{event}/register', [EventController::class, 'register'])->middleware('throttle:30,1')->name('events.register');
    Route::delete('/events/{event}/register', [EventController::class, 'unregister'])->name('events.unregister');

    Route::get('/library/{item}/file', [LibraryController::class, 'file'])->name('library.file');
    Route::get('/library/{item}/download', [LibraryController::class, 'download'])->middleware('throttle:60,1')->name('library.download');
    Route::resource('library', LibraryController::class)->parameters(['library' => 'item'])->names('library');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read')->whereUuid('notification');
    Route::post('/posts/read-all', [PostController::class, 'readAll'])->name('posts.read-all');
    Route::post('/posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::post('/posts/{post}/unpublish', [PostController::class, 'unpublish'])->name('posts.unpublish');
    Route::resource('posts', PostController::class)->names('posts');

    Route::get('/fund', [FundController::class, 'index'])->name('fund.index');
    Route::put('/fund/settings', [FundController::class, 'updateSettings'])->name('fund.settings');
    Route::get('/fund/reports', [FundReportController::class, 'index'])->name('fund.reports');
    Route::get('/fund/categories', [FundCategoryController::class, 'index'])->name('fund.categories.index');
    Route::post('/fund/categories', [FundCategoryController::class, 'store'])->name('fund.categories.store');
    Route::put('/fund/categories/{category}', [FundCategoryController::class, 'update'])->name('fund.categories.update');
    Route::delete('/fund/categories/{category}', [FundCategoryController::class, 'destroy'])->name('fund.categories.destroy');
    Route::get('/fund/reports/export', [FundReportController::class, 'export'])->middleware('throttle:10,1')->name('fund.reports.export');
    Route::resource('fund/transactions', FundTransactionController::class)->parameters(['transactions' => 'transaction'])->names('fund.transactions');
    Route::post('/fund/transactions/{transaction}/confirm', [FundTransactionController::class, 'confirm'])->middleware('throttle:30,1')->name('fund.transactions.confirm');
    Route::post('/fund/transactions/{transaction}/reverse', [FundTransactionController::class, 'reverse'])->name('fund.transactions.reverse');

    Route::get('/tree', [TreeController::class, 'index'])->name('tree.index');
    Route::get('/tree/data', [TreeController::class, 'data'])->middleware('throttle:120,1')->name('tree.data');
    Route::get('/tree/search', MemberSearchController::class)->middleware('throttle:60,1')->name('tree.search');

    // Quan hệ gia đình (chỉ quản trị)
    Route::post('/members/{member}/spouses', [MemberRelationController::class, 'addSpouse'])->name('relations.spouse');
    Route::post('/members/{member}/parents', [MemberRelationController::class, 'addParents'])->name('relations.parents');
    Route::post('/families/{family}/children', [MemberRelationController::class, 'addChild'])->name('relations.child');
    Route::put('/families/{family}', [MemberRelationController::class, 'updateFamily'])->name('families.update');
    Route::delete('/families/{family}', [MemberRelationController::class, 'destroyFamily'])->name('families.destroy');
    Route::delete('/families/{family}/children/{child}', [MemberRelationController::class, 'removeChild'])->withTrashed()->name('relations.child.remove');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/avatar', [ProfileAvatarController::class, 'show'])->name('profile.avatar');
    Route::put('/profile/avatar', [ProfileAvatarController::class, 'update'])->middleware('throttle:10,1')->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileAvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('can:user.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/invite', [UserController::class, 'invite'])->name('users.invite');
        Route::post('/users/{user}/password-link', [UserController::class, 'passwordLink'])->name('users.password-link');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/disable', [UserController::class, 'disable'])->name('users.disable');
        Route::post('/users/{user}/enable', [UserController::class, 'enable'])->name('users.enable');
        Route::delete('/invitations/{invitation}', [UserController::class, 'revokeInvitation'])->name('invitations.revoke');
    });

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings/clan', [ClanSettingController::class, 'edit'])->name('settings.clan');
        Route::put('/settings/clan', [ClanSettingController::class, 'update'])->name('settings.clan.update');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
});
