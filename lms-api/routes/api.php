<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookIssueController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);
    Route::get('/dashboard/stream', [DashboardController::class, 'stream']);

    Route::get('/books', [BookController::class, 'index'])->middleware('permission:books.view');
    Route::get('/books/export/barcodes', [BookController::class, 'exportAllBarcodes'])->middleware('permission:books.view');
    Route::post('/books', [BookController::class, 'store'])->middleware('permission:books.create');
    Route::get('/books/{book}/barcodes', [BookController::class, 'exportBookBarcodes'])->middleware('permission:books.view');
    Route::get('/books/{book}/barcodes/copies/{copy}', [BookController::class, 'exportBookCopyBarcode'])->middleware('permission:books.view');
    Route::get('/books/{book}', [BookController::class, 'show'])->middleware('permission:books.view');
    Route::put('/books/{book}', [BookController::class, 'update'])->middleware('permission:books.update');
    Route::patch('/books/{book}', [BookController::class, 'update'])->middleware('permission:books.update');
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->middleware('permission:books.archive');

    Route::get('/students', [StudentController::class, 'index'])->middleware('permission:students.view');
    Route::post('/students', [StudentController::class, 'store'])->middleware('permission:students.create');
    Route::get('/students/{student}', [StudentController::class, 'show'])->middleware('permission:students.view');
    Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('permission:students.update');
    Route::patch('/students/{student}', [StudentController::class, 'update'])->middleware('permission:students.update');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->middleware('permission:students.archive');
    Route::get('/students/{student}/id-card', [StudentController::class, 'generateIdCard'])->middleware('permission:students.view');
    Route::get('/students/export/all-id-cards', [StudentController::class, 'generateAllIdCards'])->middleware('permission:students.view');

    Route::get('/book-issues', [BookIssueController::class, 'index'])->middleware('permission:issues.view');
    Route::get('/book-issues/options', [BookIssueController::class, 'options'])->middleware('permission:issues.create');
    Route::post('/book-issues', [BookIssueController::class, 'store'])->middleware('permission:issues.create');
    Route::patch('/book-issues/{bookIssue}/return', [BookIssueController::class, 'returnBook'])->middleware('permission:issues.return');

    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.manage');
    Route::get('/permissions', [RoleController::class, 'permissions'])->middleware('permission:roles.manage');
    Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->middleware('permission:roles.manage');

    Route::get('/users', [UserRoleController::class, 'index'])->middleware('permission:users.manage');
    Route::post('/users', [UserRoleController::class, 'store'])->middleware('permission:users.manage');
    Route::get('/manage-roles', [UserRoleController::class, 'roles'])->middleware('permission:users.manage');
    Route::put('/users/{user}/role', [UserRoleController::class, 'updateUserRole'])->middleware('permission:users.manage');
});
