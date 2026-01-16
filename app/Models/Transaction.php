<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id', 'type', 'amount', 'date',
        'category_id', 'party_id', 'payment_method',
        'reference_no', 'description'
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    // المشروع التابع له
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // تصنيف المصروف
    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    // الطرف المستفيد (المقاول/المورد) أو الدافع (العميل)
    public function party()
    {
        return $this->belongsTo(Party::class);
    }

    // صورة الفاتورة أو السند
    // نستخدم morphOne لأن المعاملة الواحدة لها عادة صورة فاتورة واحدة
    public function invoice()
    {
        return $this->morphOne(Document::class, 'documentable');
    }
}
