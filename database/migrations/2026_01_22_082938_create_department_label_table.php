<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create pivot table for label-department many-to-many relationship
        Schema::create('department_label', function (Blueprint $table) {
            $table->id();
            $table->foreignId('label_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            // Unique constraint to prevent duplicates
            $table->unique(['label_id', 'department_id']);
        });
        
        // Migrate existing department_id data to the pivot table
        $labelsWithDepartment = DB::table('labels')
            ->whereNotNull('department_id')
            ->get(['id', 'department_id']);
            
        foreach ($labelsWithDepartment as $label) {
            DB::table('department_label')->insert([
                'label_id' => $label->id,
                'department_id' => $label->department_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_label');
    }
};
