<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-11, FR-12, BR-30, BR-31. Tarif terbaru dengan effective_from <= tanggal sesi yang berlaku.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('court_rates', function (Blueprint $table) {
            $table->id();
            $table->string('day_type', 10); // weekday | weekend
            $table->string('period', 10); // peak | off_peak
            $table->unsignedBigInteger('price_per_hour');
            $table->date('effective_from');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['day_type', 'period', 'effective_from']);
        });

        Schema::create('peak_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique(); // 1 = Senin ... 7 = Minggu
            $table->time('start_time')->nullable(); // null = tidak ada peak
            $table->time('end_time')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peak_hours');
        Schema::dropIfExists('court_rates');
    }
};
