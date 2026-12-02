<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_shows_public_navigation_to_guests(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('Create account')
            ->assertSee('Sample fleet')
            ->assertDontSee('Open my miners')
            ->assertDontSee('Sign out');
    }

    public function test_the_landing_page_shows_workspace_navigation_to_signed_in_users(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Open my miners')
            ->assertSee('Profile')
            ->assertSee('Security settings')
            ->assertSee('Sign out')
            ->assertDontSee('Create account');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
