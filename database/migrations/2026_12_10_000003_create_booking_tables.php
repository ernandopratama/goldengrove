<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Jadwal dan booking aplikasi v6 (D-047). Uang dalam Rupiah bulat, disimpan sebagai snapshot per sesi (BR-39).
// Nama `booking_sessions` karena `sessions` sudah dipakai session login Laravel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('code', 12)->unique();
            $table->string('full_name');
            $table->string('phone', 20)->nullable()->index();
            $table->string('pricing_scheme', 10)->default('standard');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('code', 8)->unique();
            $table->string('customer_id', 36);
            $table->string('class_type_id', 36);
            $table->string('channel', 20)->default('direct');
            $table->string('pricing_scheme', 10)->default('standard');
            $table->string('discount_reason_id', 36)->nullable();
            $table->text('notes')->nullable();
            $table->string('created_by');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->foreign('class_type_id')->references('id')->on('class_types');
        });

        Schema::create('booking_sessions', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('booking_id', 36);
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('court_id', 36)->nullable();
            $table->string('coach_id', 36)->nullable();
            $table->string('ballboy_id', 36)->nullable();
            $table->boolean('needs_ballboy')->default(false);
            $table->string('status', 12)->default('scheduled');
            $table->unsignedSmallInteger('participant_count')->default(1);
            $table->unsignedInteger('court_fee_list');
            $table->unsignedInteger('coaching_fee_list');
            $table->decimal('court_discount_pct', 5, 2)->default(0);
            $table->decimal('coaching_discount_pct', 5, 2)->default(0);
            $table->unsignedInteger('court_fee_net');
            $table->unsignedInteger('coaching_fee_net');
            $table->unsignedInteger('addon_total')->default(0);
            $table->unsignedInteger('coach_commission')->default(0);
            $table->unsignedInteger('ballboy_commission')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            // Sesi yang dihapus disimpan sebagai jejak.
            $table->softDeletes();
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->foreign('court_id')->references('id')->on('courts');
            $table->foreign('coach_id')->references('id')->on('staff');
            $table->foreign('ballboy_id')->references('id')->on('staff');
            $table->index(['session_date', 'court_id']);
            $table->index(['session_date', 'coach_id']);
        });

        Schema::create('booking_session_customer', function (Blueprint $table) {
            $table->string('booking_session_id', 36);
            $table->string('customer_id', 36);
            $table->primary(['booking_session_id', 'customer_id']);
            $table->foreign('booking_session_id')->references('id')->on('booking_sessions')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers');
        });
    }

    public function down(): void
    {
        foreach (['booking_session_customer', 'booking_sessions', 'bookings', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
