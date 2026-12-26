<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('key', 10)->unique();
            $table->string('name');
            $table->text('objective')->nullable();
            $table->unsignedInteger('team_size');
            $table->unsignedInteger('duration_weeks');
            $table->boolean('has_external_customer')->default(false);
            $table->boolean('has_contract')->default(false);
            $table->string('criticality')->default('medium');
            $table->string('suggested_profile')->default('standard');
            $table->string('profile')->default('standard');
            $table->string('status')->default('draft');
            $table->unsignedInteger('next_item_number')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'profile']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
