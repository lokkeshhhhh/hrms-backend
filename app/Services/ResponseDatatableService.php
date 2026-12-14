<?php

// * USE "./vendor/bin/pint app/Services/ResponseDatatableService.php" for formatting. Always format before committing.

namespace App\Services;

use App\Http\Resources\RecruitmentApplicationResource;
use App\Models\Responses;
use App\Models\Skill;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ResponseDatatableService
{
    /**
     * Builds the searchable, sortable recruitment response table with applicant and interview data.
     */
    public function getResponses(Request $request)
    {
        $draw = $request->draw;
        $skip = max((int) $request->start, 0);
        $take = min(max((int) ($request->length ?? 25), 1), 250);
        $order = $request->order;
        $isSearchApplied = isset($request->search['value']);
        $isOrderApplied = is_array($order) && isset($order[0]['column']);
        $isAdditionalFiltersApplied = isset($request->skill) || isset($request->source) || isset($request->designation) || isset($request->lead_status) || isset($request->experience) || isset($request->availability) || isset($request->date_range) || isset($request->employment_status) || isset($request->ready_to_relocate) || isset($request->expected_ctc) || isset($request->employment_type) || isset($request->refer_by);
        $columnIndexToOrderBy = null;
        $dir = null;
        if ($isOrderApplied) {
            $columnIndexToOrderBy = (int) $order[0]['column'];
            $dir = ($order[0]['dir'] ?? null) === 'asc' ? 'asc' : 'desc';
        }

        $responses = Responses::query()
            ->leftJoin('hr_responses', 'responses.id', '=', 'hr_responses.job_response_id')
            ->leftJoin('designations', 'responses.designation_id', '=', 'designations.id')
            ->leftJoin('job_vacancies', 'responses.job_vacancy_id', '=', 'job_vacancies.id');

        $clonedQueryForTotalRecords = clone $responses;

        if ($request->status !== null && $request->status !== '') {
            $responses = $responses->where('responses.status_id', $request->status);
        }
        if ($isAdditionalFiltersApplied) {
            $responses = $responses->when($request->source !== null, function ($query) use ($request) {
                $query->where('responses.source_id', $request->source);
            })->when($request->skill !== null, function ($query) use ($request) {
                $query->whereRaw("? = ANY(string_to_array(responses.skills, ','))", [$request->skill]);
            })->when($request->designation !== null, function ($query) use ($request) {
                $query->where('responses.designation_id', $request->designation);
            })->when($request->lead_status !== null, function ($query) use ($request) {
                $query->where('hr_responses.lead_status_id', '=', $request->lead_status);
            })->when($request->availability !== null, function ($query) use ($request) {
                $query->where('hr_responses.availability', '=', $request->availability);
            })->when($request->experience !== null, function ($query) use ($request) {
                $exp = $request->experience;
                if ($exp == '0-1') {
                    $query->whereBetween('hr_responses.total_experience', [0, 11.99]);
                } elseif ($exp == '1-3') {
                    $query->whereBetween('hr_responses.total_experience', [12, 47.99]);
                } elseif ($exp == '3-5') {
                    $query->whereBetween('hr_responses.total_experience', [36, 71.99]);
                } elseif ($exp == '5-10') {
                    $query->whereBetween('hr_responses.total_experience', [60, 131.99]);
                } elseif ($exp == '10+') {
                    $query->where('hr_responses.total_experience', '>=', 120);
                }
            })->when($request->date_range !== null, function ($query) use ($request) {
                $dates = explode(' - ', $request->date_range);
                if (count($dates) == 2) {
                    $start = Carbon::createFromFormat('d-m-Y', trim($dates[0]))->startOfDay();
                    $end = Carbon::createFromFormat('d-m-Y', trim($dates[1]))->endOfDay();
                    $query->whereBetween('responses.created_at', [$start, $end]);
                }
            })->when($request->employment_status !== null, function ($query) use ($request) {
                $query->where('hr_responses.employment_status', '=', $request->employment_status);
            })->when($request->ready_to_relocate !== null, function ($query) use ($request) {
                $query->where('hr_responses.ready_to_relocate', '=', $request->ready_to_relocate);
            })->when($request->expected_ctc !== null, function ($query) use ($request) {
                $parts = explode('-', $request->expected_ctc);
                if (count($parts) == 2) {
                    $query->where(function ($q) use ($parts) {
                        $q->whereBetween('hr_responses.expected_ctc', [(int) $parts[0], (int) $parts[1]]);
                    });
                }
            })->when($request->employment_type !== null, function ($query) use ($request) {
                $query->where('responses.employment_type', $request->employment_type);
            })->when($request->refer_by !== null && $request->refer_by !== '', function ($query) use ($request) {
                if ($request->refer_by === 'none' || $request->refer_by === 'null' || $request->refer_by === 'no_refer_by') {
                    $query->whereNull('hr_responses.refer_by');
                } else {
                    $query->where('hr_responses.refer_by', $request->refer_by);
                }
            });
        }
        if ($isSearchApplied) {
            /** @var string $searchValue */
            $searchValue = $request->search['value'];
            $responses = $responses->where(function ($query) use ($searchValue) {
                $query->where('responses.name', 'ilike', '%'.$searchValue.'%')
                    ->orWhere('responses.email', 'ilike', '%'.$searchValue.'%');
            });
        }
        $responses = $responses
            ->select([
                'responses.id',
                'responses.name',
                'responses.email',
                'responses.phone',
                'responses.linked_in_url',
                'responses.skills',
                'responses.resume',
                'responses.portfolio',
                'responses.created_at',
                'responses.status_id',
                'responses.designation_id',
                'responses.current_in_hand',
                'responses.expected_in_hand',
                'responses.max_expected_in_hand',
                'responses.job_vacancy_id',
                'responses.employment_type',
                'responses.special_remarks_id',
                'responses.other_remarks',
                'responses.source_id',
            ])
            ->with([
                'remarks:id,value',
                'source:id,value',
                'hrResponse:id,job_response_id,refer_by,current_ctc,current_in_hand,expected_min_in_hand,expected_max_in_hand,expected_ctc,total_experience,experience,availability,employment_status,ready_to_relocate,offer_in_hand,current_location,home_location,job_change_reason_id,lead_status_id,experience_remarks,remarks,communication_skills',
                'hrResponse.jobChangeReason:id,value',
                'hrResponse.leadStatus:id,value',
                'hrResponse.user:id,name',
                'status:id,value',
                'designation:id,name',
                'skillResponse:id,skill_responses.job_response_id,status,eligible_designation,remarks' => [
                    'designation:id,name',
                ],
                'jobVacancy:id,location',
            ]);

        if (isset($columnIndexToOrderBy)) {
            $columnToOrderBy = $this->getColumnName($columnIndexToOrderBy);
            $responses = $responses->orderBy($columnToOrderBy, $dir);
        } else {
            $responses = $responses->latest('responses.created_at');
        }
        $clonedQueryForFilteredRecords = clone $responses;
        $responses = $responses->skip($skip)->take($take)->get();

        /**
         * @var int $totalRecordsWithFilter
         *          Total records, after filtering (i.e. the total number of records after filtering has been applied - not just the number of records being returned for current page of data).
         */
        $totalRecordsWithFilter = $clonedQueryForFilteredRecords->count();
        /**
         * @var int $totalRecords
         *          Total records, before filtering (i.e. the total number of records in the database ~ the total number of records for which the view is being rendered).
         */
        $totalRecords = $clonedQueryForTotalRecords->count();

        $skills = $responses->flatMap(fn (Responses $application) => $this->skillIds($application))->unique();
        $skillNames = Skill::whereIn('id', $skills)->pluck('name', 'id');
        $dataArr = $responses->map(function (Responses $application) use ($request, $skillNames) {
            $names = $skillNames->only($this->skillIds($application))->values()->all();

            return (new RecruitmentApplicationResource($application, $names))->resolve($request);
        });

        // dd(DB::getQueryLog());
        return response()->json([
            'draw' => intval($draw),
            'iTotalRecords' => $totalRecords,
            'iTotalDisplayRecords' => $totalRecordsWithFilter,
            'aaData' => $dataArr,
        ]);
    }

    /**
     * Extracts selected skill identifiers for the applicant table filters.
     */
    private function skillIds(Responses $application): array
    {
        return array_values(array_filter(array_map('intval', explode(',', $application->skills ?? ''))));
    }

    /**
     * Maps a requested applicant table column to the database field used for ordering.
     */
    private function getColumnName(int $columnIndex)
    {
        $column = '';
        switch ($columnIndex) {
            case 0:
                $column = 'responses.created_at';
                break;
            case 1:
                $column = 'designations.name';
                break;
            case 2:
                $column = 'responses.employment_type';
                break;
            case 3:
                $column = 'responses.name';
                break;
            case 4:
                $column = 'responses.phone';
                break;
            case 5:
                $column = 'hr_responses.total_experience';
                break;
            case 6:
                $column = 'hr_responses.availability';
                break;
            case 7:
                $column = 'hr_responses.employment_status';
                break;
            case 8:
                $column = 'hr_responses.current_ctc';
                break;
            case 9:
                $column = 'hr_responses.expected_ctc';
                break;
            case 10:
                $column = 'hr_responses.offer_in_hand';
                break;
            case 11:
                $column = 'responses.skills';
                break;
            case 12:
                $column = 'responses.portfolio';
                break;
            case 13:
                $column = 'hr_responses.ready_to_relocate';
                break;
            case 14:
                $column = 'job_vacancies.location';
                break;
            case 15:
                $column = 'hr_responses.job_change_reason_id';
                break;
            case 16:
                $column = 'hr_responses.refer_by';
                break;
            case 17:
                $column = 'responses.special_remarks_id';
                break;
            case 18:
                $column = 'responses.other_remarks';
                break;
            case 19:
                $column = 'hr_responses.lead_status_id';
                break;
            case 20:
                $column = 'hr_responses.communication_skills';
                break;
            case 21:
                $column = 'hr_responses.experience_remarks';
                break;
            case 22:
                $column = 'hr_responses.remarks';
                break;
            case 23:
                $column = 'responses.source_id';
                break;
            case 24:
                $column = 'responses.status_id';
                break;
            default:
                $column = 'responses.created_at';
                break;
        }

        return $column;
    }
}
