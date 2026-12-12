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
        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('name');
            $table->string('nik', 16)->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('education', 30)->nullable();
            $table->string('occupation', 50)->nullable();
            $table->string('income', 30)->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();

            $table->unique(['registration_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guardians');
    }
};
