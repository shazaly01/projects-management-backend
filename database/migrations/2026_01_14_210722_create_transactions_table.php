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
    Schema::create('transactions', function (Blueprint $table) {
        $table->id();

        // الربط بالمشروع
        $table->foreignId('project_id')->constrained()->cascadeOnDelete();

        // نوع الحركة: مصروف أو إيراد
        $table->enum('type', ['expense', 'income']);

        // المبلغ
        $table->decimal('amount', 15, 2);

        $table->date('date');

        // تصنيف المصروف (يمكن أن يكون فارغاً إذا كانت الحركة إيراد)
        $table->foreignId('category_id')->nullable()->constrained('expense_categories')->nullOnDelete();

        // الطرف المستفيد أو الدافع (مورد، مقاول، عميل)
        $table->foreignId('party_id')->constrained('parties')->restrictOnDelete();

        // طريقة الدفع
        $table->enum('payment_method', ['cash', 'check', 'bank_transfer'])->default('cash');

        $table->string('reference_no')->nullable(); // رقم الشيك أو التحويل
        $table->text('description')->nullable(); // البيان

        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
