<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/** Hanya pembaca file. Validasi dan penyimpanan ada di StudentImportService. */
class SiswaImport implements ToArray, WithHeadingRow
{
    public function array(array $array): void
    {
    }
}
