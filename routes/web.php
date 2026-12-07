<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HelpChainController;
use App\Http\Controllers\HookController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskItemController;
use App\Http\Controllers\TriggerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

// Link for phone automations (no login: the secret token is the key)
Route::get('hook/{token}', HookController::class)->name('hook')->middleware('throttle:30,1');

// Page a contact opens from a shared task (no login: the secret token is the key)
Route::get('shared/{token}', [ShareController::class, 'show'])->name('shared.show')->middleware('throttle:60,1');
Route::post('shared/{token}/answer', [HelpChainController::class, 'answer'])->name('shared.answer')->middleware('throttle:20,1');

// Pages for people who are not logged in
Route::middleware('guest')->group(function () {
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
});

// Pages for logged-in users
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Contacts (people who can remind you)
    Route::resource('contacts', ContactController::class)->except(['create', 'show']);

    // Notifications: push (per device) and email
    Route::get('notifications', [NotificationSettingsController::class, 'edit'])->name('notifications.edit');
    Route::patch('notifications/email', [NotificationSettingsController::class, 'updateEmail'])->name('notifications.email');
    Route::post('notifications/test', [NotificationSettingsController::class, 'test'])->name('notifications.test');
    Route::delete('notifications/devices/{id}', [NotificationSettingsController::class, 'destroyDevice'])->name('notifications.devices.destroy');
    Route::post('push/subscribe', [NotificationSettingsController::class, 'subscribe'])->name('push.subscribe');
    Route::post('push/unsubscribe', [NotificationSettingsController::class, 'unsubscribe'])->name('push.unsubscribe');

    // Triggers (verbs) and their links
    Route::get('triggers', [TriggerController::class, 'index'])->name('triggers.index');
    Route::post('triggers/{trigger}/test', [TriggerController::class, 'test'])->name('triggers.test');
    Route::post('triggers/{trigger}/regenerate', [TriggerController::class, 'regenerate'])->name('triggers.regenerate');
    Route::delete('triggers/{trigger}', [TriggerController::class, 'destroy'])->name('triggers.destroy');

    // Trash
    Route::get('trash', [TaskController::class, 'trash'])->name('tasks.trash');
    Route::patch('trash/{task}/restore', [TaskController::class, 'restore'])->name('tasks.restore')->withTrashed();
    Route::delete('trash/{task}', [TaskController::class, 'forceDestroy'])->name('tasks.forceDestroy')->withTrashed();

    Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::resource('tasks', TaskController::class);

    // Items of a to do list ({item} must belong to {task})
    Route::scopeBindings()->group(function () {
        Route::post('tasks/{task}/items', [TaskItemController::class, 'store'])->name('tasks.items.store');
        Route::patch('tasks/{task}/items/{item}/toggle', [TaskItemController::class, 'toggle'])->name('tasks.items.toggle');
        Route::delete('tasks/{task}/items/{item}', [TaskItemController::class, 'destroy'])->name('tasks.items.destroy');

        // Sharing a task with a contact
        Route::post('tasks/{task}/shares', [ShareController::class, 'store'])->name('tasks.shares.store')->middleware('throttle:20,1');
        Route::delete('tasks/{task}/shares/{share}', [ShareController::class, 'destroy'])->name('tasks.shares.destroy');

        // Automatic help: ask people one by one until someone answers
        Route::post('tasks/{task}/help', [HelpChainController::class, 'store'])->name('tasks.help.store')->middleware('throttle:10,1');
        Route::post('tasks/{task}/help/{helpChain}/stop', [HelpChainController::class, 'stop'])->name('tasks.help.stop');

        // Timer reminders
        Route::post('tasks/{task}/reminders', [ReminderController::class, 'store'])->name('tasks.reminders.store');
        Route::delete('tasks/{task}/reminders/{reminder}', [ReminderController::class, 'destroy'])->name('tasks.reminders.destroy');
    });
});
