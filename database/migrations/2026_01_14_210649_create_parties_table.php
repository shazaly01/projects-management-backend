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
    Schema::create('parties', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        // التصنيف: عميل، مورد، مقاول باطن، موظف
        $table->enum('type', ['client', 'supplier', 'subcontractor', 'employee']);
        $table->string('phone')->nullable();
        $table->string('email')->nullable();
        $table->string('tax_number')->nullable(); // الرقم الضريبي إن وجد
        $table->text('address')->nullable();
        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parties');
    }
};
