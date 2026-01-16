<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Http\Resources\Api\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    /**
     * عرض جميع الحركات المالية
     * يدعم الفلترة حسب المشروع أو النوع
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Transaction::class);

        $query = Transaction::with(['project', 'party', 'category', 'invoice']);

        // فلترة: عرض حركات مشروع معين فقط
        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        // فلترة: عرض المصروفات فقط أو الإيرادات فقط
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // ترتيب حسب الأحدث
        $transactions = $query->latest('date')->paginate(15);

        return TransactionResource::collection($transactions);
    }

    /**
     * إنشاء سند جديد (صرف أو قبض)
     */
    public function store(StoreTransactionRequest $request)
    {
        return DB::transaction(function () use ($request) {
            // 1. إنشاء السجل المالي
            $transaction = Transaction::create($request->validated());

            // 2. رفع صورة الفاتورة (إن وجدت)
            if ($request->hasFile('invoice')) {
                $file = $request->file('invoice');
                // حفظ في مجلد خاص بالسندات
                $path = $file->store("transactions/{$transaction->id}");

                // حفظ في جدول المستندات (MorphOne)
                $transaction->invoice()->create([
                    'name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                ]);
            }

            return response()->json([
                'message' => 'تم حفظ السند المالي بنجاح',
                'data' => new TransactionResource($transaction->load(['project', 'party', 'category', 'invoice'])),
            ], 201);
        });
    }

    /**
     * عرض تفاصيل سند معين
     */
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        $transaction->load(['project', 'party', 'category', 'invoice']);

        return new TransactionResource($transaction);
    }

    /**
     * تحديث بيانات السند
     */
    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        return DB::transaction(function () use ($request, $transaction) {

            // 1. تحديث البيانات الأساسية
            $transaction->update($request->validated());

            // 2. معالجة تغيير صورة الفاتورة
            if ($request->hasFile('invoice')) {
                // أ) حذف الصورة القديمة (من الداتابيس) إذا وجدت
                // ملاحظة: الملف الفعلي يبقى أو يحذف حسب سياسة الـ SoftDelete في المودل
                if ($transaction->invoice) {
                    $transaction->invoice()->delete();
                }

                // ب) رفع الصورة الجديدة
                $file = $request->file('invoice');
                $path = $file->store("transactions/{$transaction->id}");

                // ج) إنشاء السجل الجديد
                $transaction->invoice()->create([
                    'name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                ]);
            }

            return response()->json([
                'message' => 'تم تعديل السند المالي بنجاح',
                'data' => new TransactionResource($transaction->load('invoice')),
            ]);
        });
    }

    /**
     * حذف السند
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        // سيقوم بحذف السند، وبما أننا نستخدم SoftDeletes
        // ستبقى البيانات في القاعدة لكن مخفية
        $transaction->delete();

        return response()->json([
            'message' => 'تم حذف السند المالي بنجاح',
        ]);
    }
}
