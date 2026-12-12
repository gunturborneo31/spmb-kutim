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
        Schema::create('admission_paths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedTinyInteger('percentage')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('weight_distance')->default(0);
            $table->unsignedTinyInteger('weight_grade')->default(0);
            $table->unsignedTinyInteger('weight_achievement')->default(0);
            $table->unsignedTinyInteger('weight_test')->default(0);
            $table->unsignedTinyInteger('weight_interview')->default(0);
            $table->timestamps();

            $table->unique(['academic_year_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admission_paths');
    }
};
