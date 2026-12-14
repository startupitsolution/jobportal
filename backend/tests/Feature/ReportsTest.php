<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['user_type' => 'admin', 'status' => 'active']);
    }

    public function test_admin_can_view_reports_index(): void
    {
        $this->actingAs($this->admin())->get('/admin/reports')->assertOk();
    }

    public function test_analytics_json_endpoint(): void
    {
        $response = $this->actingAs($this->admin())
            ->getJson('/admin/reports/analytics-data?preset=last7');

        $response->assertOk()
            ->assertJsonStructure(['range', 'updated_at', 'kpis', 'charts']);
        $this->assertCount(8, $response->json('kpis'));
    }

    public function test_all_report_modules_render(): void
    {
        $admin = $this->admin();
        foreach ([
            'user-registrations', 'job-postings', 'applications', 'revenue',
            'companies', 'subscriptions', 'top-employers', 'resumes',
        ] as $type) {
            $this->actingAs($admin)->get("/admin/reports/{$type}")->assertOk();
        }
    }

    public function test_unknown_report_type_404s(): void
    {
        $this->actingAs($this->admin())->get('/admin/reports/nonexistent')->assertNotFound();
    }

    public function test_csv_export(): void
    {
        $response = $this->actingAs($this->admin())
            ->get('/admin/reports/user-registrations/export?format=csv');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_xls_export(): void
    {
        $response = $this->actingAs($this->admin())
            ->get('/admin/reports/revenue/export?format=xls');

        $response->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));
    }

    public function test_pdf_export(): void
    {
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('dompdf not installed');
        }
        $response = $this->actingAs($this->admin())
            ->get('/admin/reports/applications/export?format=pdf');

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_print_export(): void
    {
        $response = $this->actingAs($this->admin())
            ->get('/admin/reports/companies/export?format=print');

        $response->assertOk();
    }

    public function test_filters_and_pagination_params_accepted(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/reports/user-registrations?q=test&user_type=candidate&status=active&sort=name&dir=asc')
            ->assertOk();
    }

    public function test_non_admin_cannot_access_reports(): void
    {
        $candidate = User::factory()->create(['user_type' => 'candidate', 'status' => 'active']);
        $this->actingAs($candidate)->get('/admin/reports')->assertForbidden();
        $this->actingAs($candidate)->get('/admin/reports/user-registrations/export')->assertForbidden();
    }

    public function test_guest_redirected(): void
    {
        $this->get('/admin/reports')->assertRedirect(route('login'));
    }
}
