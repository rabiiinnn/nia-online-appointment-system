<?php
// REPLACE your existing create_visitors_table migration with this.
// Added citizenship_no and address for Nepal context.
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('citizenship_no', 50)->nullable(); // Nepal citizenship number
            $table->string('company_name')->nullable();
            $table->string('address')->nullable(); // District/Province
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};