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
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->json('days_of_week'); // JSON array of days [0,1,2,3,4] for Sunday-Thursday
            $table->time('start_time'); // Business start time (HH:MM:SS)
            $table->time('end_time'); // Business end time (HH:MM:SS)
            $table->boolean('is_active')->default(true); // Toggle to enable/disable
            $table->date('effective_from')->nullable(); // Start date for seasonal schedules
            $table->date('effective_to')->nullable(); // End date for seasonal schedules
            $table->string('label', 100)->nullable(); // Short description like "Morning Shift"
            $table->text('notes')->nullable(); // Freeform description
            $table->unsignedBigInteger('account_id')->nullable(); // Multi-account support
            $table->unsignedBigInteger('team_id')->nullable(); // Team-specific hours
            $table->unsignedBigInteger('user_id')->nullable(); // User-specific hours
            $table->timestamps();

            // Indexes for better performance
            $table->index(['is_active']);
            $table->index(['account_id', 'is_active']);
            $table->index(['team_id', 'is_active']);
            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
