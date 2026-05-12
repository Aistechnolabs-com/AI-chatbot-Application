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
        Schema::create('country_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->onDelete('cascade');
            $table->string('dial_code', 10); // e.g., +1, +44, +977
            $table->string('flag_emoji', 10)->nullable(); // e.g., 🇺🇸, 🇬🇧
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes
            $table->index('country_id');
            $table->index('dial_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('country_codes');
    }
};
