<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Booking yang dibuat pelanggan sendiri (D-052): cara bayar, status, dan batas waktu slot ditahan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_orders', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('token', 64)->unique();
            $table->string('booking_id', 36);
            $table->string('method', 10);
            $table->string('status', 20)->index();
            $table->unsignedInteger('amount');
            $table->string('proof_path')->nullable();
            $table->string('payment_url', 500)->nullable();
            $table->timestamp('expires_at');
            $table->string('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->foreign('booking_id')->references('id')->on('bookings');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_orders');
    }
};
