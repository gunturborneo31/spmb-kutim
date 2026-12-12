<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The single "school_profiles" row becomes the first of many destination
 * schools ("SMP tujuan"). Each school has its own capacity and zone.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::rename('school_profiles', 'schools');

        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('zone_radius_meters');
            $table->boolean('is_active')->default(true)->index()->after('signature_path');
            $table->unique('npsn');
            $table->index('district');
        });

        Schema::create('school_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('village_id')->constrained()->cascadeOnDelete();
            $table->unique(['school_id', 'village_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_zones');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropUnique(['npsn']);
            $table->dropIndex(['district']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['capacity', 'is_active']);
        });

        Schema::rename('schools', 'school_profiles');
    }
};
