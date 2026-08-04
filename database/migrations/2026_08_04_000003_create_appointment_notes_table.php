<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', [
                'coordination',
                'briefing',
                'officer_private',
                'visitor_instruction',
                'meeting_outcome',
                'follow_up',
            ]);
            $table->text('body');
            $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['appointment_id', 'type', 'created_at'], 'appointment_note_timeline');
            $table->index(['recipient_id', 'completed_at', 'due_date'], 'appointment_follow_up_queue');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_notes');
    }
};
