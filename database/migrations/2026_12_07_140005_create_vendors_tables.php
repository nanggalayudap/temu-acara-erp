<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('company_name', 180);
            $table->string('contact_name', 120);
            $table->string('email', 160);
            $table->string('phone', 40);
            $table->string('category', 100);
            $table->text('address')->nullable();
            $table->string('npwp', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->timestamps();

            $table->index(['category', 'is_active']);
            $table->index('company_name');
        });

        Schema::create('vendor_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('service_name', 160);
            $table->string('unit', 40)->default('unit');
            $table->decimal('base_rate', 15, 2);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['vendor_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_services');
        Schema::dropIfExists('vendors');
    }
};
