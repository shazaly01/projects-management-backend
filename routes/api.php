<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- استيراد الـ Controllers (تم تحديث الأسماء للجديدة) ---
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PartyController;          // بديل Company
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TransactionController;    // بديل Payment
use App\Http\Controllers\Api\ExpenseCategoryController;// جديد
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
// سنفترض وجود هذه الكنترولرات من مشروعك القديم، أو سنقوم ببنائها لاحقاً
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\BackupController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- 1. المسارات العامة والملفات (Public / Signed) ---

// مسار تحميل الملفات (يستخدم التوقيع الأمني Signed URL)
// هذا المسار خارج الـ auth:sanctum لأن الرابط قد يفتح في المتصفح مباشرة
Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
    ->name('documents.download')
    ->middleware('signed');

// تسجيل الدخول
Route::post('/login', [AuthController::class, 'login']);


// --- 2. المسارات المحمية (Protected Routes) ---
Route::middleware('auth:sanctum')->group(function () {

    // --- أ. إدارة المشاريع والمقاولات (القلب النابض للنظام) ---

    // 1. الجهات (عملاء، موردين، مقاولين، موظفين)
    // الصلاحيات المطلوبة: party.view, party.create, ...
    Route::apiResource('parties', PartyController::class);

    // 2. المشاريع
    // الصلاحيات المطلوبة: project.view, project.create, ...
    Route::apiResource('projects', ProjectController::class);

    // 3. الحركات المالية (سندات الصرف والقبض)
    // الصلاحيات المطلوبة: transaction.view, transaction.create, ...
    Route::apiResource('transactions', TransactionController::class);

    // 4. تصنيفات المصروفات (إعدادات مالية)
    // الصلاحيات المطلوبة: expense_category.view, ...
    Route::apiResource('expense-categories', ExpenseCategoryController::class);

    // 5. المستندات (الإدارة المباشرة إن لزم الأمر)
    // عادة يتم التعامل معها عبر المشاريع والحركات، لكن هذا المسار مفيد للإدارة
    Route::apiResource('documents', DocumentController::class)->except(['update']);


    // --- ب. التقارير ولوحة القيادة (Dashboard & Reports) ---
    // (تم تحديث الصلاحيات لتناسب الأسماء الجديدة)

    Route::get('/dashboard', [DashboardController::class, 'stats'])
         ->middleware('can:dashboard.view')
         ->name('dashboard.stats');

    Route::prefix('reports')->name('reports.')->group(function () {
        // تقرير ملخص المشاريع (بديل companies-summary)
        Route::get('/projects-summary', [ReportController::class, 'projectsSummary'])
            ->middleware('can:project.view');

        // كشف حساب لجهة معينة (بديل company-statement)
        Route::get('/party-statement/{party}', [ReportController::class, 'partyStatement'])
             ->middleware('can:view,party');
    });


    // --- ج. أدوات النظام (System Tools) ---

    // النسخ الاحتياطي (كما في مشروعك القديم تماماً)
    Route::prefix('backups')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->middleware('can:backup.view');
        Route::post('/', [BackupController::class, 'store'])->middleware('can:backup.create');
        Route::get('/download', [BackupController::class, 'download'])->middleware('can:backup.download');
        Route::delete('/', [BackupController::class, 'destroy'])->middleware('can:backup.delete');
    });

    // إدارة المستخدمين والأدوار (Standard)
    Route::get('roles/permissions', [RoleController::class, 'getAllPermissions'])->name('roles.permissions');
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('users', UserController::class);


    // --- د. المستخدم الحالي ---
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        // تحميل الصلاحيات مع المستخدم ليتمكن الفرونت إند من إخفاء/إظهار الأزرار
        return response()->json(
            $request->user()->load('roles:id,name', 'roles.permissions:id,name')
        );
    });

});
