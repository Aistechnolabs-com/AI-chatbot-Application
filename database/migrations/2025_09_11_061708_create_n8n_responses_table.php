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
        Schema::create('n8n_responses', function (Blueprint $table) {
            $table->id();

            // Reference to message and conversation
            $table->unsignedBigInteger('message_id')->comment('CRM message ID');
            $table->unsignedBigInteger('conversation_id')->comment('CRM conversation ID');

            // n8n request details
            $table->json('request_payload')->comment('Payload sent to n8n');
            $table->string('request_url')->comment('n8n webhook URL used');
            $table->timestamp('request_sent_at')->comment('When request was sent to n8n');

            // n8n response details
            $table->boolean('success')->default(false)->comment('Whether n8n call was successful');
            $table->integer('status_code')->nullable()->comment('HTTP status code from n8n');
            $table->json('response_data')->nullable()->comment('Response data from n8n');
            $table->text('raw_response')->nullable()->comment('Raw response from n8n');
            $table->text('error_message')->nullable()->comment('Error message if failed');

            // Response processing
            $table->boolean('processed')->default(false)->comment('Whether response was processed');
            $table->timestamp('processed_at')->nullable()->comment('When response was processed');
            $table->text('extracted_content')->nullable()->comment('Extracted response content for client');
            $table->boolean('sent_to_client')->default(false)->comment('Whether response was sent to client');
            $table->timestamp('sent_to_client_at')->nullable()->comment('When response was sent to client');

            // Performance metrics
            $table->integer('response_time_ms')->nullable()->comment('Response time in milliseconds');

            $table->timestamps();

            // Indexes
            $table->index(['message_id', 'conversation_id']);
            $table->index('success');
            $table->index('processed');
            $table->index('sent_to_client');
            $table->index('request_sent_at');

            // Foreign key constraints
            $table->foreign('message_id')->references('id')->on('messages')->onDelete('cascade');
            $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('n8n_responses');
    }
};
