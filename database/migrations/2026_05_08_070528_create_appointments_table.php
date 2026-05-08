<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        
Schema::create('appointments', function (Blueprint $table) {
           $table->id();

           $table->string('appointment_code')->unique();

           $table->foreignId('visitor_id')
                 ->constrained()
                 ->onDelete('cascade');

           $table->foreignId('department_id')
                 ->constrained()
                 ->onDelete('cascade');

           $table->foreignId('user_id')
                 ->nullable()
                 ->constrained()
                 ->onDelete('set null');

           $table->date('appointment_date');

           $table->time('appointment_time');

           $table->string('status')->default('pending');

           $table->text('purpose')->nullable();

$table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
