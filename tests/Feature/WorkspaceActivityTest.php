<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WorkspaceActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkspaceActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_open_only_their_own_activity_and_mark_all_read(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $activity = app(WorkspaceActivity::class);
        $activity->notifyUser(
            $customer,
            'Repair progress updated',
            'Your vehicle is now in progress.',
            '/customer/dashboard#customer-repairs',
            'jobs',
        );
        $activity->notifyUser(
            $customer,
            'Appointment confirmed',
            'Your service booking is confirmed.',
            '/customer/dashboard#customer-appointments',
            'appointments',
        );
        $activity->notifyUser(
            $otherCustomer,
            'Private update',
            'This belongs to another customer.',
            '/customer/dashboard',
            'jobs',
        );

        $firstActivity = $customer->notifications()->oldest()->firstOrFail();
        $this->actingAs($otherCustomer)
            ->post(route('workspace-notifications.open', $firstActivity->id))
            ->assertNotFound();

        $this->assertNull($firstActivity->fresh()->read_at);

        $this->actingAs($customer)
            ->get(route('workspace-activity.index'))
            ->assertOk()
            ->assertSee('Activity center')
            ->assertSee('Repair progress updated')
            ->assertSee('Appointment confirmed');

        $this->actingAs($customer)
            ->post(route('workspace-notifications.open', $firstActivity->id))
            ->assertRedirect('/customer/dashboard#customer-repairs');

        $this->assertNotNull($firstActivity->fresh()->read_at);

        $this->post(route('workspace-notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $customer->unreadNotifications()->count());
        $this->assertSame(1, $otherCustomer->unreadNotifications()->count());
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }
}
