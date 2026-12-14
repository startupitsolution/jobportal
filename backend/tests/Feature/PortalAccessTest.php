<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $type): User
    {
        return User::factory()->create([
            'user_type' => $type,
            'status' => 'active',
        ]);
    }

    public function test_guests_are_redirected_from_portals(): void
    {
        foreach (['/admin', '/employer/dashboard', '/candidate/dashboard'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $this->actingAs($this->makeUser('admin'))->get('/admin')->assertOk();
    }

    public function test_employer_can_access_employer_dashboard(): void
    {
        // Employer without a company gets the no-company screen (still 200).
        $this->actingAs($this->makeUser('employer'))->get('/employer/dashboard')->assertOk();
    }

    public function test_candidate_can_access_candidate_dashboard(): void
    {
        $this->actingAs($this->makeUser('candidate'))->get('/candidate/dashboard')->assertOk();
    }

    public function test_candidate_cannot_access_admin(): void
    {
        $this->actingAs($this->makeUser('candidate'))->get('/admin')->assertForbidden();
    }

    public function test_employer_cannot_access_admin(): void
    {
        $this->actingAs($this->makeUser('employer'))->get('/admin')->assertForbidden();
    }

    public function test_admin_cannot_access_employer_portal(): void
    {
        $this->actingAs($this->makeUser('admin'))->get('/employer/dashboard')->assertForbidden();
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/jobs', '/companies', '/pricing', '/register', '/login'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
