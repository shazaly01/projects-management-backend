<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Party extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'type', 'phone', 'email', 'tax_number', 'address'
    ];

    // لتسهيل الفلترة: Party::clients()->get()
    public function scopeClients($query) {
        return $query->where('type', 'client');
    }

    public function scopeSuppliers($query) {
        return $query->where('type', 'supplier');
    }

    // المشاريع التي يملكها هذا الشخص (إذا كان عميلاً)
    public function projects()
    {
        return $this->hasMany(Project::class, 'owner_id');
    }
}
