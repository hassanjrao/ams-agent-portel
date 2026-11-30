<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The additional discount AMS gives when confirming is agreed per seat. Keep that rate beside
     * the total it came to (extra_discount = rate x seats) so the booking and its PDF can show both.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('extra_discount_per_seat')->default(0)->after('extra_discount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('extra_discount_per_seat');
        });
    }
};
