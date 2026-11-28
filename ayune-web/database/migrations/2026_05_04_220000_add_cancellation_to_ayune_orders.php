<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ayune_orders', function (Blueprint $table) {
            $table->enum('cancelled_by', ['buyer', 'seller'])->nullable()->after('status');
            $table->string('cancel_reason')->nullable()->after('cancelled_by');
            $table->timestamp('cancelled_at')->nullable()->after('cancel_reason');
            $table->text('seller_notes')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('ayune_orders', function (Blueprint $table) {
            $table->dropColumn(['cancelled_by', 'cancel_reason', 'cancelled_at', 'seller_notes']);
        });
    }
};
