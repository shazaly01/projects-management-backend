<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    // الحركات المالية المرتبطة بهذا التصنيف
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }
}
