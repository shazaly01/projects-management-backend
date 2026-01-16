<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Project;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class ProjectTest extends ApiTestCase
{
    /**
     * اختبار عرض المشاريع: يجب أن ينجح للمدقق والمدير
     */
    public function test_can_list_projects()
    {
        // 1. إنشاء بيانات وهمية (3 مشاريع)
        Project::factory()->count(3)->create();

        // 2. الدخول كمراقب (Auditor)
        Sanctum::actingAs($this->auditorUser);

        // 3. طلب الـ API
        $response = $this->getJson('/api/projects');

        // 4. التوقعات
        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data') // التأكد من رجوع 3 عناصر
                 ->assertJsonStructure([ // التأكد من هيكل الـ Resource
                     'data' => [
                         '*' => ['id', 'name', 'contract_value', 'owner', 'expense_percentage']
                     ]
                 ]);
    }

    /**
     * اختبار إنشاء مشروع: مدخل البيانات يستطيع
     */
    public function test_data_entry_can_create_project()
    {
        Sanctum::actingAs($this->dataEntryUser);

        // ننشئ عميل أولاً لأن المشروع يحتاج owner_id
        $client = Party::factory()->client()->create();

        $payload = [
            'name' => 'مشروع برج السعادة',
            'owner_id' => $client->id,
            'contract_value' => 500000,
            'estimated_cost' => 350000,
            'status' => 'pending',
            'start_date' => now()->format('Y-m-d'),
        ];

        $response = $this->postJson('/api/projects', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'مشروع برج السعادة');

        // التأكد أنه تم الحفظ في قاعدة البيانات
        $this->assertDatabaseHas('projects', ['name' => 'مشروع برج السعادة']);
    }

    /**
     * اختبار التحقق (Validation): إرسال بيانات ناقصة
     */
    public function test_cannot_create_project_with_invalid_data()
    {
        Sanctum::actingAs($this->adminUser);

        // نرسل طلب فارغ
        $response = $this->postJson('/api/projects', []);

        $response->assertStatus(422) // Unprocessable Entity
                 ->assertJsonValidationErrors(['name', 'owner_id', 'contract_value']);
    }

    /**
     * اختبار الصلاحيات الأمنية: مدخل البيانات لا يستطيع الحذف
     */
    public function test_data_entry_cannot_delete_project()
    {
        // 1. إنشاء مشروع
        $project = Project::factory()->create();

        // 2. الدخول كمدخل بيانات
        Sanctum::actingAs($this->dataEntryUser);

        // 3. محاولة الحذف
        $response = $this->deleteJson("/api/projects/{$project->id}");

        // 4. يجب أن يرفض النظام (403 Forbidden)
        $response->assertStatus(403);

        // التأكد أن المشروع لم يحذف
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    /**
     * اختبار الحذف: المدير يستطيع الحذف
     */
    public function test_admin_can_delete_project()
    {
        $project = Project::factory()->create();

        Sanctum::actingAs($this->adminUser);

        $response = $this->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200);

        // التأكد من الحذف الناعم (Soft Deleted)
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }
}
