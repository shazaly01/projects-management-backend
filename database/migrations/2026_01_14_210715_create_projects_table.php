<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::create('projects', function (Blueprint $table) {
        $table->id();
        $table->string('name');

        // ربط المالك من جدول الجهات
        // foreignId يختصر كتابة unsignedBigInteger
        $table->foreignId('owner_id')->constrained('parties')->restrictOnDelete();

        $table->text('location')->nullable();

        // الأموال: 15 رقم كلي، منهم 2 عشري (للهللات/القروش)
        $table->decimal('contract_value', 15, 2)->default(0); // قيمة العقد
        $table->decimal('estimated_cost', 15, 2)->default(0); // التكلفة التقديرية

        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable(); // تاريخ التسليم المتوقع

        $table->enum('status', ['pending', 'active', 'completed', 'suspended'])->default('active');

        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
