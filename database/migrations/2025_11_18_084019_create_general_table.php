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
        Schema::create('general', function (Blueprint $table) {
            $table->id();
            $table->boolean('global_ai_enabled')->default(false)->comment('Global AI conversation status');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null')->comment('User who last updated this setting');
            $table->timestamps();
        });

        // Insert default row
        DB::table('general')->insert([
            'global_ai_enabled' => false,
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('general');
    }
};
