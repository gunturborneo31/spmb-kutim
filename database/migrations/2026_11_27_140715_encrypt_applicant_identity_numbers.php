<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * NIK and family card numbers are personal data (UU PDP), so they are
 * stored encrypted. Existing plain values are encrypted in place.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->text('nik')->nullable()->change();
            $table->text('family_card_number')->nullable()->change();
        });

        DB::table('applicants')->orderBy('id')->each(function (object $applicant): void {
            DB::table('applicants')->where('id', $applicant->id)->update([
                'nik' => $applicant->nik === null ? null : Crypt::encryptString($applicant->nik),
                'family_card_number' => $applicant->family_card_number === null ? null : Crypt::encryptString($applicant->family_card_number),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('applicants')->orderBy('id')->each(function (object $applicant): void {
            DB::table('applicants')->where('id', $applicant->id)->update([
                'nik' => $applicant->nik === null ? null : Crypt::decryptString($applicant->nik),
                'family_card_number' => $applicant->family_card_number === null ? null : Crypt::decryptString($applicant->family_card_number),
            ]);
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->change();
            $table->string('family_card_number', 16)->nullable()->change();
        });
    }
};
