<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $table->string('code');                  // "001", "002" (reset harian)
            $table->unsignedInteger('daily_number'); // 1, 2, 3 ... untuk sorting
            $table->date('business_date');           // tanggal reset nomor

            // Status DAPUR: pending -> cooking -> done
            $table->string('kitchen_status')->default('pending');
            // Status BAYAR: unpaid -> paid
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_method')->nullable(); // 'dummy_online' / 'cashier'

            $table->unsignedInteger('total')->default(0);
            $table->string('customer_name')->nullable();
            $table->text('note')->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cooking_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();

            $table->index(['business_date', 'daily_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
