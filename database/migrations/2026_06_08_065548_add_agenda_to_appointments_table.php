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
    Schema::table('appointments', function ($table) {
        $table->text('agenda')->nullable();
    });
}

public function down(): void
{
    Schema::table('appointments', function ($table) {
        $table->dropColumn('agenda');
    });
}
};
