<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\Auth\OtpLoginController;
use App\Http\Controllers\Web\BackupController;
use App\Http\Controllers\Web\BillingController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HelpController;
use App\Http\Controllers\Web\InvitationController;
use App\Http\Controllers\Web\Project as P;
use App\Http\Controllers\Web\WorkspaceController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/site.php';

Route::middleware('guest')->group(function () {
    Route::get('login', [OtpLoginController::class, 'show'])->name('login');
    Route::post('login/otp', [OtpLoginController::class, 'send'])->middleware('throttle:10,1')->name('login.otp');
    Route::post('login/verify', [OtpLoginController::class, 'verify'])->middleware('throttle:20,1')->name('login.verify');
});

Route::get('invite/{token}', [InvitationController::class, 'show'])->name('invitations.show');

Route::middleware('auth')->group(function () {
    Route::post('logout', [OtpLoginController::class, 'logout'])->name('logout');
    Route::post('invite/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');

    Route::get('workspaces/new', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::post('workspaces/{tenant}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    Route::get('help', HelpController::class)->name('help');
    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::post('account', [AccountController::class, 'update'])->name('account.update');
    Route::get('notifications', [AccountController::class, 'notifications'])->name('notifications.index');
    Route::post('notifications/read', [AccountController::class, 'markRead'])->name('notifications.read');

    Route::get('media/{media}', [P\MediaController::class, 'stream'])->name('media.show');
    Route::get('billing/callback', [BillingController::class, 'callback'])->name('billing.callback');
    Route::get('exports/{token}', [BackupController::class, 'download'])->name('exports.download');

    Route::middleware('tenant:required')->group(function () {
        Route::get('app', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('projects/new', [P\ProjectController::class, 'create'])->name('projects.create');
        Route::post('projects', [P\ProjectController::class, 'store'])->name('projects.store');

        require __DIR__.'/billing.php';

        Route::prefix('projects/{project}')->group(function () {
            Route::get('/', [P\ProjectController::class, 'show'])->name('projects.show');
            Route::get('settings', [P\ProjectController::class, 'settings'])->name('projects.settings');
            Route::post('settings', [P\ProjectController::class, 'update'])->name('projects.update');

            Route::post('units', [P\UnitController::class, 'store'])->name('units.store');
            Route::get('units/{unit}', [P\UnitController::class, 'show'])->name('units.show');
            Route::patch('units/{unit}', [P\UnitController::class, 'update'])->name('units.update');
            Route::post('units/{unit}/sub-groups', [P\UnitController::class, 'storeSubGroup'])->name('units.subgroups.store');
            Route::post('units/{unit}/reports', [P\ReportController::class, 'store'])->name('reports.store');
            Route::post('units/{unit}/tickets', [P\TicketController::class, 'store'])->name('tickets.store');
            Route::post('units/{unit}/gallery', [P\MediaController::class, 'store'])->name('gallery.store');
            Route::post('units/{unit}/modules/{module}', [P\ModuleRecordController::class, 'store'])->name('modules.store');

            Route::get('reports/{report}', [P\ReportController::class, 'show'])->name('reports.show');
            Route::delete('reports/{report}', [P\ReportController::class, 'destroy'])->name('reports.destroy');
            Route::get('tickets/{ticket}', [P\TicketController::class, 'show'])->name('tickets.show');
            Route::post('tickets/{ticket}/reply', [P\TicketController::class, 'reply'])->name('tickets.reply');
            Route::patch('tickets/{ticket}', [P\TicketController::class, 'update'])->name('tickets.update');
            Route::get('files/{media}', [P\MediaController::class, 'show'])->name('media.view');
            Route::delete('files/{media}', [P\MediaController::class, 'destroy'])->name('media.destroy');
            Route::get('link-targets', [P\MediaController::class, 'linkTargets'])->name('links.search');
            Route::post('comments', [P\CommentController::class, 'store'])->name('comments.store');
            Route::get('records/{record}', [P\ModuleRecordController::class, 'show'])->name('modules.show');
            Route::post('records/{record}', [P\ModuleRecordController::class, 'update'])->name('modules.update');
            Route::delete('records/{record}', [P\ModuleRecordController::class, 'destroy'])->name('modules.destroy');

            Route::get('members', [P\MemberController::class, 'index'])->name('members.index');
            Route::post('members', [P\MemberController::class, 'store'])->name('members.store');
            Route::patch('members/{member}', [P\MemberController::class, 'update'])->name('members.update');
            Route::delete('members/{member}', [P\MemberController::class, 'destroy'])->name('members.destroy');
            Route::delete('invitations/{invitation}', [P\MemberController::class, 'cancelInvitation'])->name('invitations.cancel');

            Route::get('approvals', [P\ApprovalController::class, 'index'])->name('approvals.index');
            Route::post('approvals/{approval}/act', [P\ApprovalController::class, 'act'])->name('approvals.act');
            Route::post('approvals/{approval}/resubmit', [P\ApprovalController::class, 'resubmit'])->name('approvals.resubmit');

            Route::get('locations', [P\LocationController::class, 'index'])->name('locations.index');
            Route::post('locations', [P\LocationController::class, 'store'])->name('locations.store');
            Route::get('locations/{location}', [P\LocationController::class, 'show'])->name('locations.show');
            Route::post('locations/{location}', [P\LocationController::class, 'update'])->name('locations.update');

            Route::get('chat', [P\ChatController::class, 'index'])->name('chat.index');
            Route::post('chat/groups', [P\ChatController::class, 'group'])->name('chat.group');
            Route::post('chat/direct/{member}', [P\ChatController::class, 'direct'])->name('chat.direct');
            Route::get('chat/{conversation}/messages', [P\ChatController::class, 'messages'])->name('chat.messages');
            Route::post('chat/{conversation}/messages', [P\ChatController::class, 'send'])->name('chat.send');
            Route::post('chat/{conversation}/mute', [P\ChatController::class, 'mute'])->name('chat.mute');
            Route::patch('messages/{message}', [P\ChatController::class, 'update'])->name('chat.update');
            Route::delete('messages/{message}', [P\ChatController::class, 'destroy'])->name('chat.destroy');
            Route::post('messages/{message}/ticket', [P\ChatController::class, 'toTicket'])->name('chat.ticket');

            require __DIR__.'/production.php';
        });

        Route::post('boards/{board}/tasks', [P\KanbanController::class, 'storeTask'])->name('tasks.store');
        Route::patch('tasks/{task}', [P\KanbanController::class, 'updateTask'])->name('tasks.update');
        Route::delete('tasks/{task}', [P\KanbanController::class, 'destroyTask'])->name('tasks.destroy');
    });

    Route::middleware('super')->prefix('admin')->name('admin.')->group(__DIR__.'/admin.php');
});
