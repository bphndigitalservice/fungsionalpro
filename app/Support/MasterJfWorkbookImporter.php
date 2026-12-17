<?php

namespace App\Support;

use App\Exceptions\MasterJfImportTemplateMismatch;
use App\Imports\MasterJfWorkbookImport;
use Maatwebsite\Excel\Facades\Excel;

final class MasterJfWorkbookImporter
{
    public static function import(string $path, MasterJfImportTemplate $template): void
    {
        $headings = MasterJfSpreadsheetHeadings::fromPath($path);

        if (! $template->matchesHeadings($headings)) {
            throw MasterJfImportTemplateMismatch::forTemplate($template);
        }

        Excel::import(new MasterJfWorkbookImport($template), $path);
    }
}
