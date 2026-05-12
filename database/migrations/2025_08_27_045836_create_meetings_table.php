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
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->dateTime('meeting_date')->nullable(); // Separate meeting date field
            $table->string('location')->nullable();
           
            $table->enum('type', ['call', 'video_call', 'in_person', 'demo', 'presentation'])->default('call');
          
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled', 'rescheduled'])->default('scheduled');
            
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('cascade');
            
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            
            $table->text('agenda')->nullable();
            
            $table->text('minutes_of_meeting')->nullable(); // MOM content
           
        
            $table->timestamps();

            // Indexes for better performance
            $table->index(['client_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['meeting_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
