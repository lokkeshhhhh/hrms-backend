<?php

namespace App\Http\Resources;

use App\Models\Responses;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RecruitmentApplicationResource extends JsonResource
{
    public function __construct(Responses $application, private readonly array $skillNames)
    {
        parent::__construct($application);
    }

    public function toArray(Request $request): array
    {
        /** @var Responses $application */
        $application = $this->resource;
        $hr = $application->hrResponse;
        $expectedCtc = $hr?->expected_ctc > 0 ? $hr->expected_ctc : $application->expected_in_hand;
        $actions = [];
        $candidateLinks = [
            'view' => ['recruitment.responses.view_response', 'responses.viewResponse'],
            'edit' => ['recruitment.responses.edit_response', 'responses.editResponse'],
            'hr_interview' => [
                $hr ? 'recruitment.hr.responses.edit' : 'recruitment.hr.responses.create',
                $hr ? 'hr.responses.edit' : 'hr.responses.create',
            ],
        ];
        foreach ($candidateLinks as $action => [$permission, $route]) {
            if ($request->user()->can($permission)) {
                $actions[$action] = route($route, $application->id);
            }
        }

        if ($request->user()->can('recruitment.schedule.interview.store')) {
            $actions['schedule_interview'] = route('schedule.interview.store');
        }

        return [
            'id' => $application->id,
            'created_at' => $application->created_at?->toDateString(),
            'name' => $application->name,
            'contact' => ['email' => $application->email, 'phone' => $application->phone],
            'role' => $application->designation?->name,
            'skills' => $this->skillNames,
            'experience' => [
                'total_months' => $hr?->total_experience,
                'relevant_months' => $hr?->experience,
            ],
            'availability' => match ((int) $hr?->availability) {
                0 => $hr?->availability === null ? null : 'Immediate',
                91 => '90+ Days',
                default => $hr->availability.' Days',
            },
            'salary_current' => ['ctc' => $hr?->current_ctc, 'in_hand' => $hr?->current_in_hand ?? $application->current_in_hand],
            'salary_expected' => $expectedCtc > 0
                ? ['ctc' => $expectedCtc]
                : ['min_in_hand' => $hr?->expected_min_in_hand ?? $application->expected_in_hand, 'max_in_hand' => $hr?->expected_max_in_hand ?? $application->max_expected_in_hand],
            'links' => [
                'linkedin' => $application->linked_in_url,
                'resume' => $application->resume ? route('recruitment.application.attachment', [$application, 'resume']) : null,
                'portfolio' => $application->portfolio ? route('recruitment.application.attachment', [$application, 'portfolio']) : null,
            ],
            'emp_status' => $hr?->employment_status,
            'ready_to_relocate' => $hr?->ready_to_relocate === null ? null : (bool) $hr->ready_to_relocate,
            'emp_type' => Responses::$employmentTypes[$application->employment_type] ?? null,
            'reason_for_job_change' => $hr?->jobChangeReason?->value,
            'refer_by' => $hr?->user?->name,
            'offer_in_hand' => $hr?->offer_in_hand,
            'location' => [
                'vacancy' => $application->jobVacancy?->location,
                'current' => $hr?->current_location,
                'home' => $hr?->home_location,
            ],
            'special_remarks' => $application->remarks?->value,
            'other_remarks' => $application->other_remarks,
            'lead_status' => $hr?->leadStatus?->value,
            'communication_skills' => $hr?->communication_skills,
            'experience_remarks' => $hr?->experience_remarks,
            'hr_remarks' => $hr?->remarks,
            'source' => $application->source?->value,
            'status' => ['application' => $application->status?->value, 'skill_interview' => $application->skillResponse?->status],
            'actions' => $actions,
        ];
    }
}
