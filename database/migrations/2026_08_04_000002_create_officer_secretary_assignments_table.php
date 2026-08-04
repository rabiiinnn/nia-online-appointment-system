<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('officer_secretary_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('officer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('secretary_id')->constrained('users')->cascadeOnDelete();
            $table->enum('assignment_type', ['primary', 'backup'])->default('primary');
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();

            $table->unique(['officer_id', 'secretary_id'], 'officer_secretary_unique');
            $table->index(['secretary_id', 'is_active'], 'secretary_active_assignments');
            $table->index(['officer_id', 'is_active'], 'officer_active_secretaries');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('officer_secretary_assignments');
    }
};
