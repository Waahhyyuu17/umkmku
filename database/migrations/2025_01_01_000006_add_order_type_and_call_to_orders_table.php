<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // 'dine_in' = makan/minum di meja, 'takeaway' = bawa pulang
            $table->string('order_type')->default('dine_in')->after('dining_table_id');
            $table->timestamp('called_at')->nullable()->after('done_at');
            $table->unsignedInteger('call_count')->default(0)->after('called_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'called_at', 'call_count']);
        });
    }
};
