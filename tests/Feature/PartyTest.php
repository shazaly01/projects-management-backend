<?php

namespace Tests\Feature;

use App\Models\Party;
use App\Models\Project;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class PartyTest extends ApiTestCase
{
    /**
     * اختبار: يمكن إنشاء مورد جديد
     */
    public function test_can_create_supplier()
    {
        Sanctum::actingAs($this->dataEntryUser);

        $payload = [
            'name' => 'شركة الأسمنت المتحدة',
            'type' => 'supplier',
            'phone' => '0500000000',
        ];

        $response = $this->postJson('/api/parties', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.name', 'شركة الأسمنت المتحدة');
    }

    /**
     * اختبار هام جداً: منع حذف جهة مرتبطة بمشاريع
     */
    public function test_cannot_delete_party_linked_to_projects()
    {
        Sanctum::actingAs($this->adminUser);

        // 1. ننشئ عميلاً
        $client = Party::factory()->client()->create();

        // 2. نربطه بمشروع
        Project::factory()->create(['owner_id' => $client->id]);

        // 3. نحاول حذفه
        $response = $this->deleteJson("/api/parties/{$client->id}");

        // 4. يجب أن يرفض النظام العملية
        $response->assertStatus(422) // Unprocessable Entity
                 ->assertJsonPath('message', 'لا يمكن حذف هذه الجهة لوجود سجلات مالية أو مشاريع مرتبطة بها.');

        // التأكد أنه لا يزال موجوداً في الداتابيس
        $this->assertDatabaseHas('parties', ['id' => $client->id]);
    }
}
