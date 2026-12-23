<?php

namespace App\Exports;

use App\Models\Extracurricular;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Concerns\Export;

class TemplateSiswaExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        $data = new class implements FromArray, WithColumnWidths, WithEvents, WithHeadings, WithTitle
        {
            public function array(): array
            {
                return [];
            }

            public function headings(): array
            {
                return ['nisn', 'nama_siswa', 'jenis_kelamin', 'kelas', 'kode_ekskul'];
            }

            public function title(): string
            {
                return 'Data Siswa';
            }

            public function columnWidths(): array
            {
                return ['A' => 16, 'B' => 32, 'C' => 16, 'D' => 10, 'E' => 24];
            }

            public function registerEvents(): array
            {
                // Format teks supaya nol di depan NISN tidak hilang.
                return [
                    AfterSheet::class => fn (AfterSheet $event) => $event->sheet->getDelegate()
                        ->getStyle('A2:A1001')->getNumberFormat()->setFormatCode('@'),
                ];
            }
        };

        $kode = new class implements FromArray, WithColumnWidths, WithHeadings, WithTitle
        {
            public function array(): array
            {
                return Extracurricular::orderBy('kode_ekskul')->get()
                    ->map(fn ($e) => [$e->kode_ekskul, $e->nama_ekskul])
                    ->all();
            }

            public function headings(): array
            {
                return ['kode_ekskul', 'nama_ekskul'];
            }

            public function title(): string
            {
                return 'Kode Ekskul';
            }

            public function columnWidths(): array
            {
                return ['A' => 16, 'B' => 32];
            }
        };

        return [$data, $kode];
    }
}
