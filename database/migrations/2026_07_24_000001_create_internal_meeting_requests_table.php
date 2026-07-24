<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('internal_meeting_requests')) {
            return;
        }

        Schema::create('internal_meeting_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('meeting_date');
            $table->time('meeting_time')->nullable();
            $table->string('subject');
            $table->text('agenda');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 30)->default('pending');
            $table->text('remarks')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['target_department_id', 'status'], 'internal_requests_department_status_index');
            $table->index(['target_user_id', 'status'], 'internal_requests_target_status_index');
            $table->index(['requester_id', 'status'], 'internal_requests_requester_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_meeting_requests');
    }
};
