<?php
// REPLACE your existing create_appointments_table migration with this.
// Fix: added notes, rescheduled_from; down() now drops 'appointments'
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('appointment_code', 20)->unique(); // e.g. NIA-2026-00001
            $table->foreignId('visitor_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // assigned staff
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->enum('status', [
                'pending',
                'confirmed',
                'rescheduled',
                'completed',
                'cancelled',
                'no_show',
            ])->default('pending');
            $table->text('purpose')->nullable();
            $table->text('notes')->nullable(); // admin/staff internal notes
            $table->foreignId('rescheduled_from')->nullable()  // links to original if rescheduled
                  ->references('id')->on('appointments')->onDelete('set null');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};