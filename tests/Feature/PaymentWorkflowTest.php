<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_complete_demo_card_payment_and_download_an_itemized_receipt(): void
    {
        $customer = $this->userWithRole('customer');
        $jobCard = $this->completedJobFor($customer);

        $this->actingAs($customer)
            ->post(route('customer.payments.store', $jobCard), [
                'method' => 'card',
                'channel' => 'credit',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Demo payment completed. No real funds were charged.');

        $payment = Payment::where('job_card_id', $jobCard->id)->firstOrFail();

        $this->assertSame('paid', $payment->status);
        $this->assertSame('170.00', $payment->amount);
        $this->assertDatabaseCount('payment_items', 2);

        $receipt = $this->get(route('customer.payments.receipt', $payment));
        $receipt->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=receipt-'.$payment->receipt_number.'.html');

        $receiptContent = $receipt->streamedContent();
        $this->assertStringContainsString('TEST 1001', $receiptContent);
        $this->assertStringContainsString('Brake and suspension inspection', $receiptContent);
        $this->assertStringContainsString('Front brake pad set', $receiptContent);
        $this->assertStringContainsString('RM 170.00', $receiptContent);
        $this->assertStringContainsString('no real funds were collected', $receiptContent);
    }

    public function test_cash_payment_requires_admin_confirmation_before_a_receipt_is_available(): void
    {
        $customer = $this->userWithRole('customer');
        $jobCard = $this->completedJobFor($customer);

        $this->actingAs($customer)
            ->post(route('customer.payments.store', $jobCard), ['method' => 'cash'])
            ->assertRedirect();

        $payment = Payment::where('job_card_id', $jobCard->id)->firstOrFail();
        $this->assertSame('awaiting_cash_confirmation', $payment->status);

        $this->get(route('customer.payments.receipt', $payment))->assertNotFound();

        $admin = $this->userWithRole('admin');
        $this->actingAs($admin)
            ->patch(route('admin.payments.confirm-cash', $payment))
            ->assertRedirect()
            ->assertSessionHas('status', 'Cash payment confirmed. The customer can now download their receipt.');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->actingAs($customer)
            ->get(route('customer.payments.receipt', $payment))
            ->assertOk();
    }

    public function test_customer_cannot_pay_or_download_a_receipt_for_another_customers_job(): void
    {
        $owner = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $jobCard = $this->completedJobFor($owner);

        $this->actingAs($otherCustomer)
            ->post(route('customer.payments.store', $jobCard), [
                'method' => 'card',
                'channel' => 'debit',
            ])
            ->assertNotFound();

        $payment = Payment::create([
            'job_card_id' => $jobCard->id,
            'user_id' => $owner->id,
            'receipt_number' => 'KIN-TEST-RECEIPT',
            'method' => 'cash',
            'status' => 'paid',
            'amount' => 170,
            'paid_at' => now(),
        ]);

        $this->get(route('customer.payments.receipt', $payment))->assertNotFound();
    }

    private function completedJobFor(User $customer): JobCard
    {
        $technician = User::factory()->create(['email_verified_at' => now()]);
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'TEST 1001',
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'current_mileage' => 25000,
        ]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'scheduled_at' => now()->subDay(),
            'service_type' => 'Brake and suspension inspection',
            'status' => 'completed',
        ]);
        $jobCard = JobCard::create([
            'job_number' => 'TEST-PAYMENT-'.$customer->id,
            'appointment_id' => $appointment->id,
            'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id,
            'status' => 'completed',
            'labor_hours' => 1.5,
            'completed_at' => now(),
        ]);
        $partId = DB::table('parts')->insertGetId([
            'sku' => 'TEST-PAD-'.$customer->id,
            'name' => 'Front brake pad set',
            'category' => 'Brakes',
            'stock_quantity' => 5,
            'reorder_threshold' => 2,
            'unit_price' => 25,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('part_requisitions')->insert([
            'job_card_id' => $jobCard->id,
            'part_id' => $partId,
            'requested_by' => $technician->id,
            'processed_by' => $technician->id,
            'quantity_requested' => 2,
            'unit_price' => 25,
            'status' => 'fulfilled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $jobCard;
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }
}
