<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->unsignedInteger('wip_limit')->nullable();
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_columns');
    }
};
