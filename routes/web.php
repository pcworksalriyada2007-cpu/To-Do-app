<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskItemController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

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

    // Trash
    Route::get('trash', [TaskController::class, 'trash'])->name('tasks.trash');
    Route::patch('trash/{task}/restore', [TaskController::class, 'restore'])->name('tasks.restore')->withTrashed();
    Route::delete('trash/{task}', [TaskController::class, 'forceDestroy'])->name('tasks.forceDestroy')->withTrashed();

    Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::resource('tasks', TaskController::class);

    // MENU items ({item} must belong to {task})
    Route::scopeBindings()->group(function () {
        Route::post('tasks/{task}/items', [TaskItemController::class, 'store'])->name('tasks.items.store');
        Route::patch('tasks/{task}/items/{item}/toggle', [TaskItemController::class, 'toggle'])->name('tasks.items.toggle');
        Route::delete('tasks/{task}/items/{item}', [TaskItemController::class, 'destroy'])->name('tasks.items.destroy');

        // Timer reminders
        Route::post('tasks/{task}/reminders', [ReminderController::class, 'store'])->name('tasks.reminders.store');
        Route::delete('tasks/{task}/reminders/{reminder}', [ReminderController::class, 'destroy'])->name('tasks.reminders.destroy');
    });
});
