<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnnualSalaryExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithStrictNullComparison, WithStyles
{
    use Exportable, RegistersEventListeners;

    private $records;

    private array $months = [];

    public function __construct($records, array $months)
    {
        $this->records = $records;
        $this->months = $months;
    }

    public function styles(Worksheet $sheet)
    {
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();

        $format = '_ * #,##0.00_ ;_ * -#,##0.00_ ;_ * -??_ ;_ @_';
        $sheet->getStyle('B2:'.$highestColumn.$highestRow)->getNumberFormat()->setFormatCode($format);

        return [
            1 => [
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
            $highestRow => [
                'font' => [
                    'bold' => true,
                ],
            ],
        ];
    }

    public function headings(): array
    {
        $headings = array_merge(['Name of Employee'], $this->months, ['Grand Total']);

        return $headings;
    }

    public function array(): array
    {
        return $this->records;
    }
}
