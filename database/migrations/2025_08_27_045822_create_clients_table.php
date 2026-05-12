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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();

            // Basic client information
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('name')->nullable()->comment('Full name from Chatwoot');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();

            $table->foreignId('address_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->boolean('is_ai_active')->default(false);
            $table->enum('client_type', ['general', 'chatwoot'])->default('chatwoot');

            // Chatwoot integration fields (consolidated from contacts table)
            $table->unsignedBigInteger('chatwoot_id')->nullable()->comment('Chatwoot contact ID');
            $table->unsignedBigInteger('account_id')->nullable()->comment('Chatwoot account ID');
            $table->string('identifier')->nullable()->comment('Unique identifier from Chatwoot');
            $table->text('avatar_url')->nullable();
            $table->json('additional_attributes')->nullable()->comment('Custom attributes from Chatwoot');
            $table->json('custom_attributes')->nullable()->comment('Custom fields from Chatwoot');
            $table->string('contact_type')->default('general')->comment('visitor, lead, customer, general');
            $table->timestamp('chatwoot_created_at')->nullable()->comment('When created in Chatwoot');
            $table->timestamp('chatwoot_updated_at')->nullable()->comment('When last updated in Chatwoot');

            // CRM fields
            $table->text('notes')->nullable();
            $table->date('last_contact_date')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['client_type']);
            $table->index(['chatwoot_id']);
            $table->index(['account_id']);
            $table->index(['identifier']);
            $table->index(['contact_type']);
            $table->index(['email']);
            $table->index(['phone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
