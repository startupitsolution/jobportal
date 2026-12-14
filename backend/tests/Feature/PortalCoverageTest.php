<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_pages_render_ok(): void
    {
        $urls = [
            '/',
            '/jobs', '/remote-jobs', '/fresher-jobs', '/internship-jobs',
            '/featured-jobs', '/high-salary-jobs',
            '/companies', '/candidates',
            '/resume-builder', '/pricing',
            '/blogs', '/career-resources', '/interview-preparation', '/salary-guide',
            '/contact', '/help-center', '/faqs',
            '/login', '/register', '/forgot-password',
        ];

        $failures = [];
        foreach ($urls as $url) {
            try {
                $status = $this->get($url)->status();
            } catch (\Throwable $e) {
                $status = get_class($e) . ': ' . $e->getMessage();
            }
            if ($status !== 200) {
                $failures[$url] = $status;
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_sitemap_xml_renders(): void
    {
        $res = $this->get('/sitemap.xml');
        $res->assertOk();
        $this->assertStringContainsString('<urlset', $res->getContent());
    }

    public function test_all_candidate_pages_render_ok(): void
    {
        $user = User::factory()->create(['user_type' => 'candidate', 'status' => 'active']);

        $urls = [
            '/candidate/dashboard',
            '/candidate/profile', '/candidate/profile/edit',
            '/candidate/resumes',
            '/candidate/resume-builder', '/candidate/resume-builder/templates',
            '/candidate/applications',
            '/candidate/saved-jobs', '/candidate/followed-companies', '/candidate/recommended-jobs',
            '/candidate/interviews', '/candidate/offers',
            '/candidate/job-alerts',
            '/candidate/subscription', '/candidate/payments',
            '/candidate/settings',
        ];

        $failures = [];
        foreach ($urls as $url) {
            try {
                $status = $this->actingAs($user)->get($url)->status();
            } catch (\Throwable $e) {
                $status = get_class($e) . ': ' . $e->getMessage();
            }
            if ($status !== 200) {
                $failures[$url] = $status;
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_shared_auth_pages_render_ok(): void
    {
        $user = User::factory()->create(['user_type' => 'candidate', 'status' => 'active']);
        foreach (['/notifications', '/messages'] as $url) {
            $status = $this->actingAs($user)->get($url)->status();
            $this->assertSame(200, $status, "Failed on $url");
        }
    }
}
