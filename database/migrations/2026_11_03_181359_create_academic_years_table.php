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
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->unsignedInteger('total_quota');
            $table->date('registration_starts_on');
            $table->date('registration_ends_on');
            $table->date('selection_starts_on');
            $table->date('selection_ends_on');
            $table->date('announcement_on');
            $table->date('re_registration_starts_on');
            $table->date('re_registration_ends_on');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
