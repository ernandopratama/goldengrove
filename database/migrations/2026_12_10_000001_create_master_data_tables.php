<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Data master aplikasi v6 (D-047). Nama kolom mengikuti v6; uang dalam Rupiah bulat.
// ID berupa string supaya data awal bisa punya ID tetap dan baris baru memakai ULID.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('name');
            $table->string('color', 9)->nullable();
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('class_types', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('name');
            $table->string('category', 20);
            $table->unsignedSmallInteger('max_participants');
            $table->unsignedSmallInteger('default_duration_min');
            $table->boolean('uses_coach');
            $table->string('price_basis', 30);
            $table->boolean('allow_coach_flat_price')->default(false);
            $table->boolean('court_included')->default(false);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('name');
            $table->string('role', 20);
            $table->string('phone', 20)->nullable();
            $table->unsignedInteger('flat_session_price')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('discount_reasons', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('name');
        });

        Schema::create('business_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('class_prices', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('class_type_id', 36);
            $table->string('coach_id', 36)->nullable();
            $table->unsignedInteger('price_per_participant');
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->foreign('class_type_id')->references('id')->on('class_types')->cascadeOnDelete();
            $table->foreign('coach_id')->references('id')->on('staff')->cascadeOnDelete();
        });

        Schema::create('court_rates', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('applies_to', 10);
            $table->string('day_type', 10);
            $table->string('band', 10);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('price_per_hour');
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->string('note')->nullable();
            $table->index(['applies_to', 'valid_from']);
        });

        Schema::create('academy_plans', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('name');
            $table->unsignedSmallInteger('sessions_per_month');
            $table->unsignedInteger('standard_price');
            $table->unsignedSmallInteger('duration_months')->default(1);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->string('key', 40)->primary();
            $table->string('description');
            $table->text('body');
            $table->unsignedSmallInteger('sort_order');
        });
    }

    public function down(): void
    {
        foreach (['message_templates', 'academy_plans', 'court_rates', 'class_prices', 'business_settings', 'discount_reasons', 'staff', 'class_types', 'courts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
