<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Part;
use App\Models\PartRequisition;
use App\Models\PurchaseOrder;
use App\Models\ServiceBay;
use App\Models\ServiceLog;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class WorkshopDataSeeder extends Seeder
{
    public function run(): void
    {
        $bays = [];

        foreach ([
            ['name' => 'Bay 1 - General & Oil', 'bay_type' => 'general', 'status' => 'available'],
            ['name' => 'Bay 2 - Diagnostics & Electrical', 'bay_type' => 'diagnostics', 'status' => 'available'],
            ['name' => 'Bay 3 - Undercarriage & Alignment', 'bay_type' => 'alignment', 'status' => 'available'],
            ['name' => 'Bay 4 - Express Service', 'bay_type' => 'general', 'status' => 'available'],
            ['name' => 'Bay 5 - Inspection', 'bay_type' => 'inspection', 'status' => 'maintenance'],
        ] as $bay) {
            $bays[$bay['name']] = ServiceBay::firstOrCreate(['name' => $bay['name']], $bay);
        }

        $suppliers = [];

        foreach ([
            [
                'name' => 'Apex Auto Parts Sdn Bhd',
                'contact_person' => 'Lim Wei Jian',
                'email' => 'orders@apexautoparts.test',
                'phone' => '03-5550-1288',
                'address' => 'Shah Alam, Selangor',
                'is_active' => true,
            ],
            [
                'name' => 'Northstar Motor Supply',
                'contact_person' => 'Farid Iskandar',
                'email' => 'sales@northstarmotor.test',
                'phone' => '03-7788-2450',
                'address' => 'Petaling Jaya, Selangor',
                'is_active' => true,
            ],
            [
                'name' => 'Proline Fluids & Filters',
                'contact_person' => 'Grace Tan',
                'email' => 'orders@prolinefluids.test',
                'phone' => '04-610-8832',
                'address' => 'George Town, Penang',
                'is_active' => true,
            ],
        ] as $supplier) {
            $suppliers[$supplier['name']] = Supplier::firstOrCreate(
                ['name' => $supplier['name']],
                $supplier
            );
        }

        $partRecords = [
            ['sku' => 'PRT-OIL-5W30', 'name' => 'Fully Synthetic 5W-30 Engine Oil (4L)', 'category' => 'Lubricants', 'stock_quantity' => 24, 'reorder_threshold' => 6, 'unit_price' => 135.00, 'supplier' => 'Proline Fluids & Filters'],
            ['sku' => 'PRT-FLT-OIL01', 'name' => 'Universal Spin-On Oil Filter', 'category' => 'Filters', 'stock_quantity' => 4, 'reorder_threshold' => 8, 'unit_price' => 28.00, 'supplier' => 'Apex Auto Parts Sdn Bhd'],
            ['sku' => 'PRT-BRK-PADF', 'name' => 'Front Ceramic Brake Pad Set', 'category' => 'Brakes', 'stock_quantity' => 12, 'reorder_threshold' => 5, 'unit_price' => 165.00, 'supplier' => 'Northstar Motor Supply'],
            ['sku' => 'PRT-PLG-IR01', 'name' => 'Iridium Spark Plug', 'category' => 'Ignition', 'stock_quantity' => 18, 'reorder_threshold' => 6, 'unit_price' => 42.00, 'supplier' => 'Apex Auto Parts Sdn Bhd'],
            ['sku' => 'PRT-TYR-20555', 'name' => 'Touring Tyre 205/55R16', 'category' => 'Tyres', 'stock_quantity' => 8, 'reorder_threshold' => 4, 'unit_price' => 320.00, 'supplier' => 'Northstar Motor Supply'],
            ['sku' => 'PRT-BAT-NS60', 'name' => 'Maintenance-Free Battery NS60', 'category' => 'Electrical', 'stock_quantity' => 2, 'reorder_threshold' => 4, 'unit_price' => 420.00, 'supplier' => 'Northstar Motor Supply'],
            ['sku' => 'PRT-ATF-DIII', 'name' => 'Automatic Transmission Fluid (1L)', 'category' => 'Fluids', 'stock_quantity' => 15, 'reorder_threshold' => 5, 'unit_price' => 48.00, 'supplier' => 'Proline Fluids & Filters'],
            ['sku' => 'PRT-FLT-CAB01', 'name' => 'Cabin Air Filter', 'category' => 'Filters', 'stock_quantity' => 3, 'reorder_threshold' => 5, 'unit_price' => 35.00, 'supplier' => 'Apex Auto Parts Sdn Bhd'],
        ];
        $parts = [];

        foreach ($partRecords as $part) {
            $supplierName = $part['supplier'];
            unset($part['supplier']);

            $parts[$part['sku']] = Part::firstOrCreate(
                ['sku' => $part['sku']],
                $part + ['preferred_supplier_id' => $suppliers[$supplierName]->id]
            );
        }

        $users = User::whereIn('email', [
            'customer@kinetic.test',
            'aisha.rahman@kinetic.test',
            'darren.lim@kinetic.test',
            'kavitha.nair@kinetic.test',
            'technician@kinetic.test',
            'mei.chen@kinetic.test',
            'inventory@kinetic.test',
            'admin@kinetic.test',
        ])->get()->keyBy('email');

        $vehicleRecords = [
            ['registration_number' => 'JQK 3184', 'owner' => 'customer@kinetic.test', 'brand' => 'Toyota', 'model' => 'Vios', 'year' => 2021, 'vin' => 'DEMO-VIN-JQK3184', 'current_mileage' => 58600],
            ['registration_number' => 'WXY 6021', 'owner' => 'customer@kinetic.test', 'brand' => 'Proton', 'model' => 'X70', 'year' => 2023, 'vin' => 'DEMO-VIN-WXY6021', 'current_mileage' => 27400],
            ['registration_number' => 'BNA 8412', 'owner' => 'aisha.rahman@kinetic.test', 'brand' => 'Honda', 'model' => 'City', 'year' => 2020, 'vin' => 'DEMO-VIN-BNA8412', 'current_mileage' => 72100],
            ['registration_number' => 'VCR 2089', 'owner' => 'darren.lim@kinetic.test', 'brand' => 'Perodua', 'model' => 'Myvi', 'year' => 2022, 'vin' => 'DEMO-VIN-VCR2089', 'current_mileage' => 32800],
            ['registration_number' => 'WKM 5413', 'owner' => 'kavitha.nair@kinetic.test', 'brand' => 'Mazda', 'model' => 'Mazda 3', 'year' => 2019, 'vin' => 'DEMO-VIN-WKM5413', 'current_mileage' => 86400],
        ];
        $vehicles = [];

        foreach ($vehicleRecords as $vehicle) {
            $ownerEmail = $vehicle['owner'];
            unset($vehicle['owner']);

            $vehicles[$vehicle['registration_number']] = Vehicle::firstOrCreate(
                ['registration_number' => $vehicle['registration_number']],
                $vehicle + ['user_id' => $users[$ownerEmail]->id]
            );
        }

        $appointmentRecords = [
            [
                'key' => 'maintenance',
                'customer' => 'customer@kinetic.test',
                'registration' => 'JQK 3184',
                'service_type' => '60,000 km periodic maintenance',
                'bay' => 'Bay 1 - General & Oil',
                'days_from_today' => -4,
                'hour' => 9,
                'status' => 'completed',
                'notes' => 'Engine oil and filter replaced; multi-point inspection completed.',
            ],
            [
                'key' => 'brakes',
                'customer' => 'customer@kinetic.test',
                'registration' => 'WXY 6021',
                'service_type' => 'Brake and suspension inspection',
                'bay' => 'Bay 3 - Undercarriage & Alignment',
                'days_from_today' => 0,
                'hour' => 10,
                'status' => 'in_service',
                'notes' => 'Customer reports a vibration while braking at highway speeds.',
            ],
            [
                'key' => 'diagnostics',
                'customer' => 'aisha.rahman@kinetic.test',
                'registration' => 'BNA 8412',
                'service_type' => 'Engine warning light diagnosis',
                'bay' => 'Bay 2 - Diagnostics & Electrical',
                'days_from_today' => 1,
                'hour' => 11,
                'status' => 'confirmed',
                'notes' => 'Check engine light appeared after refuelling.',
            ],
            [
                'key' => 'air-conditioning',
                'customer' => 'darren.lim@kinetic.test',
                'registration' => 'VCR 2089',
                'service_type' => 'Air-conditioning inspection',
                'bay' => 'Bay 4 - Express Service',
                'days_from_today' => 3,
                'hour' => 14,
                'status' => 'pending',
                'notes' => 'Air conditioning is cooling intermittently.',
            ],
            [
                'key' => 'alignment',
                'customer' => 'kavitha.nair@kinetic.test',
                'registration' => 'WKM 5413',
                'service_type' => 'Tyre rotation and wheel alignment',
                'bay' => 'Bay 3 - Undercarriage & Alignment',
                'days_from_today' => 2,
                'hour' => 13,
                'status' => 'in_service',
                'notes' => 'Inspect uneven tyre wear and steering alignment.',
            ],
        ];
        $appointments = [];

        foreach ($appointmentRecords as $record) {
            $appointments[$record['key']] = Appointment::firstOrCreate(
                [
                    'user_id' => $users[$record['customer']]->id,
                    'vehicle_id' => $vehicles[$record['registration']]->id,
                    'service_type' => $record['service_type'],
                ],
                [
                    'service_bay_id' => $bays[$record['bay']]->id,
                    'scheduled_at' => now()->startOfDay()->addDays($record['days_from_today'])->setTime($record['hour'], 0),
                    'status' => $record['status'],
                    'notes' => $record['notes'],
                ]
            );
        }

        $jobRecords = [
            [
                'key' => 'DEMO-JOB-1001',
                'appointment' => 'maintenance',
                'technician' => 'technician@kinetic.test',
                'status' => 'completed',
                'diagnosis_notes' => 'Routine service completed. No additional faults found.',
                'labor_notes' => 'Replaced engine oil and filter; checked brakes, lights, and fluids.',
                'labor_hours' => 1.5,
                'days_ago' => 4,
            ],
            [
                'key' => 'DEMO-JOB-1002',
                'appointment' => 'brakes',
                'technician' => 'technician@kinetic.test',
                'status' => 'in_progress',
                'diagnosis_notes' => 'Front brake pads show uneven wear; inspect rotors before replacement.',
                'labor_notes' => 'Vehicle raised for brake and suspension inspection.',
                'labor_hours' => 0.75,
                'days_ago' => null,
            ],
            [
                'key' => 'DEMO-JOB-1003',
                'appointment' => 'diagnostics',
                'technician' => 'mei.chen@kinetic.test',
                'status' => 'pending',
                'diagnosis_notes' => 'Run a diagnostic scan and verify the fuel-system sensor readings.',
                'labor_notes' => null,
                'labor_hours' => 0,
                'days_ago' => null,
            ],
            [
                'key' => 'DEMO-JOB-1004',
                'appointment' => 'alignment',
                'technician' => 'mei.chen@kinetic.test',
                'status' => 'quality_check',
                'diagnosis_notes' => 'Uneven front tyre wear; alignment adjusted.',
                'labor_notes' => 'Alignment completed; road test pending final sign-off.',
                'labor_hours' => 1.25,
                'days_ago' => null,
            ],
        ];
        $jobCards = [];

        foreach ($jobRecords as $record) {
            $jobCards[$record['key']] = JobCard::firstOrCreate(
                ['job_number' => $record['key']],
                [
                    'appointment_id' => $appointments[$record['appointment']]->id,
                    'vehicle_id' => $appointments[$record['appointment']]->vehicle_id,
                    'technician_id' => $users[$record['technician']]->id,
                    'status' => $record['status'],
                    'diagnosis_notes' => $record['diagnosis_notes'],
                    'labor_notes' => $record['labor_notes'],
                    'labor_hours' => $record['labor_hours'],
                    'started_at' => $record['days_ago'] === null ? null : now()->subDays($record['days_ago'])->setTime(9, 15),
                    'completed_at' => $record['status'] === 'completed' ? now()->subDays($record['days_ago'])->setTime(10, 45) : null,
                ]
            );
        }

        ServiceLog::firstOrCreate(
            ['job_card_id' => $jobCards['DEMO-JOB-1001']->id],
            [
                'vehicle_id' => $jobCards['DEMO-JOB-1001']->vehicle_id,
                'service_mileage' => 58600,
                'service_summary' => '60,000 km periodic maintenance',
                'parts_used_summary' => 'Fully synthetic engine oil, oil filter',
                'technician_remarks' => 'Vehicle passed the multi-point safety inspection.',
                'serviced_at' => now()->subDays(4)->toDateString(),
                'next_service_due_date' => now()->addMonths(6)->toDateString(),
                'next_service_due_mileage' => 68600,
            ]
        );

        foreach ([
            ['part' => 'PRT-OIL-5W30', 'quantity' => 1],
            ['part' => 'PRT-FLT-OIL01', 'quantity' => 1],
        ] as $usedPart) {
            PartRequisition::firstOrCreate(
                [
                    'job_card_id' => $jobCards['DEMO-JOB-1001']->id,
                    'part_id' => $parts[$usedPart['part']]->id,
                    'requested_by' => $users['technician@kinetic.test']->id,
                ],
                [
                    'quantity_requested' => $usedPart['quantity'],
                    'status' => 'fulfilled',
                    'processed_by' => $users['inventory@kinetic.test']->id,
                    'unit_price' => $parts[$usedPart['part']]->unit_price,
                    'remarks' => 'Used during the completed periodic maintenance service.',
                ]
            );
        }

        PartRequisition::firstOrCreate(
            [
                'job_card_id' => $jobCards['DEMO-JOB-1002']->id,
                'part_id' => $parts['PRT-BRK-PADF']->id,
                'requested_by' => $users['technician@kinetic.test']->id,
            ],
            [
                'quantity_requested' => 1,
                'status' => 'pending',
                'remarks' => 'Replace front pads after confirming rotor condition.',
            ]
        );

        PartRequisition::firstOrCreate(
            [
                'job_card_id' => $jobCards['DEMO-JOB-1004']->id,
                'part_id' => $parts['PRT-TYR-20555']->id,
                'requested_by' => $users['mei.chen@kinetic.test']->id,
            ],
            [
                'quantity_requested' => 2,
                'status' => 'approved',
                'processed_by' => $users['inventory@kinetic.test']->id,
                'remarks' => 'Approved for replacement of worn front tyres.',
            ]
        );

        foreach ([
            [
                'po_number' => 'DEMO-PO-1001',
                'part' => 'PRT-FLT-OIL01',
                'supplier' => 'Apex Auto Parts Sdn Bhd',
                'quantity_ordered' => 20,
                'status' => 'pending_approval',
                'expected_days' => 5,
            ],
            [
                'po_number' => 'DEMO-PO-1002',
                'part' => 'PRT-BAT-NS60',
                'supplier' => 'Northstar Motor Supply',
                'quantity_ordered' => 8,
                'status' => 'approved',
                'expected_days' => 3,
            ],
        ] as $purchaseOrder) {
            $part = $parts[$purchaseOrder['part']];
            $supplier = $suppliers[$purchaseOrder['supplier']];

            PurchaseOrder::firstOrCreate(
                ['po_number' => $purchaseOrder['po_number']],
                [
                    'supplier_id' => $supplier->id,
                    'part_id' => $part->id,
                    'created_by' => $users['inventory@kinetic.test']->id,
                    'approved_by' => $purchaseOrder['status'] === 'approved' ? $users['admin@kinetic.test']->id : null,
                    'quantity_ordered' => $purchaseOrder['quantity_ordered'],
                    'total_cost' => $part->unit_price * $purchaseOrder['quantity_ordered'],
                    'status' => $purchaseOrder['status'],
                    'expected_delivery_at' => now()->addDays($purchaseOrder['expected_days']),
                ]
            );
        }
    }
}
