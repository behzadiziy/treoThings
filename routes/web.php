<?php

use App\Http\Controllers\BoardExportController;
use App\Http\Controllers\BoardInvitationController;
use App\Http\Controllers\CardAttachmentController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PublicBoardController;
use App\Livewire\AiSettingsPage;
use App\Livewire\BoardShow;
use App\Livewire\FriendIndex;
use App\Livewire\UserManagement;
use App\Livewire\WorkspaceIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::post('/locale/{locale}', LocaleController::class)
    ->name('locale.switch');

Route::get('/public/board/{token}', [PublicBoardController::class, 'show'])
    ->name('boards.public.show');

Route::get('/board/{board}', BoardShow::class)
    ->middleware(['auth', 'verified'])
    ->name('boards.show');

Route::get('/boards/{board}/export/json', [BoardExportController::class, 'json'])
    ->middleware(['auth', 'verified'])
    ->name('boards.export.json');

Route::get('/boards/{board}/export/csv', [BoardExportController::class, 'csv'])
    ->middleware(['auth', 'verified'])
    ->name('boards.export.csv');

Route::get('/attachments/{attachment}', [CardAttachmentController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('attachments.show');

Route::get('/invitations/{token}', [BoardInvitationController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->name('boards.invitations.show');

Route::post('/invitations/{token}/accept', [BoardInvitationController::class, 'accept'])
    ->middleware(['auth', 'verified'])
    ->name('boards.invitations.accept');

Route::get('/workspaces', WorkspaceIndex::class)
    ->middleware(['auth', 'verified'])
    ->name('workspaces.index');

Route::get('/users', UserManagement::class)
    ->middleware(['auth', 'verified'])
    ->name('users.index');

Route::get('/ai-settings', AiSettingsPage::class)
    ->middleware(['auth', 'verified'])
    ->name('ai.settings');

Route::get('/friends', FriendIndex::class)
    ->middleware(['auth', 'verified'])
    ->name('friends.index');

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__ . '/auth.php';
