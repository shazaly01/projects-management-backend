<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Document::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            // 51200 KB = 50 MB
            // أبقيت على امتدادات الفيديو (mp4, mov) فقد تحتاج لتوثيق الموقع بالفيديو
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,mp4,mov|max:51200',

            // قمنا بتحديث الأنواع المسموحة لتشمل الكيانات الجديدة
            'target_type' => 'required|in:party,project,transaction',

            'target_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    $type = $this->input('target_type');

                    // تحديد الجدول بناءً على النوع الجديد
                    $table = match($type) {
                        'party' => 'parties',         // بدلاً من companies
                        'project' => 'projects',
                        'transaction' => 'transactions', // السندات المالية
                        default => null,
                    };

                    if ($table && !DB::table($table)->where('id', $value)->exists()) {
                         // تخصيص رسالة الخطأ حسب النوع
                         $targetName = match($type) {
                             'party' => 'الجهة/العميل',
                             'project' => 'المشروع',
                             'transaction' => 'السند المالي',
                             default => 'السجل',
                         };

                         $fail("سجل {$targetName} المختار غير موجود.");
                    }
                },
            ],
        ];
    }

    /**
     * رسائل الخطأ المخصصة باللغة العربية
     */
    public function messages(): array
    {
        return [
            'name.required' => 'حقل اسم المستند مطلوب.',
            'name.max' => 'اسم المستند طويل جداً.',

            'file.required' => 'يجب اختيار ملف للرفع.',
            'file.mimes' => 'نوع الملف غير مدعوم. الامتدادات المسموحة فقط: PDF, JPG, PNG, MP4, MOV.',
            'file.max' => 'حجم الملف كبير جداً (أكبر من 50 ميغا). يرجى تقليل الحجم والمحاولة مرة أخرى.',
            'file.uploaded' => 'فشل رفع الملف. غالباً حجم الملف يتجاوز الحد المسموح به في إعدادات السيرفر.',

            'target_type.required' => 'نوع الجهة المراد ربط الملف بها مطلوب.',
            'target_type.in' => 'نوع الجهة غير صحيح (يجب أن يكون مشروع، جهة، أو سند).',
            'target_id.required' => 'معرف السجل (ID) مطلوب.',
        ];
    }
}
