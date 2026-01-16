<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\Party;
use App\Models\Project;
use App\Models\Transaction;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class TransactionTest extends ApiTestCase
{
    /**
     * اختبار إنشاء سند صرف (Expense)
     */
    public function test_can_create_expense_transaction()
    {
        Sanctum::actingAs($this->dataEntryUser);

        $project = Project::factory()->create();
        $category = ExpenseCategory::factory()->create();
        $supplier = Party::factory()->supplier()->create();

        $payload = [
            'project_id' => $project->id,
            'type' => 'expense',
            'amount' => 1000,
            'date' => now()->format('Y-m-d'),
            'category_id' => $category->id,
            'party_id' => $supplier->id,
            'payment_method' => 'cash',
            'description' => 'شراء أسمنت',
        ];

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.amount', 1000)
                 ->assertJsonPath('data.type', 'expense');

        // التأكد من خصم المبلغ في قاعدة البيانات
        $this->assertDatabaseHas('transactions', ['amount' => 1000, 'type' => 'expense']);
    }

    /**
     * اختبار إنشاء سند قبض (Income) من عميل
     */
    public function test_can_create_income_transaction()
    {
        Sanctum::actingAs($this->dataEntryUser);

        $project = Project::factory()->create();
        $client = $project->owner; // المالك هو الذي يدفع

        $payload = [
            'project_id' => $project->id,
            'type' => 'income', // إيراد
            'amount' => 50000,
            'date' => now()->format('Y-m-d'),
            'party_id' => $client->id,
            'payment_method' => 'check',
            // لا نرسل category_id في الإيراد
        ];

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertStatus(201);
    }

    /**
     * اختبار منطق التقارير: هل يتم حساب نسبة الإنجاز المالي؟
     * (نختبر هنا الـ Endpoint الخاصة بالمشاريع للتأكد من ظهور النسبة)
     */
    public function test_project_expense_percentage_calculation()
    {
        Sanctum::actingAs($this->adminUser);

        // 1. إنشاء مشروع ميزانيته 10,000
        $project = Project::factory()->create(['estimated_cost' => 10000]);

        // 2. إنشاء مصروف بقيمة 7,500 (يعني 75%)
        Transaction::factory()->expense()->create([
            'project_id' => $project->id,
            'amount' => 7500
        ]);

        // 3. طلب عرض المشروع
        $response = $this->getJson("/api/projects/{$project->id}");

        // 4. يجب أن تكون النسبة 75%
        $response->assertStatus(200)
                 ->assertJsonPath('data.expense_percentage', 75);
    }

    /**
     * اختبار منع حذف تصنيف مستخدم
     */
    public function test_cannot_delete_used_expense_category()
    {
        Sanctum::actingAs($this->adminUser);

        // تصنيف
        $category = ExpenseCategory::factory()->create();

        // حركة مالية تستخدم هذا التصنيف
        Transaction::factory()->create(['category_id' => $category->id]);

        // محاولة الحذف
        $response = $this->deleteJson("/api/expense-categories/{$category->id}");

        // يجب أن يفشل (422 Unprocessable Entity) حسب اللوجيك الذي كتبناه في الكنترولر
        $response->assertStatus(422)
                 ->assertJsonPath('message', 'لا يمكن حذف هذا البند لأنه مستخدم في سندات مالية سابقة.');
    }
}
