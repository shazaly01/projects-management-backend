<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\ApiTestCase;

class DocumentTest extends ApiTestCase
{
    public function test_can_upload_file_to_project()
    {
        Sanctum::actingAs($this->dataEntryUser);

        // تزييف القرص الافتراضي (عادة ما يكون public أو local حسب إعداداتك)
        // سنستخدم القرص الافتراضي للتأكد
        Storage::fake();

        $project = Project::factory()->create();
        $file = UploadedFile::fake()->create('contract.pdf', 100);

        // التعديل الهام هنا:
        // نستخدم postJson بدلاً من putJson لأن الـ PHP لا يتعامل جيداً مع الملفات في الـ PUT
        // ونضيف _method => PUT لإيهام لارافيل أنه طلب تحديث
        $response = $this->postJson("/api/projects/{$project->id}", [
            '_method' => 'PUT',
            'name' => $project->name,
            'owner_id' => $project->owner_id,
            'contract_value' => $project->contract_value,
            'estimated_cost' => $project->estimated_cost,
            'status' => $project->status,
            'attachments' => [$file]
        ]);

        $response->assertStatus(200);

        // التأكد أن الملف موجود (بغض النظر عن الاسم المشفر)
        // نستخدم files لجلب الملفات داخل المجلد
        $files = Storage::files("projects/{$project->id}");
        $this->assertNotEmpty($files, "فشل العثور على ملفات في المجلد projects/{$project->id}");

        // التأكد أن الرابط المرجوع سليم
        $returnedData = $response->json('data');
        $this->assertStringContainsString('expires=', $returnedData['attachments'][0]['url']);
    }
}
