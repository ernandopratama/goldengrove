<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Paket sesi coaching milik customer. Kuota terpakai tidak disimpan: dihitung dari sesi yang memakai paket.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('customer_id', 36);
            $table->string('name', 100);
            $table->unsignedSmallInteger('total_sessions');
            $table->date('expires_on')->nullable();
            $table->string('created_by');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
        });

        Schema::table('booking_sessions', function (Blueprint $table) {
            $table->string('package_id', 36)->nullable()->after('ballboy_id');
            $table->foreign('package_id')->references('id')->on('packages');
        });
    }

    public function down(): void
    {
        Schema::table('booking_sessions', function (Blueprint $table) {
            $table->dropForeign(['package_id']);
            $table->dropColumn('package_id');
        });
        Schema::dropIfExists('packages');
    }
};
