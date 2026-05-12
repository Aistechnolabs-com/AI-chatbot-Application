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
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_id')->unique(); // Chatwoot template ID
            $table->string('name'); // Template name
            $table->string('status'); // APPROVED, PENDING, etc.
            $table->string('category'); // UTILITY, MARKETING, etc.
            $table->string('language'); // en, en_GB, etc.
            $table->json('components'); // Template components (header, body, footer, etc.)
            $table->string('parameter_format')->nullable(); // NAMED, POSITIONAL
            $table->string('sub_category')->nullable();
            $table->string('previous_category')->nullable();
            $table->unsignedBigInteger('inbox_id'); // Reference to inbox
            $table->string('inbox_name'); // Inbox name for easier reference
            $table->string('channel_type'); // Channel::Whatsapp

            // Follow-up order flags
            $table->boolean('followup1_enabled')->default(false);
            $table->boolean('followup2_enabled')->default(false);
            $table->boolean('followup3_enabled')->default(false);
            $table->boolean('followup4_enabled')->default(false);
            $table->boolean('followup5_enabled')->default(false);
            $table->boolean('followup6_enabled')->default(false);
            $table->boolean('followup7_enabled')->default(false);
            $table->boolean('followup8_enabled')->default(false);

            // Priority and usage tracking
            $table->integer('followup_priority')->default(1);
            $table->boolean('is_active_for_followups')->default(false);
            $table->integer('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['inbox_id', 'channel_type']);
            $table->index(['status', 'category']);
            $table->index(['followup1_enabled', 'is_active_for_followups'], 'wt_fu1_active_idx');
            $table->index(['followup2_enabled', 'is_active_for_followups'], 'wt_fu2_active_idx');
            $table->index(['followup3_enabled', 'is_active_for_followups'], 'wt_fu3_active_idx');
            $table->index(['followup4_enabled', 'is_active_for_followups'], 'wt_fu4_active_idx');
            $table->index(['followup_priority', 'usage_count'], 'wt_priority_usage_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
