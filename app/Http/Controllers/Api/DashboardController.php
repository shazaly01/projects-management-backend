<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * لوحة القيادة الشاملة
     * تعرض ملخصاً تنفيذياً لحالة الشركة المالية والإدارية
     */
    public function stats(): JsonResponse
    {
        // 1. عدادات سريعة (Top Cards)
        $counts = [
            'active_projects' => Project::where('status', 'active')->count(),
            'pending_projects' => Project::where('status', 'pending')->count(),
            'clients' => Party::where('type', 'client')->count(),
            'suppliers_subcontractors' => Party::whereIn('type', ['supplier', 'subcontractor'])->count(),
        ];

        // 2. الملخص المالي العام (Financial Overview)
        // نحسب الإيرادات والمصروفات من جدول الحركات
        $financials = Transaction::select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $totalIncome = (float) ($financials['income'] ?? 0);
        $totalExpense = (float) ($financials['expense'] ?? 0);

        // حساب إجمالي قيمة العقود للمشاريع النشطة (لتوقع التدفقات المستقبلية)
        $totalContractsValue = Project::where('status', 'active')->sum('contract_value');

        // 3. تحليل المخاطر (Risk Analysis) - أهم جزء للمدير
        // جلب المشاريع التي تجاوزت أو قاربت على تجاوز الميزانية
        $projectsAtRisk = $this->getProjectsAtRisk();

        // 4. الرسم البياني: الأداء المالي لآخر 6 أشهر (Chart Data)
        $monthlyChart = $this->getMonthlyPerformance();

        // 5. توزيع المصروفات حسب البند (Expense Distribution Pie Chart)
        // أين تذهب الأموال؟ (مواد، عمالة، مقاولين..)
        $expenseDistribution = Transaction::where('type', 'expense')
            ->with('category')
            ->select('category_id', DB::raw('SUM(amount) as total'))
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->take(5) // أكبر 5 بنود صرف
            ->get()
            ->map(function ($item) {
                return [
                    'category' => $item->category->name ?? 'غير مصنف',
                    'amount' => (float) $item->total,
                ];
            });

        // 6. آخر النشاطات (Recent Activities)
        $recentTransactions = Transaction::with(['project:id,name', 'party:id,name'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    // التعديل هنا: في حال كان المشروع محذوفاً يظهر نص بديل
                    'project' => $t->project->name ?? 'مشروع غير محدد',
                    'type' => $t->type,
                    'amount' => (float) $t->amount,
                    'date' => $t->date->format('Y-m-d'),
                    // التعديل هنا أيضاً
                    'party' => $t->party->name ?? 'غير محدد',
                ];
            });

        return response()->json([
            'cards' => $counts,
            'money' => [
                'total_income' => $totalIncome, // ما دخل الخزينة فعلياً
                'total_expense' => $totalExpense, // ما خرج من الخزينة
                'net_profit' => $totalIncome - $totalExpense, // صافي الكاش الحالي
                'total_receivables' => $totalContractsValue - $totalIncome, // ديون لنا عند العملاء (تقريبية)
            ],
            'projects_at_risk' => $projectsAtRisk, // المشاريع الحمراء والصفراء
            'chart_data' => $monthlyChart, // مصفوفة للرسم البياني الخطي
            'expense_pie_chart' => $expenseDistribution, // مصفوفة للرسم البياني الدائري
            'recent_transactions' => $recentTransactions,
        ]);
    }

 /**
     * دالة مساعدة لحساب المشاريع الخطرة
     * تعتمد الآن على إعدادات المشروع (warning_threshold) الموجودة في الموديل
     */
    private function getProjectsAtRisk()
    {
        // 1. نجلب المشاريع النشطة مع جمع المصروفات
        $projects = Project::where('status', 'active')
            ->where('estimated_cost', '>', 0)
            ->withSum(['transactions as total_expenses' => function ($q) {
                $q->where('type', 'expense');
            }], 'amount')
            ->get();

        $riskyList = [];

        foreach ($projects as $project) {
            // 2. هنا التغيير الجوهري:
            // بدلاً من الحساب اليدوي، نعتمد على الخصائص المحسوبة في الموديل
            // هذا سيقوم تلقائياً باستخدام warning_threshold الخاص بالمشروع
            $status = $project->financial_status; // سترجع 'safe', 'warning', أو 'danger'
            $percentage = $project->expense_percentage;

            // 3. نتحقق إذا كانت الحالة ليست آمنة
            if ($status === 'danger' || $status === 'warning') {
                $riskyList[] = [
                    'id' => $project->id,
                    'name' => $project->name,
                    'budget' => (float) $project->estimated_cost,
                    'spent' => (float) $project->total_expenses,
                    'percentage' => $percentage,
                    'status' => $status, // سيأخذ اللون بناءً على منطق الموديل
                    'threshold' => $project->warning_threshold // للعلم فقط
                ];
            }
        }

        // ترتيب حسب النسبة المئوية (الأعلى أولاً)
        return collect($riskyList)->sortByDesc('percentage')->values()->take(5);
    }

    /**
     * دالة مساعدة لتجهيز بيانات الرسم البياني لآخر 6 أشهر
     */
    private function getMonthlyPerformance()
    {
        $months = collect([]);
        // نرجع للوراء 6 أشهر
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthName = $date->format('M Y'); // Jan 2024
            $monthNum = $date->month;
            $yearNum = $date->year;

            // حساب المجموع لهذا الشهر
            $income = Transaction::where('type', 'income')
                ->whereMonth('date', $monthNum)->whereYear('date', $yearNum)->sum('amount');

            $expense = Transaction::where('type', 'expense')
                ->whereMonth('date', $monthNum)->whereYear('date', $yearNum)->sum('amount');

            $months->push([
                'month' => $monthName,
                'income' => (float) $income,
                'expense' => (float) $expense,
            ]);
        }

        return $months;
    }
}
