<?php

namespace App\Actions;

use App\Enums\SchoolStatus;
use App\Models\OriginSchool;
use App\Support\CsvReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Imports origin schools from a CSV file (comma or semicolon separated,
 * as saved by Excel). Columns: npsn, nama, status, kecamatan, alamat.
 * A header row is skipped. Existing schools are updated by NPSN.
 */
class ImportOriginSchools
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
                ];

                $validator = Validator::make($data, [
                    'npsn' => ['required', 'digits:8'],
                    'name' => ['required', 'string', 'max:255'],
                    'status' => ['required', Rule::enum(SchoolStatus::class)],
                    'district' => ['nullable', 'string', 'max:255'],
                    'address' => ['nullable', 'string', 'max:255'],
                ]);

                if ($validator->fails()) {
                    $skipped[$lineNumber] = $validator->errors()->first();

                    continue;
                }

                OriginSchool::updateOrCreate(['npsn' => $data['npsn']], $data);
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}
