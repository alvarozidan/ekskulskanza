<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class LaporanExport extends DefaultValueBinder implements FromArray, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithTitle
{
    public function __construct(
        private array $data,
        private string $judul,
        private string $ekskul,
        private string $periode,
    ) {
    }

    public function array(): array
    {
        return $this->data['baris'];
    }

    public function headings(): array
    {
        return [
            [$this->judul],
            ['Ekstrakurikuler: '.$this->ekskul],
            ['Periode: '.$this->periode],
            [''],
            $this->data['kolom'],
        ];
    }

    public function title(): string
    {
        return $this->judul;
    }

    public function columnWidths(): array
    {
        $huruf = array_slice(range('A', 'Z'), 0, count($this->data['lebar']));

        return array_combine($huruf, $this->data['lebar']);
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
