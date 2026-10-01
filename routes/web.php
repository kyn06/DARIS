<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CaseController;

Route::redirect('/', '/login.php')->name('home');
Route::get('/login.php', [LoginController::class, 'show'])->name('login');
Route::post('/login.php', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::middleware('auth')->get('/index.php', [DashboardController::class, 'index'])->name('dashboard.legacy');
Route::get('/google-signin.php', [GoogleAuthController::class, 'handle'])->name('google.signin');
Route::get('/forgot_password.php', fn () => redirect()->route('login')->with('error', 'To reset your password, contact the DARIS administrator.'))->name('password.request');

Route::middleware('auth')->group(function () {
    Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
    Route::get('/cases/{case}', [CaseController::class, 'show'])->whereNumber('case')->name('cases.show');
    Route::patch('/cases/{case}', [CaseController::class, 'update'])->whereNumber('case')->name('cases.update');
    Route::post('/cases/{case}/reformation-sessions', [CaseController::class, 'storeReformationSession'])->whereNumber('case')->name('cases.reformation-sessions.store');
    Route::post('/cases/{case}/reformation-reports', [CaseController::class, 'storeReformationReport'])->whereNumber('case')->name('cases.reformation-reports.store');
    Route::get('/cases/{case}/reformation-record', [CaseController::class, 'reformationRecord'])->whereNumber('case')->name('cases.reformation-record');
    Route::get('/cases/{case}/reformation-report', [CaseController::class, 'reformationReport'])->whereNumber('case')->name('cases.reformation-report');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/search', [\App\Http\Controllers\NotificationController::class, 'search'])->name('notifications.search');
    Route::post('/notifications', [\App\Http\Controllers\NotificationController::class, 'update'])->name('notifications.update');
    Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/search', [\App\Http\Controllers\AuditLogController::class, 'search'])->name('audit-logs.search');
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/messages', [\App\Http\Controllers\MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/poll', [\App\Http\Controllers\MessageController::class, 'poll'])->name('messages.poll');
    Route::get('/messages/{conversationId}', [\App\Http\Controllers\MessageController::class, 'conversation'])->whereNumber('conversationId')->name('messages.conversation');
    Route::post('/messages', [\App\Http\Controllers\MessageController::class, 'send'])->name('messages.send');
    Route::post('/messages/start', [\App\Http\Controllers\MessageController::class, 'start'])->name('messages.start');
    Route::delete('/messages', [\App\Http\Controllers\MessageController::class, 'delete'])->name('messages.delete');
});
