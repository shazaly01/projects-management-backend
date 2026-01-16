<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\Api\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    /**
     * عرض قائمة المشاريع
     */
    public function index()
    {
        $this->authorize('viewAny', Project::class);

        // جلب المشاريع مع المالك لتخفيف الحمل (Eager Loading)
        // ترتيبها من الأحدث للأقدم
        $projects = Project::with('owner')
            ->latest()
            ->paginate(10); // تقسيم الصفحات

        return ProjectResource::collection($projects);
    }

    /**
     * إنشاء مشروع جديد
     */
    public function store(StoreProjectRequest $request)
    {
        // 1. التخويل والتحقق تم في StoreProjectRequest

        return DB::transaction(function () use ($request) {
            // 2. إنشاء المشروع
            $project = Project::create($request->validated());

            // 3. رفع الملفات وربطها (إذا وجدت)
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    // تخزين الملف في مجلد projects/{id}
                    $path = $file->store("projects/{$project->id}");

                    // الحفظ في جدول documents عبر العلاقة
                    $project->attachments()->create([
                        'name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                    ]);
                }
            }

            return response()->json([
                'message' => 'تم إنشاء المشروع بنجاح',
                'data' => new ProjectResource($project->load('owner', 'attachments')),
            ], 201);
        });
    }

    /**
     * عرض تفاصيل مشروع واحد
     */
  /**
     * عرض تفاصيل مشروع واحد
     */
    public function show(Project $project)
    {
        $this->authorize('view', $project);

        // 1. تحميل العلاقات (المالك والمرفقات)
        $project->load(['owner', 'attachments']);

        // 2. [الإضافة الهامة] حساب مجموع المقبوضات والمصروفات ديناميكياً
        // نحسب مجموع 'amount' للحركات التي نوعها 'income' ونسميها total_collected
        $project->loadSum(['transactions as total_collected' => function ($query) {
            $query->where('type', 'income');
        }], 'amount');

        // نحسب مجموع 'amount' للحركات التي نوعها 'expense' ونسميها total_expenses
        $project->loadSum(['transactions as total_expenses' => function ($query) {
            $query->where('type', 'expense');
        }], 'amount');

        return new ProjectResource($project);
    }

    /**
     * تحديث المشروع
     */
   /**
     * تحديث المشروع (تم التعديل لدعم رفع الملفات)
     */
    public function update(UpdateProjectRequest $request, Project $project)
    {
        return DB::transaction(function () use ($request, $project) {

            // 1. تحديث البيانات النصية
            $project->update($request->validated());

            // 2. إضافة مرفقات جديدة (إن وجدت)
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    // تخزين الملف
                    $path = $file->store("projects/{$project->id}");

                    // حفظ في جدول المستندات
                    $project->attachments()->create([
                        'name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                    ]);
                }
            }

            return response()->json([
                'message' => 'تم تحديث بيانات المشروع بنجاح',
                'data' => new ProjectResource($project->load('owner', 'attachments')),
            ]);
        });
    }

    /**
     * حذف المشروع
     */
    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        // Soft Delete (حذف ناعم)
        $project->delete();

        return response()->json([
            'message' => 'تم حذف المشروع بنجاح',
        ]);
    }
}
