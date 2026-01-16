<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseCategory\StoreExpenseCategoryRequest;
use App\Http\Requests\ExpenseCategory\UpdateExpenseCategoryRequest;
use App\Http\Resources\Api\ExpenseCategoryResource;
use App\Models\ExpenseCategory;

class ExpenseCategoryController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ExpenseCategory::class);

        // هنا نرجع الكل بدون Pagination عادةً لأن التصنيفات عددها قليل وتستخدم في Dropdown
        // لكن سأضعها paginate احتياطاً، ويمكنك استخدام ->get() لو أردت القائمة كاملة
        return ExpenseCategoryResource::collection(ExpenseCategory::latest()->get());
    }

    public function store(StoreExpenseCategoryRequest $request)
    {
        $category = ExpenseCategory::create($request->validated());

        return response()->json([
            'message' => 'تم إضافة بند المصروفات بنجاح',
            'data' => new ExpenseCategoryResource($category),
        ], 201);
    }

    public function show(ExpenseCategory $expenseCategory)
    {
        $this->authorize('view', $expenseCategory);
        return new ExpenseCategoryResource($expenseCategory);
    }

    public function update(UpdateExpenseCategoryRequest $request, ExpenseCategory $expenseCategory)
    {
        $expenseCategory->update($request->validated());

        return response()->json([
            'message' => 'تم تعديل البند بنجاح',
            'data' => new ExpenseCategoryResource($expenseCategory),
        ]);
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $this->authorize('delete', $expenseCategory);

        // منع الحذف إذا كان مستخدماً في سندات
        if ($expenseCategory->transactions()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف هذا البند لأنه مستخدم في سندات مالية سابقة.',
            ], 422);
        }

        $expenseCategory->delete();

        return response()->json([
            'message' => 'تم حذف البند بنجاح',
        ]);
    }
}
