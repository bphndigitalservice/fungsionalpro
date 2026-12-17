<?php

namespace App\Support;

use Maatwebsite\Excel\Imports\HeadingRowFormatter;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class MasterJfSpreadsheetHeadings
{
    /** @return list<string> */
    public static function fromPath(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        try {
            $sheet = $spreadsheet->getSheet(0);
            $row = $sheet->rangeToArray(
                'A1:'.$sheet->getHighestDataColumn().'1',
                null,
                true,
                false,
            )[0];

            return array_values(array_map(
                fn ($heading) => (string) $heading,
                HeadingRowFormatter::format($row),
            ));
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
