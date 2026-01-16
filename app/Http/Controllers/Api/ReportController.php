<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * تقرير 1: ملخص المشاريع المالي (Projects Summary)
     * يعرض حالة كل مشروع: كم قبضنا؟ كم صرفنا؟ وهل تجاوزنا الميزانية؟
     * (بديل وتطوير لتقرير companiesSummary)
     */
    public function projectsSummary(): JsonResponse
    {
        // جلب المشاريع مع حساب المجاميع المالية مباشرة من الداتابيس
        $projects = Project::with('owner:id,name,phone')
            // جمع المقبوضات (Income)
            ->withSum(['transactions as total_collected' => function ($query) {
                $query->where('type', 'income');
            }], 'amount')
            // جمع المصروفات (Expenses)
            ->withSum(['transactions as total_expenses' => function ($query) {
                $query->where('type', 'expense');
            }], 'amount')
            ->get();

        $data = $projects->map(function ($project) {
            $collected = (float) ($project->total_collected ?? 0);
            $expenses = (float) ($project->total_expenses ?? 0);
            $contract = (float) $project->contract_value;
            $estimated = (float) $project->estimated_cost;

            // حساب نسبة الصرف مقارنة بالميزانية التقديرية (مؤشر الخطر)
            $usagePercentage = $estimated > 0 ? round(($expenses / $estimated) * 100, 2) : 0;

            // تحديد حالة التنبيه
            $alertStatus = 'safe'; // أخضر
            if ($usagePercentage >= 70) $alertStatus = 'danger'; // أحمر
            elseif ($usagePercentage >= 50) $alertStatus = 'warning'; // أصفر

            return [
                'id' => $project->id,
                'name' => $project->name,
                'owner_name' => $project->owner->name ?? 'غير محدد',
                'status' => $project->status,

                // الأرقام المالية
                'contract_value' => $contract, // قيمة العقد (للعميل)
                'total_collected' => $collected, // المقبوض فعلياً
                'remaining_collection' => $contract - $collected, // المتبقي على العميل

                'estimated_cost' => $estimated, // الميزانية المرصودة
                'total_expenses' => $expenses, // المصروف فعلياً

                // المؤشرات
                'usage_percentage' => $usagePercentage,
                'alert_status' => $alertStatus, // safe, warning, danger
                'profit_margin' => $collected - $expenses, // الربح النقدي الحالي (Cash Flow)
            ];
        });

        return response()->json([
            'data' => $data,
            'grand_summary' => [
                'total_projects' => $data->count(),
                'total_contract_values' => $data->sum('contract_value'),
                'total_collected' => $data->sum('total_collected'),
                'total_expenses' => $data->sum('total_expenses'),
                'total_expected_profit' => $data->sum('contract_value') - $data->sum('estimated_cost'),
            ]
        ]);
    }

    /**
     * تقرير 2: كشف حساب عميل/جهة (Party Statement)
     * يظهر المشاريع الخاصة بهذا العميل والمبالغ المدفوعة والمتبقية
     */
    public function partyStatement(Party $party): JsonResponse
    {
        // هذا التقرير مخصص للعملاء (Clients) بشكل أساسي
        // لجلب المشاريع التي يملكها هذا الشخص
        $projects = $party->projects()
            ->withSum(['transactions as total_paid' => function ($query) {
                $query->where('type', 'income'); // نحسب فقط ما دفعه العميل لنا
            }], 'amount')
            ->get();

        $projectsData = $projects->map(function ($project) {
            $totalPaid = (float) ($project->total_paid ?? 0);
            $contractValue = (float) $project->contract_value;

            return [
                'id' => $project->id,
                'name' => $project->name,
                'location' => $project->location,
                'status' => $project->status,
                'contract_value' => $contractValue,
                'total_paid' => $totalPaid,
                'remaining' => $contractValue - $totalPaid,
                'start_date' => $project->start_date ? $project->start_date->format('Y-m-d') : '-',
            ];
        });

        // حساب الإجماليات لهذا العميل
        $totalContract = $projectsData->sum('contract_value');
        $totalPaid = $projectsData->sum('total_paid');

        return response()->json([
            'party_info' => [
                'id' => $party->id,
                'name' => $party->name,
                'phone' => $party->phone,
                'type' => $party->type,
                'address' => $party->address,
            ],
            'projects_details' => $projectsData,
            'statement_summary' => [
                'total_projects_count' => $projectsData->count(),
                'total_contract_value' => $totalContract,
                'total_paid' => $totalPaid,
                'total_remaining_balance' => $totalContract - $totalPaid,
            ]
        ]);
    }
}
