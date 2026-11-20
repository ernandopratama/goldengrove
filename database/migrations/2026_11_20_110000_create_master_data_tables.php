<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// M03 bagian pertama: master tanpa tanggal berlaku. Tarif, peak hour, paket, diskon, komisi menyusul
// (menunggu OQ-05, OQ-06, OQ-19, A-013).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->boolean('is_off_court')->default(false);
            $table->string('color', 7)->nullable(); // #RRGGBB, FR-07
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('class_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('category', 20); // court_rental | coaching | academy (BR-12)
            $table->unsignedTinyInteger('max_participants');
            $table->unsignedSmallInteger('default_duration_minutes')->default(60);
            $table->unsignedBigInteger('price_per_participant')->default(0);
            $table->boolean('uses_fixed_price')->default(false);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('coaches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('role_title', 100)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('certification', 190)->nullable();
            $table->string('specialization', 190)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 20); // ball_boy
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->boolean('is_channel')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('coaches');
        Schema::dropIfExists('class_types');
        Schema::dropIfExists('courts');
    }
};
