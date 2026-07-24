<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('internal_meeting_request_activities')) {
            return;
        }

        Schema::create('internal_meeting_request_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_meeting_request_id')
                ->constrained('internal_meeting_requests')
                ->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['internal_meeting_request_id', 'created_at'], 'internal_request_activity_timeline_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_meeting_request_activities');
    }
};
