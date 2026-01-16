<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // إعادة تعيين الأدوار والصلاحيات المخزنة مؤقتاً (cache)
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- تعريف الحارس ---
        $guardName = 'api';

        // --- قائمة الصلاحيات الجديدة للنظام ---
        $permissions = [
            // 1. لوحة القيادة
            'dashboard.view',

            // 2. إدارة المستخدمين والصلاحيات (نظامية)
            'user.view', 'user.create', 'user.update', 'user.delete',
            'role.view', 'role.create', 'role.update', 'role.delete',

            // 3. إدارة الجهات (عملاء، موردين، موظفين) - بدلاً من Company
            'party.view', 'party.create', 'party.update', 'party.delete',

            // 4. إدارة المشاريع
            'project.view', 'project.create', 'project.update', 'project.delete',

            // 5. الحركات المالية (سندات الصرف والقبض) - بدلاً من Payment
            'transaction.view', 'transaction.create', 'transaction.update', 'transaction.delete',

            // 6. تصنيفات المصروفات (جديد)
            'expense_category.view', 'expense_category.create', 'expense_category.update', 'expense_category.delete',

            // 7. المستندات والأرشيف
            'document.view', 'document.create', 'document.update', 'document.delete',
            'document.download', // صلاحية إضافية هامة لتحميل الملفات

            // 8. إعدادات عامة
            'setting.view', 'setting.update',
        ];

        // إنشاء الصلاحيات مع تحديد الحارس
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guardName,
            ]);
        }

        // --- إنشاء الأدوار الجديدة ---

        // 1. إنشاء دور "Super Admin"
        // هذا الدور يحصل على كل الصلاحيات تلقائيًا عبر AuthServiceProvider
        Role::firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => $guardName,
        ]);

        // 2. إنشاء دور "Admin" (مدير النظام)
        $adminRole = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => $guardName,
        ]);
        // إعطاء دور "Admin" كل الصلاحيات
        $adminRole->syncPermissions(Permission::where('guard_name', $guardName)->get());


        // 3. إنشاء دور "Data Entry" (مدخل بيانات / محاسب)
        $dataEntryRole = Role::firstOrCreate([
            'name' => 'Data Entry',
            'guard_name' => $guardName,
        ]);
        // إعطاء دور "مدخل بيانات" صلاحيات العرض والإنشاء والتحديث فقط
        // سيتمكن من إنشاء مشاريع وسندات، لكن لن يحذفها
        $dataEntryPermissions = Permission::where('guard_name', $guardName)
            ->where(function ($query) {
                $query->where('name', 'like', '%.view')
                      ->orWhere('name', 'like', '%.create')
                      ->orWhere('name', 'like', '%.update')
                      ->orWhere('name', 'document.download'); // السماح له بتحميل الملفات
            })->pluck('name');
        $dataEntryRole->syncPermissions($dataEntryPermissions);


        // 4. إنشاء دور "Auditor" (مراجع / مشاهد فقط)
        // هذا الدور مناسب للمالك أو الشريك الذي يريد فقط الاطلاع
        $auditorRole = Role::firstOrCreate([
            'name' => 'Auditor',
            'guard_name' => $guardName,
        ]);
        // إعطاء دور "مراجع" صلاحيات العرض فقط
        $auditorPermissions = Permission::where('guard_name', $guardName)
            ->where(function ($query) {
                 $query->where('name', 'like', '%.view')
                       ->orWhere('name', 'document.download');
            })
            ->where('name', '!=', 'dashboard.view') // اختياري: إذا أردت منعه من الداشبورد
            ->pluck('name');
        $auditorRole->syncPermissions($auditorPermissions);
    }
}
