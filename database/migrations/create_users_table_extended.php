<?php
// Run: php artisan migrate
// This extends the base users table with NIA-specific fields.
// Add this AFTER the default users migration.
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->foreignId('department_id')->nullable()->after('phone')
                  ->constrained()->onDelete('set null');
            $table->string('designation')->nullable()->after('department_id');
            $table->boolean('is_active')->default(true)->after('designation');
        });
    }
 
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn(['phone', 'department_id', 'designation', 'is_active']);
        });
    }
};
 