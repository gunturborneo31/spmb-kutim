<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The schools an applicant chooses, in order of preference. Selection
 * fills in the score, rank and outcome of every choice.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('registration_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('priority');
            $table->unsignedInteger('distance_meters')->nullable();
            $table->boolean('in_zone')->default(false);
            $table->decimal('score', 8, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->boolean('is_accepted')->nullable();
            $table->timestamps();
            $table->unique(['registration_id', 'priority']);
            $table->unique(['registration_id', 'school_id']);
            $table->index(['school_id', 'is_accepted']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_choices');
    }
};
