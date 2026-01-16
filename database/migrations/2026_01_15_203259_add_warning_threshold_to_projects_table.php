<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // نضيف عمود نسبة التنبيه
            // decimal(5,2) يعني رقم يقبل فواصل مثل 99.99
            // default(80) يعني القيمة الافتراضية 80% إذا لم نحددها
            $table->decimal('warning_threshold', 5, 2)->default(80)->after('estimated_cost');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // لحذف العمود في حالة التراجع
            $table->dropColumn('warning_threshold');
        });
    }
};
