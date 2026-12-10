<?php

namespace Tests\Feature;

use App\Models\Part;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_upload_replace_and_view_their_vehicle_photo(): void
    {
        Storage::fake('local');
        $customer = $this->userWithRole('customer');

        $this->actingAs($customer)
            ->from(route('customer.dashboard'))
            ->post(route('customer.vehicles.store'), [
                'registration_number' => 'ABC123',
                'brand' => 'Toyota',
                'model' => 'Vios',
                'year' => now()->year,
                'vin' => null,
                'current_mileage' => 24000,
                'photo' => UploadedFile::fake()->image('car.jpg'),
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHasNoErrors();

        $vehicle = Vehicle::where('registration_number', 'ABC123')->firstOrFail();
        $originalPhoto = $vehicle->photo_path;

        $this->assertNotNull($originalPhoto);
        Storage::disk('local')->assertExists($originalPhoto);

        $this->post(route('customer.vehicles.photo.update', $vehicle), [
            'photo' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertSessionHasNoErrors();

        $vehicle->refresh();
        $this->assertNotSame($originalPhoto, $vehicle->photo_path);
        Storage::disk('local')->assertMissing($originalPhoto);
        Storage::disk('local')->assertExists($vehicle->photo_path);

        $this->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee(route('vehicles.photo', $vehicle), false)
            ->assertSee('View full-size photo: Photo of Toyota Vios')
            ->assertSee('ABC123')
            ->assertSee('Vehicle photo updated.')
            ->assertSee('role="status"', false);

        $this->get(route('vehicles.photo', $vehicle))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_customer_cannot_view_another_customers_vehicle_photo(): void
    {
        Storage::fake('local');
        $owner = $this->userWithRole('customer');
        $vehicle = Vehicle::forceCreate([
            'user_id' => $owner->id,
            'registration_number' => 'OWN123',
            'brand' => 'Honda',
            'model' => 'Civic',
            'year' => now()->year,
            'current_mileage' => 1000,
            'photo_path' => UploadedFile::fake()->image('car.jpg')->store('vehicle-photos', 'local'),
        ]);
        $otherCustomer = $this->userWithRole('customer');

        $this->actingAs($otherCustomer)
            ->get(route('vehicles.photo', $vehicle))
            ->assertForbidden();

        $this->post(route('customer.vehicles.photo.update', $vehicle), [
            'photo' => UploadedFile::fake()->image('not-their-car.jpg'),
        ])->assertForbidden();
    }

    public function test_inventory_manager_can_upload_a_part_photo_and_mechanic_can_view_it(): void
    {
        Storage::fake('local');
        $inventoryManager = $this->userWithRole('inventory_manager');
        $part = Part::forceCreate([
            'sku' => 'PART-001',
            'name' => 'Brake Pad',
            'category' => 'Brakes',
            'stock_quantity' => 8,
            'reorder_threshold' => 2,
            'unit_price' => 45.50,
        ]);

        $this->actingAs($inventoryManager)
            ->post(route('inventory.parts.photo.update', $part), [
                'photo' => UploadedFile::fake()->image('brake-pad.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $part->refresh();
        $this->assertNotNull($part->photo_path);
        Storage::disk('local')->assertExists($part->photo_path);

        $this->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertSee(route('inventory.parts.photo', $part), false)
            ->assertSee('View full-size photo: Brake Pad');

        $mechanic = $this->userWithRole('mechanic');

        $this->actingAs($mechanic)
            ->get(route('inventory.parts.photo', $part))
            ->assertOk();

        $customer = $this->userWithRole('customer');

        $this->actingAs($customer)
            ->post(route('inventory.parts.photo.update', $part), [
                'photo' => UploadedFile::fake()->image('unauthorized.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_non_image_uploads_are_rejected(): void
    {
        $customer = $this->userWithRole('customer');

        $this->actingAs($customer)
            ->post(route('customer.vehicles.store'), [
                'registration_number' => 'BAD123',
                'brand' => 'Test',
                'model' => 'Car',
                'year' => now()->year,
                'vin' => null,
                'current_mileage' => 0,
                'photo' => UploadedFile::fake()->create('not-an-image.txt', 2, 'text/plain'),
            ])
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('vehicles', ['registration_number' => 'BAD123']);
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
