<?php

namespace App\Actions;

use App\Models\District;
use App\Models\Village;
use App\Support\CsvReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Imports desa/kelurahan from a CSV file, comma or semicolon separated.
 * Columns: kecamatan, desa. A header row is skipped. Unknown kecamatan are
 * created; villages that already exist are left as they are.
 */
class ImportVillages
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
            foreach ($this->csvReader->rows($path, headerStartsWith: 'kecamatan') as $lineNumber => $row) {
                $data = ['district' => $row[0], 'name' => $row[1] ?? ''];

                $validator = Validator::make($data, [
                    'district' => ['required', 'string', 'max:100'],
                    'name' => ['required', 'string', 'max:100'],
                ]);

                if ($validator->fails()) {
                    $skipped[$lineNumber] = $validator->errors()->first();

                    continue;
                }

                $district = District::firstOrCreate(['name' => $data['district']]);
                $village = Village::firstOrCreate(['district_id' => $district->id, 'name' => $data['name']]);

                if ($village->wasRecentlyCreated) {
                    $imported++;
                }
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}
