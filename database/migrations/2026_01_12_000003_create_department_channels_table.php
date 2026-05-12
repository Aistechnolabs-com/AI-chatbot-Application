<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Pivot table for Department-Channel many-to-many relationship.
     * Channels can be assigned to multiple departments.
     * This replaces the direct channel access to admins - now channels are assigned to departments.
     */
    public function up(): void
    {
        Schema::create('department_channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('channel_id');
            $table->unsignedBigInteger('assigned_by')->nullable(); // SuperAdmin who assigned this
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('cascade');
            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');

            // Unique constraint to prevent duplicates
            $table->unique(['department_id', 'channel_id']);

            // Indexes for better query performance
            $table->index('department_id');
            $table->index('channel_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_channels');
    }
};

