<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verification, assessment and placement data. Distance now lives on each
 * school choice, so the single distance column is dropped.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('distance_meters');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->decimal('test_score', 5, 2)->nullable()->after('longitude');
            $table->decimal('interview_score', 5, 2)->nullable()->after('test_score');
            $table->timestamp('verified_at')->nullable()->after('submitted_at');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->foreignId('accepted_school_id')->nullable()->after('verified_by')->constrained('schools')->nullOnDelete();
            $table->timestamp('re_registered_at')->nullable()->after('accepted_school_id');
            $table->timestamp('withdrawn_at')->nullable()->after('re_registered_at');
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->foreignId('village_id')->nullable()->after('village')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('village_id');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('accepted_school_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['test_score', 'interview_score', 'verified_at', 're_registered_at', 'withdrawn_at']);
            $table->unsignedInteger('distance_meters')->nullable();
        });
    }
};
