<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_links_to_sections_for_the_signed_in_users_role(): void
    {
        foreach (['admin', 'inventory_manager', 'mechanic', 'customer'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $workspaces = [
            ['admin', 'admin.dashboard', 'admin-applications', 'inventory-parts'],
            ['inventory_manager', 'inventory.dashboard', 'inventory-requisitions', 'admin-applications'],
            ['mechanic', 'mechanic.dashboard', 'mechanic-jobs', 'admin-applications'],
            ['customer', 'customer.dashboard', 'customer-service-history', 'admin-applications'],
        ];

        foreach ($workspaces as [$role, $route, $section, $otherRoleSection]) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $response = $this->actingAs($user)->get(route($route));

            $response->assertOk()
                ->assertSee(route($route).'#'.$section, false)
                ->assertDontSee('#'.$otherRoleSection, false)
                ->assertSee('Open workspace menu', false)
                ->assertSee('workspace-sidebar-mobile', false);
        }
    }
}
