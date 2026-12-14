<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tagihan aplikasi v6 (D-047). Uang dalam Rupiah bulat. Pembayaran tidak pernah dihapus:
// yang berpindah hanya alokasinya (ke sesi, paket, atau saldo customer).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_enrollments', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('customer_id', 36);
            $table->string('plan_id', 36);
            $table->string('batch_label')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('quota');
            $table->unsignedInteger('agreed_price');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->foreign('plan_id')->references('id')->on('academy_plans');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->unsignedInteger('seq')->unique();
            $table->string('number', 24)->unique();
            $table->string('customer_id', 36);
            $table->date('issued_on');
            $table->date('due_on');
            $table->string('status', 8)->default('draft');
            $table->dateTime('wa_sent_at')->nullable();
            $table->string('notes')->nullable();
            $table->string('created_by');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('invoice_id', 36);
            $table->string('session_id', 36)->nullable();
            $table->string('enrollment_id', 36)->nullable();
            $table->string('description');
            $table->unsignedInteger('amount');
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            $table->foreign('session_id')->references('id')->on('booking_sessions')->cascadeOnDelete();
            $table->foreign('enrollment_id')->references('id')->on('academy_enrollments')->cascadeOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('customer_id', 36);
            $table->string('invoice_id', 36)->nullable();
            $table->unsignedInteger('amount');
            $table->string('method', 10);
            $table->dateTime('paid_at')->index();
            $table->string('reference', 100)->nullable();
            $table->string('payer_name', 120)->nullable();
            $table->string('proof_path', 120)->nullable();
            $table->string('created_by');
            $table->timestamps();
            $table->foreign('customer_id')->references('id')->on('customers');
            $table->foreign('invoice_id')->references('id')->on('invoices');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('payment_id', 36);
            $table->string('session_id', 36)->nullable()->index();
            $table->string('enrollment_id', 36)->nullable()->index();
            $table->unsignedInteger('amount');
            $table->foreign('payment_id')->references('id')->on('payments');
        });

        Schema::create('customer_credits', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('customer_id', 36);
            $table->integer('amount');
            $table->string('kind', 30);
            $table->string('note')->nullable();
            $table->string('session_id', 36)->nullable();
            $table->dateTime('created_at');
            $table->foreign('customer_id')->references('id')->on('customers');
        });
    }

    public function down(): void
    {
        foreach (['customer_credits', 'payment_allocations', 'payments', 'invoice_items', 'invoices', 'academy_enrollments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
