<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport extends DefaultValueBinder implements FromArray, WithColumnWidths, WithCustomValueBinder, WithEvents, WithHeadings, WithStyles, WithTitle
{
    private int $headerRow;
    private int $dataStartRow;

    public function __construct(
        private array $data,
        private string $judul,
        private string $ekskul,
        private string $periode,
    ) {
        $this->headerRow = isset($data['ringkasan']) ? 9 : 5;
        $this->dataStartRow = $this->headerRow + 1;
    }

    public function array(): array
    {
        return $this->data['baris'];
    }

    public function headings(): array
    {
        $rows = [
            [$this->judul],
            ['Ekstrakurikuler: ' . $this->ekskul],
            ['Periode: ' . $this->periode],
            [''],
        ];

        if (isset($this->data['ringkasan'])) {
            $ringkasan = $this->data['ringkasan'];
            $rows[] = ['RINGKASAN'];
            $rows[] = [
                'Jumlah Anggota',
                null,
                $ringkasan['Jumlah Anggota'],
                'Jumlah Pertemuan',
                null,
                $ringkasan['Jumlah Pertemuan'],
                'Total Presensi',
                null,
                $ringkasan['Total Presensi'],
                'Kehadiran',
                $ringkasan['Rata-rata Kehadiran'],
            ];
            $rows[] = array_fill(0, count($this->data['kolom']), null);
            $rows[] = [''];
        }

        $rows[] = $this->data['kolom'];

        return $rows;
    }

    public function title(): string
    {
        return mb_substr($this->judul, 0, 31);
    }

    public function columnWidths(): array
    {
        $huruf = array_slice(range('A', 'Z'), 0, count($this->data['lebar']));

        return array_combine($huruf, $this->data['lebar']);
    }

    public function styles(Worksheet $sheet): array
    {
        $lastColumn = $sheet->getHighestColumn();
        $lastRow = max($sheet->getHighestRow(), $this->headerRow);

        $styles = [
            1 => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17365D']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
            2 => ['font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E3A5F']]],
            3 => ['font' => ['size' => 10, 'color' => ['rgb' => '64748B']]],
            $this->headerRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '24476B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '17365D']]],
            ],
        ];

        if (isset($this->data['ringkasan'])) {
            $styles[5] = [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '1E3A5F']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EAF0F6']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ];
            $styles[6] = [
                'font' => ['size' => 10, 'color' => ['rgb' => '64748B']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ];
            foreach (['C6', 'F6', 'I6', 'K6'] as $cell) {
                $styles[$cell] = [
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '17365D']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
                ];
            }
            $styles['A6:K6'] = [
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D7E0EA']]],
            ];
        }

        if ($lastRow >= $this->dataStartRow) {
            $styles['A' . $this->dataStartRow . ':' . $lastColumn . $lastRow] = [
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'E5EAF0']]],
            ];
        }

        return $styles;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $sheet->getHighestColumn();
                $lastRow = $sheet->getHighestRow();

                $sheet->mergeCells('A1:' . $lastColumn . '1');
                $sheet->mergeCells('A2:' . $lastColumn . '2');
                $sheet->mergeCells('A3:' . $lastColumn . '3');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension(2)->setRowHeight(21);
                $sheet->getRowDimension(3)->setRowHeight(19);

                if (isset($this->data['ringkasan'])) {
                    $sheet->mergeCells('A5:K5');
                    // Empat metrik ringkas dalam satu baris; label tidak lagi terjepit.
                    foreach (['A6:B6', 'D6:E6', 'G6:H6'] as $range) {
                        $sheet->mergeCells($range);
                    }
                    $sheet->getRowDimension(5)->setRowHeight(21);
                    $sheet->getRowDimension(6)->setRowHeight(25);
                    $sheet->getStyle('C6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('F6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('I6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('K6')->getNumberFormat()->setFormatCode('0.0%');
                    $sheet->getStyle('K6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getRowDimension($this->headerRow)->setRowHeight(27);
                $sheet->getStyle('A1:' . $lastColumn . $lastRow)
                    ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                if ($lastRow >= $this->dataStartRow) {
                    $sheet->setAutoFilter('A' . $this->headerRow . ':' . $lastColumn . $lastRow);
                    // NISN disimpan sebagai teks agar angka awal tidak berubah.
                    $sheet->getStyle('B' . $this->dataStartRow . ':B' . $lastRow)
                        ->getNumberFormat()->setFormatCode('@');

                    if (isset($this->data['ringkasan'])) {
                        $sheet->getStyle('J' . $this->dataStartRow . ':J' . $lastRow)
                            ->getNumberFormat()->setFormatCode('0.0%');
                        $sheet->getStyle('A' . $this->dataStartRow . ':K' . $lastRow)
                            ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                        $sheet->getStyle('A' . $this->dataStartRow . ':K' . $lastRow)
                            ->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR);
                        $sheet->getStyle('A' . $this->dataStartRow . ':B' . $lastRow)
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('D' . $this->dataStartRow . ':J' . $lastRow)
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('K' . $this->dataStartRow . ':K' . $lastRow)
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }

                // Tidak membekukan baris/kolom; seluruh worksheet scroll bersama.
                $sheet->setShowGridlines(false);
                $lastRow = $sheet->getHighestDataRow();
                $lastColumn = $sheet->getHighestDataColumn();

                $sheet->getStyle("A5:{$lastColumn}{$lastRow}")
                    ->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                                'color' => ['argb' => 'FF404040'],
                            ],
                        ],
                    ]);
            },
        ];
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
