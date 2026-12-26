<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key', 32)->unique();
            $table->foreignId('epic_id')->nullable()->constrained('work_items')->nullOnDelete();
            $table->foreignId('sprint_id')->nullable()->constrained('sprints')->nullOnDelete();
            $table->string('type')->default('story');
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->unsignedInteger('story_points')->nullable();
            $table->string('priority')->default('medium');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('todo');
            $table->unsignedInteger('backlog_order')->default(0);
            $table->boolean('needs_triage')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->text('blocked_reason')->nullable();
            $table->foreignId('blocked_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('blocked_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->timestamps();

            $table->index(['project_id', 'backlog_order']);
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'sprint_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_items');
    }
};
