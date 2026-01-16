<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Transaction;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class DashboardTest extends ApiTestCase
{
    public function test_dashboard_stats_are_accurate()
    {
        Sanctum::actingAs($this->adminUser);

        // 1. ننشئ مشروعاً واحداً نشطاً
        $project = Project::factory()->create(['status' => 'active']);

        // 2. نربط الحركات المالية بهذا المشروع تحديداً
        // (حتى لا يقوم المصنع بإنشاء مشاريع جديدة عشوائية)
        Transaction::factory()->income()->create([
            'project_id' => $project->id, // ربط صريح
            'amount' => 10000
        ]);

        Transaction::factory()->expense()->create([
            'project_id' => $project->id, // ربط صريح
            'amount' => 2000
        ]);

        // نطلب الداش بورد
        $response = $this->getJson('/api/dashboard');

        $response->assertStatus(200)
                 // التحقق من المال
                 ->assertJsonPath('money.total_income', 10000)
                 ->assertJsonPath('money.total_expense', 2000)
                 ->assertJsonPath('money.net_profit', 8000)
                 // التحقق من العدادات (الآن نحن متأكدون أنه مشروع واحد فقط)
                 ->assertJsonPath('cards.active_projects', 1);
    }
}
