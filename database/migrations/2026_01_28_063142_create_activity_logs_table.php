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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            
            // Who performed the action
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('user_name');                    // Stored for historical reference
            $table->string('user_role', 100)->nullable();   // Role at time of action
            
            // What module/entity was affected
            $table->string('module', 50);                   // e.g., 'users', 'clients', 'meetings'
            $table->string('entity_type', 100);             // Model class name
            $table->unsignedBigInteger('entity_id')->nullable(); // ID of the affected record
            $table->string('entity_name')->nullable();      // Human-readable identifier
            
            // Action details
            $table->string('action', 50);                   // 'created', 'updated', 'deleted', etc.
            $table->text('description')->nullable();        // Human-readable description
            
            // Change tracking (JSON)
            $table->json('old_values')->nullable();         // Previous values (for updates/deletes)
            $table->json('new_values')->nullable();         // New values (for creates/updates)
            $table->json('changed_fields')->nullable();     // List of changed field names
            
            // Metadata
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            
            // Timestamps (only created_at needed for logs)
            $table->timestamp('created_at')->useCurrent();
            
            // Indexes for performance
            $table->index('module');
            $table->index(['entity_type', 'entity_id']);
            $table->index('action');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
