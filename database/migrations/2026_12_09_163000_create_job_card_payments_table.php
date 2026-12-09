<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('part_requisitions', function (Blueprint $table) {
            $table->decimal('unit_price', 10, 2)->nullable();
        });

        DB::table('part_requisitions')
            ->where('status', 'fulfilled')
            ->whereNull('unit_price')
            ->chunkById(100, function ($requisitions): void {
                foreach ($requisitions as $requisition) {
                    $unitPrice = DB::table('parts')
                        ->where('id', $requisition->part_id)
                        ->value('unit_price');

                    if ($unitPrice !== null) {
                        DB::table('part_requisitions')
                            ->where('id', $requisition->id)
                            ->update(['unit_price' => $unitPrice]);
                    }
                }
            });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_card_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_number')->unique();
            $table->string('method');
            $table->string('channel')->nullable();
            $table->string('status');
            $table->decimal('amount', 12, 2);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('description');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_items');
        Schema::dropIfExists('payments');

        Schema::table('part_requisitions', function (Blueprint $table) {
            $table->dropColumn('unit_price');
        });
    }
};
