<?php

// * Use "./vendor/bin/pint app/Exports/AnnualRetentionExport.php" for formatting. Always format before committing.

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnnualRetentionExport implements FromArray, ShouldAutoSize, WithHeadings, WithStrictNullComparison, WithStyles
{
    use Exportable;

    private $months = [];

    private $records = [];

    public function __construct(array $records, array $months)
    {
        $this->months = $months;
        $this->records = $records;
    }

    public function array(): array
    {
        return $this->records;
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
}
