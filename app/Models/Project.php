<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'owner_id', 'location',
        'contract_value', 'estimated_cost',
        'start_date', 'end_date', 'status','warning_threshold'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'contract_value' => 'decimal:2',
        'estimated_cost' => 'decimal:2',
    ];

    protected $appends = ['expense_percentage', 'financial_status'];

    // 1. علاقة المالك (العميل)
    public function owner()
    {
        return $this->belongsTo(Party::class, 'owner_id');
    }

    // 2. علاقة الحركات المالية (كل المصاريف والإيرادات)
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // 3. علاقة المستندات (الصور، العقود، المخططات)
    // نستخدم morphMany لأن المشروع قد يكون له أكثر من ملف
    public function attachments()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    // دالة مساعدة لحساب إجمالي المصروفات
   public function getTotalExpensesAttribute()
    {
        // إذا كنا قد حسبنا المجموع في الاستعلام (via loadSum in Controller)، استخدمه
        if (isset($this->attributes['total_expenses'])) {
            return $this->attributes['total_expenses'];
        }

        // وإلا، احسبه الآن (Lazy loading)
        return $this->transactions()->where('type', 'expense')->sum('amount');
    }


    // 1. حساب النسبة المئوية للصرف
    public function getExpensePercentageAttribute()
    {
        // تجنب القسمة على صفر إذا لم تكن هناك ميزانية تقديرية
        if ($this->estimated_cost <= 0) {
            return 0;
        }

        // نستخدم الدالة المساعدة الموجودة لديك لحساب إجمالي المصروفات
        $totalExpenses = $this->total_expenses;

        // المعادلة: (المصروفات / الميزانية) * 100
        $percentage = ($totalExpenses / $this->estimated_cost) * 100;

        return round($percentage, 2); // تقريب لرقمين عشريين
    }

    // 2. تحديد الحالة (آمن، تحذير، خطر)
    public function getFinancialStatusAttribute()
    {
        $percent = $this->expense_percentage;
        $threshold = $this->warning_threshold ?? 80; // نستخدم 80% كاحتياطي

        if ($percent >= 100) {
            return 'danger'; // تجاوز الميزانية بالكامل (أحمر)
        } elseif ($percent >= $threshold) {
            return 'warning'; // تجاوز حد التنبيه المخصص للمشروع (أصفر)
        } else {
            return 'safe'; // الوضع آمن (أخضر)
        }
    }
}
