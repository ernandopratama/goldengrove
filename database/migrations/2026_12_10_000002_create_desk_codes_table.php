<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desk_codes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('role', 20);
            // HMAC-SHA256 dari kode 6 angka dengan APP_KEY; kode asli tidak disimpan.
            $table->char('code_hash', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desk_codes');
    }
};
