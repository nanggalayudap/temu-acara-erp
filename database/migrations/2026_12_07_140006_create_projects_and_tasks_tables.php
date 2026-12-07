<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('project_number', 40)->unique();
            $table->foreignUuid('agreement_id')->unique()->constrained('agreements')->restrictOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 180);
            $table->date('event_date');
            $table->date('event_end_date')->nullable();
            $table->string('location', 255);
            $table->string('status', 40)->default('planned');
            $table->boolean('dp_verified')->default(false);
            $table->foreignId('dp_bypass_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('dp_bypass_reason')->nullable();
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'event_date']);
            $table->index('manager_id');
            $table->index('name');
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_in_project', 80)->default('staff');
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->uuid('parent_task_id')->nullable();
            $table->uuid('depends_on_task_id')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('assigned_vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('priority', 30)->default('medium');
            $table->string('status', 30)->default('todo');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->date('due_date')->nullable();
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->decimal('vendor_fee', 15, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'status']);
            $table->index(['assigned_user_id', 'status']);
            $table->index(['assigned_vendor_id', 'status']);
            $table->index('due_date');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreign('parent_task_id')->references('id')->on('tasks')->nullOnDelete();
            $table->foreign('depends_on_task_id')->references('id')->on('tasks')->nullOnDelete();
        });

        Schema::create('task_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 30);
            $table->unsignedTinyInteger('progress_percentage');
            $table->text('notes');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['task_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_updates');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('projects');
    }
};
