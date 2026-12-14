<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['user_type' => 'admin', 'status' => 'active']);
    }

    /** @return array<string> */
    public static function adminPages(): array
    {
        $urls = [
            '/admin', '/admin/design-system',
            '/admin/users', '/admin/users/create',
            '/admin/employers',
            '/admin/companies', '/admin/companies/create', '/admin/company-reviews',
            '/admin/jobs', '/admin/jobs/create', '/admin/job-reports',
            '/admin/applications', '/admin/interviews', '/admin/offers',
            '/admin/resumes', '/admin/resume-templates', '/admin/resume-settings',
            '/admin/subscription-plans', '/admin/subscription-plans/create',
            '/admin/subscriptions', '/admin/coupons',
            '/admin/payments', '/admin/refunds', '/admin/invoices', '/admin/revenue',
            '/admin/cms/homepage-sections', '/admin/cms/pages', '/admin/cms/pages/create',
            '/admin/cms/banners', '/admin/cms/blogs', '/admin/cms/blogs/create',
            '/admin/cms/faqs', '/admin/cms/testimonials', '/admin/cms/career-resources',
            '/admin/cms/newsletter', '/admin/cms/contact-enquiries',
            '/admin/notifications', '/admin/notifications/create', '/admin/notification-templates',
            '/admin/reports',
            '/admin/support-tickets', '/admin/reported-users', '/admin/reported-messages',
            '/admin/website/branding', '/admin/app-management',
            '/admin/roles', '/admin/audit-logs', '/admin/activity-logs',
            '/admin/settings', '/admin/feature-flags',
        ];

        foreach (['categories', 'subcategories', 'industries', 'skills', 'job-types', 'work-modes',
                  'qualifications', 'experience-levels', 'departments', 'designations',
                  'countries', 'states', 'cities'] as $t) {
            $urls[] = "/admin/master-data/$t";
        }
        foreach (['user-registrations', 'job-postings', 'applications', 'revenue',
                  'companies', 'subscriptions', 'top-employers', 'resumes'] as $t) {
            $urls[] = "/admin/reports/$t";
        }

        return $urls;
    }

    public function test_all_admin_pages_render_ok(): void
    {
        $admin = $this->admin();
        $failures = [];

        foreach (self::adminPages() as $url) {
            try {
                $status = $this->actingAs($admin)->get($url)->status();
            } catch (\Throwable $e) {
                $status = get_class($e) . ': ' . $e->getMessage();
            }
            if ($status !== 200) {
                $failures[$url] = $status;
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_admin_dashboard_shows_design_system(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('sidebar-submenu', $html);
        $this->assertStringContainsString('kpi-card', $html);
        $this->assertStringContainsString('qa-tile', $html);
        $this->assertStringContainsString('fullscreenToggle', $html);
        $this->assertStringContainsString('topbar-search', $html);
    }

    public function test_chart_data_endpoint_returns_series(): void
    {
        $res = $this->actingAs($this->admin())->getJson('/admin/dashboard/chart-data?days=7');
        $res->assertOk()->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['labels', 'series']]);
    }

    public function test_guest_and_non_admin_blocked(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['user_type' => 'candidate', 'status' => 'active']))
            ->get('/admin')->assertForbidden();
    }
}
