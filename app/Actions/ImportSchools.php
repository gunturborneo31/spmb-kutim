<?php

namespace App\Actions;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Support\CsvReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Imports destination schools (SMP) from a CSV file, comma or semicolon
 * separated. Columns: npsn, nama, status, kecamatan, alamat, daya_tampung,
 * lintang, bujur. A header row is skipped. Existing schools are updated by NPSN.
 */
class ImportSchools
{
    public function __construct(private CsvReader $csvReader) {}

    /**
     * @return array{imported: int, skipped: array<int, string>}
     */
    public function handle(string $path): array
    {
        $imported = 0;
        $skipped = [];

        DB::transaction(function () use ($path, &$imported, &$skipped): void {
            foreach ($this->csvReader->rows($path, headerStartsWith: 'npsn') as $lineNumber => $row) {
                $data = [
                    'npsn' => $row[0],
                    'name' => $row[1] ?? '',
                    'status' => strtolower($row[2] ?? ''),
                    'district' => ($row[3] ?? '') ?: null,
                    'address' => ($row[4] ?? '') ?: null,
                    'capacity' => ($row[5] ?? '') ?: null,
                    'latitude' => str_replace(',', '.', $row[6] ?? '') ?: null,
                    'longitude' => str_replace(',', '.', $row[7] ?? '') ?: null,
                ];

                $validator = Validator::make($data, [
                    'npsn' => ['required', 'digits:8'],
                    'name' => ['required', 'string', 'max:255'],
                    'status' => ['required', Rule::enum(SchoolStatus::class)],
                    'district' => ['nullable', 'string', 'max:255'],
                    'address' => ['nullable', 'string', 'max:255'],
                    'capacity' => ['nullable', 'integer', 'min:1', 'max:5000'],
                    'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                    'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                ]);

                if ($validator->fails()) {
                    $skipped[$lineNumber] = $validator->errors()->first();

                    continue;
                }

                School::updateOrCreate(['npsn' => $data['npsn']], [...$data, 'regency' => config('spmb.regency')]);
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}
