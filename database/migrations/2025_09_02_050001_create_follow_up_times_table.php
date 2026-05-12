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
        Schema::create('follow_up_times', function (Blueprint $table) {
            $table->id();
            $table->string('title')->comment('Display name for the follow-up time (e.g., "First Follow-up", "Second Follow-up")');
            $table->string('key')->unique()->comment('Unique key for the follow-up (e.g., "followup1", "followup2")');
            $table->unsignedInteger('hours')->default(0)->comment('Number of hours');
            $table->unsignedInteger('minutes')->default(0)->comment('Number of minutes');
            $table->unsignedInteger('total_minutes')->comment('Total time in minutes for easy calculation');
            $table->unsignedInteger('order')->comment('Order of follow-up sequence');
            $table->boolean('is_active')->default(true)->comment('Whether this follow-up time is active');
            $table->text('description')->nullable()->comment('Optional description of the follow-up purpose');
            $table->timestamps();

            // Indexes
            $table->index(['is_active', 'order']);
            $table->index('total_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_up_times');
    }
};
