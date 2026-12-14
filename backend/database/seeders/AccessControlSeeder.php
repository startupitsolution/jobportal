<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        // ── Permissions ──────────────────────────────────────────────
        $permissions = [
            // User & access management
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.suspend',
            'roles.manage', 'permissions.manage', 'staff.manage',
            // Employer & company
            'employers.view', 'employers.verify', 'employers.suspend',
            'companies.view', 'companies.create', 'companies.edit', 'companies.delete', 'companies.verify',
            // Jobs
            'jobs.view', 'jobs.create', 'jobs.edit', 'jobs.approve', 'jobs.feature', 'jobs.delete',
            'job-master-data.manage',
            // Recruitment
            'applications.view', 'applications.manage',
            // Content
            'cms.manage', 'blogs.manage', 'pages.manage', 'banners.manage', 'testimonials.manage', 'faqs.manage',
            // Resume builder
            'resume-templates.manage', 'resume-settings.manage',
            // Billing
            'plans.manage', 'subscriptions.manage', 'payments.view', 'payments.refund', 'coupons.manage', 'invoices.view',
            // Marketing & comms
            'notifications.send', 'campaigns.manage', 'messaging.moderate',
            // Support & moderation
            'support.manage', 'reports.moderate', 'enquiries.manage',
            // Reports & system
            'reports.view', 'reports.export', 'settings.manage', 'feature-flags.manage',
            'app-management.manage', 'audit-logs.view', 'system.manage',
        ];

        foreach ($permissions as $name) {
            [$group] = explode('.', $name);
            Permission::firstOrCreate(
                ['name' => $name],
                ['display_name' => ucwords(str_replace(['-', '_', '.'], ' ', $name)), 'group' => $group]
            );
        }

        // ── Roles ────────────────────────────────────────────────────
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin'], [
            'display_name' => 'Super Admin', 'is_system' => true,
            'description' => 'Full platform access',
        ]);
        $superAdmin->permissions()->sync(Permission::pluck('id'));

        $staffRoles = [
            'hr-support' => ['HR Support', ['users.view', 'employers.view', 'applications.view', 'support.manage']],
            'content-manager' => ['Content Manager', ['cms.manage', 'blogs.manage', 'pages.manage', 'banners.manage', 'faqs.manage']],
            'finance-manager' => ['Finance Manager', ['payments.view', 'payments.refund', 'invoices.view', 'plans.manage', 'subscriptions.manage', 'reports.view', 'reports.export']],
            'job-moderator' => ['Job Moderator', ['jobs.view', 'jobs.approve', 'jobs.edit', 'reports.moderate', 'companies.view']],
            'support-executive' => ['Support Executive', ['support.manage', 'enquiries.manage', 'users.view']],
            'marketing-manager' => ['Marketing Manager', ['campaigns.manage', 'notifications.send', 'coupons.manage', 'banners.manage']],
        ];

        foreach ($staffRoles as $name => [$label, $perms]) {
            $role = Role::firstOrCreate(['name' => $name], [
                'display_name' => $label, 'is_system' => true,
            ]);
            $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id'));
        }

        Role::firstOrCreate(['name' => 'employer'], ['display_name' => 'Employer', 'is_system' => true]);
        Role::firstOrCreate(['name' => 'candidate'], ['display_name' => 'Candidate', 'is_system' => true]);

        // ── Super admin user ─────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@jobportal.local'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('Admin@123'),
                'user_type' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $admin->roles()->syncWithoutDetaching([$superAdmin->id]);
    }
}
