<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Booking berulang, shift ball boy, dan riwayat reminder aplikasi v6 (D-047).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('customer_id', 36);
            $table->string('class_type_id', 36);
            $table->string('coach_id', 36)->nullable();
            $table->string('court_id', 36)->nullable();
            $table->unsignedTinyInteger('weekday'); // 1 = Senin
            $table->time('start_time');
            $table->time('end_time');
            $table->json('participants');
            $table->unsignedSmallInteger('participant_count')->default(1);
            $table->boolean('use_ballboy')->default(false);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('conflicts')->default(0);
            $table->string('created_by');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->foreign('class_type_id')->references('id')->on('class_types');
        });

        Schema::table('bookings', fn (Blueprint $table) => $table->string('rule_id', 36)->nullable()->index());
        Schema::table('academy_enrollments', fn (Blueprint $table) => $table->json('rule_ids')->nullable());

        Schema::create('ballboy_shifts', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('staff_id', 36);
            $table->date('shift_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unique(['staff_id', 'shift_date']);
            $table->foreign('staff_id')->references('id')->on('staff');
        });

        Schema::create('reminder_log', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('kind', 30);
            $table->string('channel', 20);
            $table->string('customer_id', 36);
            $table->string('session_id', 36)->nullable()->index();
            $table->string('invoice_id', 36)->nullable();
            $table->text('message')->nullable();
            $table->string('sent_by');
            $table->dateTime('sent_at');
            $table->foreign('customer_id')->references('id')->on('customers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_log');
        Schema::dropIfExists('ballboy_shifts');
        Schema::table('academy_enrollments', fn (Blueprint $table) => $table->dropColumn('rule_ids'));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['rule_id']);
            $table->dropColumn('rule_id');
        });
        Schema::dropIfExists('recurring_rules');
    }
};
