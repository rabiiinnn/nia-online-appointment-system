<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->index(['status', 'appointment_date'], 'appointments_status_date_index');
            $table->index(['department_id', 'appointment_date'], 'appointments_department_date_index');
            $table->index(['user_id', 'status'], 'appointments_user_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_status_date_index');
            $table->dropIndex('appointments_department_date_index');
            $table->dropIndex('appointments_user_status_index');
        });
    }
};
