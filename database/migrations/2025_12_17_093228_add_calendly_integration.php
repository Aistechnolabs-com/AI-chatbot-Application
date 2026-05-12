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
        // Create calendly_events table
        Schema::create('calendly_events', function (Blueprint $table) {
            $table->id();
            
            // Required fields
            $table->string('event_type');
            $table->string('event_uri')->unique();
            
            // Nullable string fields
            $nullableStrings = [
                'invitee_uri', 'invitee_email', 'invitee_name', 'event_name',
                'event_status', 'location_type', 'old_invitee_uri', 
                'canceled_by', 'canceler_type'
            ];
            foreach ($nullableStrings as $field) {
                $table->string($field)->nullable();
            }
            
            // DateTime fields
            foreach (['event_start_time', 'event_end_time'] as $field) {
                $table->dateTime($field)->nullable();
            }
            
            // Text fields
            foreach (['join_url', 'cancellation_reason'] as $field) {
                $table->text($field)->nullable();
            }
            
            // JSON fields
            foreach (['questions_and_answers', 'raw_payload'] as $field) {
                if ($field === 'raw_payload') {
                    $table->json($field);
                } else {
                    $table->json($field)->nullable();
                }
            }
            
            // Other fields
            $table->boolean('is_rescheduled')->default(false);
            $table->foreignId('meeting_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();

            // Indexes
            foreach ([
                ['event_type', 'created_at'],
                ['invitee_email'],
                ['event_start_time'],
                ['event_status']
            ] as $indexColumns) {
                $table->index($indexColumns);
            }
        });

        // Add Calendly columns to meetings table
        Schema::table('meetings', function (Blueprint $table) {
            $table->string('calendly_event_uri')->nullable()->unique()->after('location');
            $table->json('questions_and_answers')->nullable()->after('agenda');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop calendly_events table
        Schema::dropIfExists('calendly_events');
        
        // Remove Calendly columns from meetings table
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['calendly_event_uri', 'questions_and_answers']);
        });
    }
};
