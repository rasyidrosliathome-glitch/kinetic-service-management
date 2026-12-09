<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Part;
use App\Models\PartRequisition;
use App\Models\ServiceLog;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoWorkshopDataSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('id')->get();

        if ($suppliers->isEmpty()) {
            throw new RuntimeException('Seed workshop suppliers before generating demo inventory.');
        }

        $inventoryManagerId = User::where('email', 'inventory@kinetic.test')->value('id');

        if (! $inventoryManagerId) {
            throw new RuntimeException('Seed the inventory manager before generating demo workshop data.');
        }

        $partTypes = [
            ['category' => 'Filters', 'name' => 'Cabin Air Filter', 'sku' => 'FLT'],
            ['category' => 'Brakes', 'name' => 'Ceramic Brake Pad Set', 'sku' => 'BRK'],
            ['category' => 'Lubricants', 'name' => 'Synthetic Engine Oil', 'sku' => 'OIL'],
            ['category' => 'Electrical', 'name' => 'Maintenance-Free Battery', 'sku' => 'ELE'],
            ['category' => 'Ignition', 'name' => 'Iridium Spark Plug', 'sku' => 'IGN'],
            ['category' => 'Suspension', 'name' => 'Front Shock Absorber', 'sku' => 'SUS'],
            ['category' => 'Fluids', 'name' => 'Long-Life Coolant', 'sku' => 'FLU'],
            ['category' => 'Tyres', 'name' => 'Touring Tyre', 'sku' => 'TYR'],
            ['category' => 'Engine', 'name' => 'Drive Belt', 'sku' => 'ENG'],
            ['category' => 'Accessories', 'name' => 'Wiper Blade Pair', 'sku' => 'ACC'],
        ];
        $brands = ['Apex', 'Northstar', 'Proline', 'Kinetic Select', 'Roadcraft'];
        $demoParts = [];

        for ($index = 1; $index <= 50; $index++) {
            $type = $partTypes[($index - 1) % count($partTypes)];
            $supplier = $suppliers[($index - 1) % $suppliers->count()];
            $sku = sprintf('DEMO-%s-%03d', $type['sku'], $index);

            $demoParts[] = Part::firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => $brands[($index - 1) % count($brands)].' '.$type['name'].' '.sprintf('%02d', $index),
                    'category' => $type['category'],
                    'preferred_supplier_id' => $supplier->id,
                    'stock_quantity' => ($index * 7) % 31,
                    'reorder_threshold' => 5 + ($index % 5),
                    'unit_price' => 18 + (($index * 17) % 420) + (($index % 4) * 0.5),
                ]
            );
        }

        $customerNames = [
            'Nur Aina Hassan',
            'Daniel Wong',
            'Priya Menon',
            'Hafiz Rahman',
            'Sofia Tan',
            'Arjun Kumar',
            'Melissa Goh',
            'Adam Ismail',
            'Chloe Lee',
            'Faris Zain',
        ];
        $customers = [];

        foreach ($customerNames as $index => $name) {
            $email = sprintf('demo.customer%02d@kinetic.test', $index + 1);
            $customer = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password123', 'email_verified_at' => now()]
            );
            $customer->syncRoles(['customer']);
            $customers[] = $customer;
        }

        $technicianAccounts = [
            ['name' => 'Technician Demo', 'email' => 'technician@kinetic.test'],
            ['name' => 'Mei Chen', 'email' => 'mei.chen@kinetic.test'],
            ['name' => 'Irfan Salleh', 'email' => 'demo.technician01@kinetic.test'],
            ['name' => 'Jason Ng', 'email' => 'demo.technician02@kinetic.test'],
            ['name' => 'Nurul Azmi', 'email' => 'demo.technician03@kinetic.test'],
        ];
        $technicians = [];

        foreach ($technicianAccounts as $account) {
            $technician = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => 'password123', 'email_verified_at' => now()]
            );
            $technician->syncRoles(['technician']);
            $technicians[] = $technician;
        }

        $vehicles = [
            ['Toyota', 'Vios'],
            ['Honda', 'City'],
            ['Proton', 'X70'],
            ['Perodua', 'Myvi'],
            ['Mazda', 'CX-5'],
            ['Nissan', 'Almera'],
            ['Mitsubishi', 'Xpander'],
            ['Hyundai', 'Tucson'],
            ['Kia', 'Cerato'],
            ['Subaru', 'XV'],
        ];
        $services = [
            'Periodic maintenance',
            'Brake inspection',
            'Engine diagnostics',
            'Air-conditioning service',
            'Wheel alignment',
        ];
        $demoJobs = [];

        for ($index = 1; $index <= 50; $index++) {
            $customer = $customers[intdiv($index - 1, 5)];
            $vehicleDetails = $vehicles[($index - 1) % count($vehicles)];
            $registration = sprintf('KNT %04d', $index);
            $vehicle = Vehicle::firstOrCreate(
                ['registration_number' => $registration],
                [
                    'user_id' => $customer->id,
                    'brand' => $vehicleDetails[0],
                    'model' => $vehicleDetails[1],
                    'year' => 2017 + ($index % 9),
                    'vin' => sprintf('DEMO-KINETIC-VIN-%04d', $index),
                    'current_mileage' => 18000 + (($index * 1379) % 125000),
                ]
            );

            $scenario = ($index - 1) % 5;
            $service = $services[$scenario];
            $daysFromToday = match ($scenario) {
                0 => -8 - ($index % 35),
                1 => 0,
                2 => 2 + ($index % 12),
                3 => 4 + ($index % 15),
                default => -12 - ($index % 42),
            };
            $appointmentStatus = match ($scenario) {
                0, 4 => 'completed',
                1 => 'in_service',
                2 => 'confirmed',
                default => 'pending',
            };
            $appointment = Appointment::firstOrCreate(
                [
                    'vehicle_id' => $vehicle->id,
                    'service_type' => $service,
                ],
                [
                    'user_id' => $customer->id,
                    'service_bay_id' => null,
                    'scheduled_at' => now()->startOfDay()->addDays($daysFromToday)->setTime(9 + ($index % 8), 0),
                    'notes' => 'Demo booking for workshop workflow review.',
                    'status' => $appointmentStatus,
                ]
            );

            if ($appointmentStatus === 'pending') {
                continue;
            }

            $jobStatus = match ($scenario) {
                0, 4 => 'completed',
                1 => $index % 2 === 0 ? 'quality_check' : 'in_progress',
                default => 'pending',
            };
            $technician = $technicians[intdiv($index - 1, 5) % count($technicians)];
            $jobNumber = sprintf('DEMO-FLEET-JOB-%04d', $index);
            $job = JobCard::firstOrCreate(
                ['job_number' => $jobNumber],
                [
                    'appointment_id' => $appointment->id,
                    'vehicle_id' => $vehicle->id,
                    'technician_id' => $technician->id,
                    'status' => $jobStatus,
                    'diagnosis_notes' => 'Demo inspection notes for '.$service.'.',
                    'labor_notes' => $jobStatus === 'completed' ? 'Inspection and service completed.' : null,
                    'labor_hours' => $jobStatus === 'completed' ? 1.5 : 0,
                    'started_at' => $jobStatus === 'pending'
                        ? null
                        : now()->startOfDay()->addDays($daysFromToday)->setTime(9, 15),
                    'completed_at' => $jobStatus === 'completed'
                        ? now()->startOfDay()->addDays($daysFromToday)->setTime(10, 45)
                        : null,
                ]
            );
            $demoJobs[] = $job;

            if ($jobStatus === 'completed') {
                ServiceLog::firstOrCreate(
                    ['job_card_id' => $job->id],
                    [
                        'vehicle_id' => $vehicle->id,
                        'service_mileage' => $vehicle->current_mileage,
                        'service_summary' => $service,
                        'parts_used_summary' => 'Oil filter and service consumables',
                        'technician_remarks' => 'Vehicle inspected and returned to customer.',
                        'serviced_at' => now()->startOfDay()->addDays($daysFromToday)->toDateString(),
                        'next_service_due_date' => now()->startOfDay()->addDays($daysFromToday)->addMonths(6)->toDateString(),
                        'next_service_due_mileage' => $vehicle->current_mileage + 10000,
                    ]
                );

                $usedPart = $demoParts[$index % count($demoParts)];

                PartRequisition::firstOrCreate(
                    [
                        'job_card_id' => $job->id,
                        'part_id' => $usedPart->id,
                        'requested_by' => $technician->id,
                    ],
                    [
                        'quantity_requested' => 1 + ($index % 2),
                        'status' => 'fulfilled',
                        'processed_by' => $inventoryManagerId,
                        'unit_price' => $usedPart->unit_price,
                        'remarks' => 'Part used for the completed demo service.',
                    ]
                );
            }

            if ($index % 5 === 0) {
                $part = $demoParts[($index - 1) % count($demoParts)];
                $requestStatus = ['pending', 'approved', 'fulfilled', 'rejected'][intdiv($index, 5) % 4];

                PartRequisition::firstOrCreate(
                    [
                        'job_card_id' => $job->id,
                        'part_id' => $part->id,
                        'requested_by' => $technician->id,
                    ],
                    [
                        'quantity_requested' => 1 + ($index % 3),
                        'status' => $requestStatus,
                        'processed_by' => in_array($requestStatus, ['approved', 'fulfilled', 'rejected'], true)
                            ? $inventoryManagerId
                            : null,
                        'unit_price' => $requestStatus === 'fulfilled' ? $part->unit_price : null,
                        'remarks' => 'Demo requisition to show the parts approval workflow.',
                    ]
                );
            }
        }
    }
}
