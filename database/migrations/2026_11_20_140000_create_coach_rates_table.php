<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-13, BR-34. Harga per peserta per jam menurut jumlah peserta; tarif terbaru dengan effective_from <= tanggal sesi berlaku.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coach_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('participants'); // 1-4
            $table->unsignedBigInteger('price_per_participant_per_hour');
            $table->date('effective_from');
            $table->timestamps();

            $table->unique(['coach_id', 'participants', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_rates');
    }
};
