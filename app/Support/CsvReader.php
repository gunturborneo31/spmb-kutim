<?php

namespace App\Support;

use Generator;
use RuntimeException;

/**
 * Reads a CSV file saved by Excel (comma or semicolon separated), yielding
 * trimmed rows keyed by line number. Blank lines and a header row are skipped.
 */
class CsvReader
{
    /**
     * @return Generator<int, list<string>>
     */
    public function rows(string $path, string $headerStartsWith): Generator
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Unable to open [{$path}].");
        }

        try {
            $firstLine = (string) fgets($handle);
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $lineNumber = 0;

            while (($row = fgetcsv($handle, separator: $delimiter, escape: '')) !== false) {
                $lineNumber++;
                $row = array_map(fn (?string $value): string => trim((string) $value, " \t\n\r\0\x0B\u{FEFF}"), $row);

                if ($row === [''] || ($lineNumber === 1 && strtolower($row[0]) === $headerStartsWith)) {
                    continue;
                }

                yield $lineNumber => $row;
            }
        } finally {
            fclose($handle);
        }
    }
}
