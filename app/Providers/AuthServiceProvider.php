<?php

namespace App\Providers;

// --- الموديلات والسياسات الأساسية ---
use App\Models\User;
use App\Policies\UserPolicy;
use Spatie\Permission\Models\Role;
use App\Policies\RolePolicy;

// --- الموديلات والسياسات الخاصة بنظام المقاولات ---
use App\Models\Party;
use App\Policies\PartyPolicy;
use App\Models\Project;
use App\Policies\ProjectPolicy;
use App\Models\Transaction;
use App\Policies\TransactionPolicy;
use App\Models\ExpenseCategory;
use App\Policies\ExpenseCategoryPolicy;
use App\Models\Document;
use App\Policies\DocumentPolicy;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 1. المستخدمين والأدوار
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,

        // 2. الجهات (بديلة Company)
        Party::class => PartyPolicy::class,

        // 3. المشاريع
        Project::class => ProjectPolicy::class,

        // 4. الحركات المالية
        Transaction::class => TransactionPolicy::class,

        // 5. تصنيفات المصروفات
        ExpenseCategory::class => ExpenseCategoryPolicy::class,

        // 6. المستندات
        Document::class => DocumentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // هذا الكود يمنح الـ Super Admin صلاحية كاملة على كل شيء
        // Gate::before يتم فحصها قبل أي Policy أخرى
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }
}
