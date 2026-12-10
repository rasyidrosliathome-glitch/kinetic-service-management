<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Payment;
use App\Models\ServiceBay;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WorkshopReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_date_filtered_operations_and_payment_reports(): void
    {
        $admin = $this->userWithRole('admin');
        $payment = $this->createPaidPayment();

        $this->actingAs($admin)
            ->get(route('admin.reports', [
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Workshop reports')
            ->assertSee('RM 123.45')
            ->assertSee($payment->receipt_number)
            ->assertSee('Bank transfer - RHB')
            ->assertSee(route('admin.reports.export', [
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]));
    }

    public function test_payment_csv_export_is_filtered_and_spreadsheet_safe(): void
    {
        $admin = $this->userWithRole('admin');
        $payment = $this->createPaidPayment('=HYPERLINK("https://example.test","customer")');

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename=kinetic-workshop-payments-'.now()->toDateString().'-'.now()->toDateString().'.csv');

        $csv = $response->streamedContent();
        $this->assertStringContainsString($payment->receipt_number, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_non_admins_cannot_access_workshop_reports(): void
    {
        $inventoryAssistant = $this->userWithRole('inventory_manager');

        $this->actingAs($inventoryAssistant)
            ->get(route('admin.reports'))
            ->assertForbidden();
    }

    public function test_report_rejects_a_start_date_after_the_end_date(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->from(route('admin.reports'))
            ->get(route('admin.reports', [
                'from' => now()->toDateString(),
                'to' => now()->subDay()->toDateString(),
            ]))
            ->assertRedirect(route('admin.reports'))
            ->assertSessionHasErrors('to');
    }

    private function createPaidPayment(?string $customerName = null): Payment
    {
        $customer = User::factory()->create([
            'name' => $customerName ?? 'Report Customer',
            'email_verified_at' => now(),
        ]);
        $mechanic = $this->userWithRole('mechanic');
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'REPORT-'.$customer->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'current_mileage' => 25000,
        ]);
        $bay = ServiceBay::create(['name' => 'Report Bay '.$customer->id]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'service_bay_id' => $bay->id,
            'scheduled_at' => now(),
            'service_type' => 'Report service',
            'status' => 'completed',
        ]);
        $jobCard = JobCard::create([
            'job_number' => 'REPORT-JOB-'.$customer->id,
            'appointment_id' => $appointment->id,
            'vehicle_id' => $vehicle->id,
            'mechanic_id' => $mechanic->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return Payment::create([
            'job_card_id' => $jobCard->id,
            'user_id' => $customer->id,
            'receipt_number' => 'REPORT-RECEIPT-'.$customer->id,
            'method' => 'online',
            'channel' => 'rhb',
            'status' => 'paid',
            'amount' => 123.45,
            'paid_at' => now(),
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
