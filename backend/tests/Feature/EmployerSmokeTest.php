<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\EmployerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployerSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function employerWithCompany(): User
    {
        $user = User::factory()->create(['user_type' => 'employer', 'status' => 'active']);
        $company = Company::create([
            'name' => 'Acme Corp',
            'slug' => 'acme-corp-' . Str::random(6),
            'status' => 'active',
            'verification_status' => 'pending',
        ]);
        EmployerProfile::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'is_owner' => true,
        ]);
        return $user;
    }

    /** @return array<string> */
    public static function employerPages(): array
    {
        return [
            '/employer/dashboard',
            '/employer/company',
            '/employer/company/edit',
            '/employer/company/verification',
            '/employer/jobs',
            '/employer/jobs/create',
            '/employer/applicants',
            '/employer/applicants/board',
            '/employer/interviews',
            '/employer/offers',
            '/employer/candidates',
            '/employer/saved-candidates',
            '/employer/talent-pools',
            '/employer/team',
            '/employer/subscription',
            '/employer/invoices',
            '/employer/analytics',
            '/employer/settings',
        ];
    }

    public function test_all_employer_pages_render_ok(): void
    {
        $user = $this->employerWithCompany();
        $failures = [];

        foreach (self::employerPages() as $url) {
            try {
                $status = $this->actingAs($user)->get($url)->status();
            } catch (\Throwable $e) {
                $status = get_class($e) . ': ' . $e->getMessage();
            }
            // jobs/create redirects to the subscription page when the
            // job_posts quota is exhausted (no plan in a fresh test DB).
            $ok = $url === '/employer/jobs/create' ? in_array($status, [200, 302]) : $status === 200;
            if (!$ok) {
                $failures[$url] = $status;
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_job_create_redirects_to_subscription_when_quota_exhausted(): void
    {
        $user = $this->employerWithCompany();
        $this->actingAs($user)->get('/employer/jobs/create')
            ->assertRedirect(route('employer.subscription.index'));
    }

    public function test_employer_dashboard_shows_design_system(): void
    {
        $html = $this->actingAs($this->employerWithCompany())
            ->get('/employer/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('kpi-card', $html);
        $this->assertStringContainsString('qa-tile', $html);
        $this->assertStringContainsString('admin-page-head', $html);
        $this->assertStringContainsString('topbar-search', $html);
    }

    public function test_employer_access_controls(): void
    {
        $this->get('/employer/dashboard')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['user_type' => 'candidate', 'status' => 'active']))
            ->get('/employer/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'status' => 'active']))
            ->get('/employer/dashboard')->assertForbidden();
    }

    public function test_employer_without_company_gets_onboarding(): void
    {
        $user = User::factory()->create(['user_type' => 'employer', 'status' => 'active']);
        $this->actingAs($user)->get('/employer/dashboard')->assertOk();
    }
}
