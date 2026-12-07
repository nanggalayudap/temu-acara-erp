<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('agreement_number', 40)->unique();
            $table->foreignUuid('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignUuid('quotation_id')->unique()->constrained('quotations')->restrictOnDelete();
            $table->unsignedInteger('quotation_version');
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 40)->default('active');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('dp_percentage', 5, 2)->default(30.00);
            $table->decimal('dp_amount', 15, 2);
            $table->text('terms_and_conditions');
            $table->foreignId('accepted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('accepted_at');
            $table->json('acceptance_metadata')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index('status');
        });

        Schema::create('agreement_amendments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agreement_id')->constrained('agreements')->cascadeOnDelete();
            $table->string('amendment_number', 40)->unique();
            $table->string('title', 180);
            $table->text('description');
            $table->decimal('amount_delta', 15, 2)->default(0);
            $table->decimal('new_total_amount', 15, 2);
            $table->string('status', 40)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['agreement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agreement_amendments');
        Schema::dropIfExists('agreements');
    }
};
