<?php

namespace App\Imports;

use App\Support\MasterJfImportTemplate;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MasterJfWorkbookImport implements WithMultipleSheets
{
    public function __construct(private readonly MasterJfImportTemplate $template) {}

    public function sheets(): array
    {
        return [
            0 => new MasterJfImport($this->template),
        ];
    }
}
