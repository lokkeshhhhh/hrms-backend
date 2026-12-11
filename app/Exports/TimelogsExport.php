<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class TimelogsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    public function __construct($timelogs)
    {
        $this->timelogs = $timelogs;
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        $timelogs = $this->timelogs;

        return $timelogs;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Duration',
            'Memo',
            'Work Status',
            'Status',
            'Project',
            'Employee Name',
        ];
    }

    public function title(): string
    {
        return 'Timelogs';
    }

    public function map($timelogs): array
    {
        $startTime = Carbon::parse($timelogs->start_time);
        $endTime = Carbon::parse($timelogs->end_time);
        $totalDuration = $endTime->diff($startTime)->format('%H H %I').' M';
        $workStatus = '';
        $project = '';
        $employeeName = '';
        $status = '';
        if ($timelogs->workStatus) {
            $workStatus = $timelogs->workStatus->value;
            $project = $timelogs->project->name;
            $employeeName = $timelogs->user->name;
            if ($timelogs->status == '1') {
                $status = 'Approved';
            } elseif ($timelogs->status == '0') {
                $status = 'Rejected';
            } elseif ($timelogs->status == '3') {
                $status = 'Resubmit';
            } else {
                $status = 'Pending';
            }
        }

        return [
            $timelogs->date,
            $totalDuration,
            $timelogs->memo,
            $workStatus,
            $status,
            $project,
            $employeeName,
        ];
    }
}
