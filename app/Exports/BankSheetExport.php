<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BankSheetExport implements FromCollection, WithColumnFormatting, WithColumnWidths, WithHeadings, WithMapping, WithStyles
{
    protected $salaries;

    public function __construct($salaries)
    {
        $this->salaries = $salaries;
    }

    public function collection()
    {
        return $this->salaries;
    }

    public function map($salary): array
    {
        return [
            '201000546965',
            'NEFT',
            (string) $salary->total_salary,
            $salary->employee->full_name ?? '',
            $salary->employee->account_number ?? '',
            $salary->employee->ifsc_code ?? '',
            $salary->salary_month.' Salary',
            '',
        ];
    }

    public function headings(): array
    {
        return [
            'Debit Account Number',
            'Payment mode',
            'Amount',
            'Beneficiary Name',
            'Beneficiary Account',
            'Beneficiary Bank IFSC',
            'Remarks',
            'Beneficiary LEI',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 13,
                    'color' => ['argb' => Color::COLOR_BLACK],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFDBEAFE'],
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 15,
            'C' => 15,
            'D' => 25,
            'E' => 25,
            'F' => 20,
            'H' => 25,
            'G' => 15,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'D' => NumberFormat::FORMAT_TEXT,
            'E' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
            'H' => NumberFormat::FORMAT_TEXT,
            'G' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
