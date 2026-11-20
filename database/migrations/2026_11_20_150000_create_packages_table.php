<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-14, BR-36, BR-72. Paket coaching dulu; paket academy (monthly_price) menunggu OQ-18.
// validity_days kosong = belum ada masa berlaku (OQ-19).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('type', 20)->default('coaching');
            $table->unsignedSmallInteger('session_quota')->nullable(); // kosong = custom / tanpa kuota
            $table->decimal('discount_rate', 5, 4)->default(0); // pecahan: 0.05 = 5%
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
