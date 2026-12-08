<?php

namespace Database\Seeders;

use App\Models\Part;
use App\Models\ServiceBay;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class WorkshopDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Bay 1 - General & Oil', 'bay_type' => 'general', 'status' => 'available'],
            ['name' => 'Bay 2 - Diagnostics & Electrical', 'bay_type' => 'diagnostics', 'status' => 'available'],
            ['name' => 'Bay 3 - Undercarriage & Alignment', 'bay_type' => 'alignment', 'status' => 'available'],
        ] as $bay) {
            ServiceBay::firstOrCreate(['name' => $bay['name']], $bay);
        }

        $supplier = Supplier::firstOrCreate(
            ['name' => 'Apex Auto Parts Sdn Bhd'],
            [
                'contact_person' => 'Lim Wei Jian',
                'email' => 'orders@apexautoparts.test',
                'phone' => '03-5550-1288',
                'is_active' => true,
            ]
        );

        foreach ([
            ['sku' => 'PRT-OIL-5W30', 'name' => 'Fully Synthetic 5W-30 Engine Oil (4L)', 'category' => 'Lubricants', 'stock_quantity' => 24, 'reorder_threshold' => 6, 'unit_price' => 135.00],
            ['sku' => 'PRT-FLT-OIL01', 'name' => 'Universal Spin-On Oil Filter', 'category' => 'Filters', 'stock_quantity' => 4, 'reorder_threshold' => 8, 'unit_price' => 28.00],
            ['sku' => 'PRT-BRK-PADF', 'name' => 'Front Ceramic Brake Pad Set', 'category' => 'Brakes', 'stock_quantity' => 12, 'reorder_threshold' => 5, 'unit_price' => 165.00],
        ] as $part) {
            Part::firstOrCreate(
                ['sku' => $part['sku']],
                $part + ['preferred_supplier_id' => $supplier->id]
            );
        }
    }
}