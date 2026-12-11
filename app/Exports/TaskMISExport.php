<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class TaskMISExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    public function __construct($employeeTasks)
    {
        $this->employeeTasks = $employeeTasks;
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        $employeeTasks = $this->employeeTasks;

        return $employeeTasks;
    }

    public function headings(): array
    {
        return [
            'Task',
            'Project',
            'Assigned To',
            'Work',
            'Deadline',
            'Status',
        ];
    }

    public function title(): string
    {
        return 'employeeTasks';
    }

    public function map($employeeTasks): array
    {
        $date = date('d M Y', strtotime($employeeTasks->deadline));
        if ($employeeTasks->status == 0) {
            $status = 'Queued';
        } elseif ($employeeTasks->status == 1) {
            $status = 'In-Progress';
        } elseif ($employeeTasks->status == 2) {
            $status = 'Completed';
        }

        return [
            $employeeTasks->task->name,
            $employeeTasks->task->project->name,
            $employeeTasks->user->name,
            $employeeTasks->details,
            $date,
            $status,
        ];
    }
}
