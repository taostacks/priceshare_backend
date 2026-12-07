<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\CategoryTagController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\EscalationController;
use Illuminate\Support\Facades\Route;

// ─── Public Auth Routes ─────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('login',    [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('verify-2fa', [AuthController::class, 'verifyTwoFactor']);
});

Route::get('auth/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// ─── Public Posts (read-only) ─────────────────────────────────────────────────
Route::get('posts',                [PostController::class, 'index']);
Route::get('posts/compare',        [PostController::class, 'compare']);   // aggregated compare
Route::get('posts/history',        [PostController::class, 'history']);   // price history for a product
Route::get('posts/price-check',    [PostController::class, 'priceCheck']); // outlier check
Route::get('posts/{post}',         [PostController::class, 'show']);
Route::get('posts/{post}/comments', [CommentController::class, 'index']);

// ─── Public Alerts & Dashboard ─────────────────────────────────────────────
Route::get('alerts',    [AlertController::class, 'index']);
Route::get('dashboard', [AlertController::class, 'dashboard']);

// ─── Protected Routes ─────────────────────────────────────────────────────────
// NOTE: /users/me MUST be registered before /users/{user} to avoid the wildcard
// consuming the literal string "me" as a model ID.
Route::middleware(['auth:sanctum', 'not-banned'])->group(function () {

    // Auth
    Route::post('auth/logout',          [AuthController::class, 'logout']);
    Route::post('auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('auth/resend-verification', [AuthController::class, 'resendVerification']);
    Route::post('auth/2fa/enable', [AuthController::class, 'enableTwoFactor']);
    Route::post('auth/2fa/disable', [AuthController::class, 'disableTwoFactor']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('messages/conversations', [MessageController::class, 'conversations']);
    Route::post('messages/conversations/{user}', [MessageController::class, 'conversation']);
    Route::get('messages/conversations/{conversation}/messages', [MessageController::class, 'messages']);
    Route::post('messages/conversations/{conversation}/messages', [MessageController::class, 'send']);
    Route::post('escalations', [EscalationController::class, 'store']);

    // Current User — registered BEFORE the public /users/{user} wildcard
    Route::get('users/me',           [UserController::class, 'me']);
    Route::put('users/me',           [UserController::class, 'update']);
    Route::delete('users/me',        [UserController::class, 'destroy']);
    Route::put('users/me/settings',  [UserController::class, 'updateSettings']);

    // Posts (write) — throttled: 20 posts per minute max
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('posts',             [PostController::class, 'store']);
        Route::put('posts/{post}',       [PostController::class, 'update']);
        Route::delete('posts/{post}',    [PostController::class, 'destroy']);
        Route::post('posts/{post}/like', [PostController::class, 'like']);
        Route::post('posts/{post}/vote', [PostController::class, 'vote']);
    });

    // Comments (write) — throttled: 30 comments per minute max
    Route::middleware('throttle:30,1')->group(function () {
        Route::post('posts/{post}/comments',             [CommentController::class, 'store']);
        Route::delete('posts/{post}/comments/{comment}', [CommentController::class, 'destroy']);
    });

    // Image Upload
    Route::post('upload/image', [UploadController::class, 'image']);
});

// ─── Public User Profile (wildcard — after /users/me above) ──────────────────
Route::get('users/{user}',       [UserController::class, 'show']);
Route::get('users/{user}/posts', [UserController::class, 'posts']);

// ─── Public Taxonomy ─────────────────────────────────────────────────────────
Route::get('categories', [CategoryTagController::class, 'categories']);
Route::get('tags',       [CategoryTagController::class, 'tags']);

// ─── Admin Routes (auth + admin role required) ────────────────────────────────
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    // Overview
    Route::get('stats', [AdminController::class, 'stats']);

    // User management
    Route::get('users',                        [AdminController::class, 'listUsers']);
    Route::get('users/{user}',                 [AdminController::class, 'showUser']);
    Route::put('users/{user}',                 [AdminController::class, 'editUser']);
    Route::post('users/{user}/ban',            [AdminController::class, 'banUser']);
    Route::post('users/{user}/unban',          [AdminController::class, 'unbanUser']);
    Route::post('users/{user}/promote',        [AdminController::class, 'promoteUser']);
    Route::post('users/{user}/demote',         [AdminController::class, 'demoteUser']);
    Route::post('users/{user}/shadow-ban',     [AdminController::class, 'shadowBanUser']);
    Route::post('users/{user}/unshadow-ban',   [AdminController::class, 'unshadowBanUser']);
    Route::delete('users/{user}',              [AdminController::class, 'deleteUser']);

    // Post management
    Route::get('posts',                  [AdminController::class, 'listPosts']);
    Route::put('posts/{post}',           [AdminController::class, 'editPost']);
    Route::post('posts/{post}/flag',     [AdminController::class, 'flagPost']);
    Route::post('posts/{post}/unflag',   [AdminController::class, 'unflagPost']);
    Route::post('posts/{post}/hide',     [AdminController::class, 'hidePost']);
    Route::post('posts/{post}/unhide',   [AdminController::class, 'unhidePost']);
    Route::delete('posts/{post}',        [AdminController::class, 'deletePost']);

    // Comment management
    Route::get('comments',               [AdminController::class, 'listComments']);
    Route::delete('comments/{comment}',  [AdminController::class, 'deleteComment']);

    // Price alert management
    Route::get('alerts',                 [AdminController::class, 'listAlerts']);
    Route::post('alerts',                [AdminController::class, 'storeAlert']);
    Route::put('alerts/{alert}',         [AdminController::class, 'updateAlert']);
    Route::delete('alerts/{alert}',      [AdminController::class, 'deleteAlert']);

    // Category management
    Route::get('categories',                       [AdminController::class, 'listCategories']);
    Route::post('categories',                      [AdminController::class, 'storeCategory']);
    Route::put('categories/{category}',            [AdminController::class, 'updateCategory']);
    Route::delete('categories/{category}',         [AdminController::class, 'deleteCategory']);

    // Tag management
    Route::get('tags',                             [AdminController::class, 'listTags']);
    Route::post('tags',                            [AdminController::class, 'storeTag']);
    Route::put('tags/{tag}',                       [AdminController::class, 'updateTag']);
    Route::delete('tags/{tag}',                    [AdminController::class, 'deleteTag']);

    // Analytics, CSV export, Audit log
    Route::get('analytics',                        [AdminController::class, 'analytics']);
    Route::get('posts/export',                     [AdminController::class, 'exportPosts']);
    Route::get('audit-log',                        [AdminController::class, 'listAuditLog']);
});
