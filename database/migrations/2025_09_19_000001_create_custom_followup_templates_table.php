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
        Schema::create('custom_followup_templates', function (Blueprint $table) {
            $table->id();
            $table->string('short_code')->unique()->comment('Template code like followup_1, followup_2, etc.');
            $table->string('title')->comment('Display title for the template');
            $table->text('content')->comment('Template message content');
            $table->boolean('is_active')->default(true)->comment('Whether template is active');
            $table->integer('order')->comment('Display order (1-8)');
            $table->text('description')->nullable()->comment('Optional description of template purpose');
            $table->timestamps();

            // Indexes
            $table->index(['short_code', 'is_active']);
            $table->index(['order', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_followup_templates');
    }
};              