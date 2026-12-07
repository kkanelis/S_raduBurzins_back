<?php

namespace Tests\Feature;

use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_navigation_and_family_overview(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $pendingUser = User::factory()->create([
            'first_name' => 'Līga',
            'last_name' => 'Pērle',
            'is_approved' => false,
        ]);

        SpecialDay::query()->create([
            'user_id' => $admin->id,
            'title' => 'Ģimenes vakars',
            'date' => now()->addDays(3)->toDateString(),
            'repeats' => false,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('fi-theme-switcher')
            ->assertSee('Ģimenes pērles')
            ->assertSee('Svētku dizains')
            ->assertSee('Līga Pērle')
            ->assertSee('Ģimenes vakars')
            ->assertSee('Jaunie ģimenes locekļi')
            ->assertSee('Tuvākie notikumi')
            ->assertSee('Atvērt ģimenes vietni');
    }
}
