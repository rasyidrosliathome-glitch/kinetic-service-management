<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_part_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('lead_time_days');
            $table->timestamps();

            $table->unique(['supplier_id', 'part_id']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('quoted_unit_price', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('quoted_unit_price');
        });

        Schema::dropIfExists('supplier_part_quotes');
    }
};
