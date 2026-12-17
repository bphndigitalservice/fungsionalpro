<?php

namespace App\Exceptions;

use App\Support\MasterJfImportTemplate;

class MasterJfImportTemplateMismatch extends \RuntimeException
{
    public static function forTemplate(MasterJfImportTemplate $template): self
    {
        return new self('File tidak sesuai template '.$template->label().'.');
    }
}
