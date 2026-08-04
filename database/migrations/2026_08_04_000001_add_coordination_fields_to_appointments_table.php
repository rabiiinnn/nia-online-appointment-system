<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('source', 30)->default('online')->after('status')->index();
            $table->foreignId('created_by')->nullable()->after('user_id')
                ->constrained('users')->nullOnDelete();
            $table->string('authorized_by')->nullable()->after('source');
            $table->text('visitor_instructions')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropIndex(['source']);
            $table->dropColumn([
                'source',
                'created_by',
                'authorized_by',
                'visitor_instructions',
            ]);
        });
    }
};
