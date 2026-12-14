<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FR-28, FR-29, BR-60, BR-61. Kolom gender dan tanggal lahir belum ada: menunggu OQ-20 (data pribadi minimum).
// Kolom analitik (total sesi, spending, status CRM) tidak disimpan; dihitung (DATABASE §3.3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id(); // ID unik permanen; bukan nama
            $table->string('legacy_code', 20)->nullable(); // ID GG-### lama, hanya referensi
            $table->string('name', 120);
            $table->string('nickname', 60)->nullable();
            $table->string('whatsapp', 20)->nullable()->unique(); // 62xxx
            $table->string('level', 30)->nullable();
            $table->string('member_type', 30)->nullable();
            $table->foreignId('main_coach_id')->nullable()->constrained('coaches')->nullOnDelete();
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });

        Schema::create('player_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->string('alias', 120)->unique();
            $table->string('source', 20)->default('manual'); // legacy_log | manual
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_aliases');
        Schema::dropIfExists('players');
    }
};
