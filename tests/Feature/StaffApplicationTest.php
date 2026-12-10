<?php

namespace Tests\Feature;

use App\Models\StaffApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Notifications\ResetPassword;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_applicant_can_submit_a_private_staff_application_with_a_resume(): void
    {
        Storage::fake('local');
        $admin = $this->userWithRole('admin');

        $this->get('/')
            ->assertOk()
            ->assertSee('Want to work with us')
            ->assertSee(route('staff-applications.create'));

        $this->get(route('staff-applications.create'))
            ->assertOk()
            ->assertSee('Apply to work with us')
            ->assertSee('Resume')
            ->assertDontSee('Qualifications')
            ->assertDontSee('Relevant experience')
            ->assertDontSee('Cover letter');

        $this->post(route('staff-applications.store'), $this->applicationData())
            ->assertRedirect()
            ->assertSessionHas('status', 'Your application has been submitted for review.');

        $application = StaffApplication::firstOrFail();
        $this->assertSame('pending', $application->status);
        $this->assertSame('mechanic', $application->applied_role);
        $this->assertSame('', $application->qualifications);
        $this->assertCount(1, $application->documents);
        Storage::disk('local')->assertExists($application->documents[0]['path']);
        $this->assertSame(
            'New staff application',
            $admin->notifications()->firstOrFail()->data['title'],
        );

        Role::firstOrCreate(['name' => 'mechanic', 'guard_name' => 'web']);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Staff applications')
            ->assertSee('Candidate Mechanic')
            ->assertSee('Mechanic')
            ->assertSee('Download resume.pdf')
            ->assertDontSee('Qualifications')
            ->assertDontSee('Relevant experience')
            ->assertDontSee('Cover letter');

        $this->get(route('admin.staff-applications.document', [$application, 0]))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=resume.pdf');
    }

    public function test_admin_can_approve_an_application_and_create_the_requested_role_account(): void
    {
        Notification::fake();
        $application = $this->createStaffApplication();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.staff-applications.approve', $application))
            ->assertRedirect()
            ->assertSessionHas('status');

        $application->refresh();
        $account = User::where('email', $application->email)->firstOrFail();

        $this->assertSame('approved', $application->status);
        $this->assertSame($account->id, $application->user_id);
        $this->assertTrue($account->hasRole('mechanic'));
        Notification::assertSentTo($account, ResetPassword::class);
    }

    public function test_admin_can_reject_an_application_without_creating_an_account(): void
    {
        $application = $this->createStaffApplication();
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.staff-applications.reject', $application), [
                'decision_notes' => 'The qualifications do not match this role.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'The staff application was rejected.');

        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertDatabaseMissing('users', ['email' => $application->email]);
    }

    public function test_customer_role_cannot_be_changed_to_a_staff_role(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = $this->userWithRole('customer');

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.users.role', $customer), ['role' => 'mechanic'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('role');

        $this->assertTrue($customer->fresh()->hasRole('customer'));
        $this->assertFalse($customer->fresh()->hasRole('mechanic'));
    }

    public function test_existing_technician_role_assignments_are_migrated_to_mechanic(): void
    {
        $legacyRole = Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);
        $mechanic = User::factory()->create();
        $mechanic->assignRole($legacyRole);

        $migration = require base_path('database/migrations/2026_12_10_071000_rename_technician_terms_to_mechanic.php');
        $migration->up();

        $this->assertTrue($mechanic->fresh()->hasRole('mechanic'));
        $this->assertDatabaseMissing('roles', ['name' => 'technician', 'guard_name' => 'web']);
    }

    public function test_applications_reject_unsupported_resumes(): void
    {
        Storage::fake('local');

        $this->from(route('staff-applications.create'))
            ->post(route('staff-applications.store'), $this->applicationData([
                'resume' => UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream'),
            ]))
            ->assertRedirect(route('staff-applications.create'))
            ->assertSessionHasErrors('resume');

        $this->assertDatabaseCount('staff_applications', 0);
    }

    private function applicationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Candidate Mechanic',
            'email' => 'candidate@example.test',
            'phone' => '+60123456789',
            'date_of_birth' => '1990-05-12',
            'applied_role' => 'mechanic',
            'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ], $overrides);
    }

    private function createStaffApplication(): StaffApplication
    {
        return StaffApplication::create([
            'name' => 'Candidate Mechanic',
            'email' => 'candidate@example.test',
            'phone' => '+60123456789',
            'date_of_birth' => '1990-05-12',
            'applied_role' => 'mechanic',
            'qualifications' => '',
            'documents' => [[
                'path' => 'staff-applications/test/resume.pdf',
                'name' => 'resume.pdf',
            ]],
        ]);
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }
}
