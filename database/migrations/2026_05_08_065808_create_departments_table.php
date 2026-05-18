<?php
// REPLACE your existing create_departments_table migration with this.
// Fix: down() now correctly drops 'departments'
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique()->nullable(); // e.g. "INS", "LIC"
            $table->text('description')->nullable();
            $table->time('working_start')->nullable();
            $table->time('working_end')->nullable();
            $table->unsignedTinyInteger('slot_duration')->default(30); // minutes per slot
            $table->unsignedTinyInteger('max_appointments_per_day')->default(20);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};