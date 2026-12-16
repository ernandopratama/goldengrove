<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kotak masuk bukti transfer dari Pintasan iPhone, dan rahasia aplikasi (tidak ikut data usaha yang dibaca staf).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proof_inbox', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('path');
            $table->string('mime', 30);
            $table->timestamp('created_at');
        });

        Schema::create('desk_secrets', function (Blueprint $table) {
            $table->string('name', 50)->primary();
            $table->text('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proof_inbox');
        Schema::dropIfExists('desk_secrets');
    }
};
