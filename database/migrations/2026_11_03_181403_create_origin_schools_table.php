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
        Schema::create('origin_schools', function (Blueprint $table) {
            $table->id();
            $table->string('npsn', 8)->unique();
            $table->string('name');
            $table->string('status', 10);
            $table->string('district')->nullable()->index();
            $table->string('address')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('origin_schools');
    }
};
