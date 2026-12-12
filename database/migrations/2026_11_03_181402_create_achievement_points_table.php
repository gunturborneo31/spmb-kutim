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
        Schema::create('achievement_points', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20);
            $table->string('category', 20);
            $table->unsignedTinyInteger('rank');
            $table->unsignedSmallInteger('points');
            $table->timestamps();

            $table->unique(['level', 'category', 'rank']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achievement_points');
    }
};
