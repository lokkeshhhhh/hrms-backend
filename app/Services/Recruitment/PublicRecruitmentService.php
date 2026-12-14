<?php

namespace App\Services\Recruitment;

use App\Models\Dropdown;
use App\Models\HrResponse;
use App\Models\InterpersonalSkill;
use App\Models\Job;
use App\Models\JobVacancy;
use App\Models\JobVacancyResponse;
use App\Models\Responses;
use App\Models\Skill;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicRecruitmentService
{
    /**
     * Lists public job listings for the module overview.
     */
    public function index()
    {
        try {
            $vacancies = JobVacancy::with(['Job:id,title,min_experience,max_experience,designation_id,description,responsibilities,must_have_skills,good_to_have_skills,interpersonal_skills,department_id', 'Job.designation:id,name', 'Job.department'])->whereNull('closed_on')->orderBy('opened_on', 'desc')->get()->map(function ($vacancy) {
                $vacancy->token = rtrim(strtr(base64_encode('GL-'.$vacancy->id), '+/', '-_'), '=');
                if ($vacancy->Job) {
                    $vacancy->Job->responsibilities = $this->resolveResponsibilities($vacancy->Job->responsibilities);
                    $vacancy->Job->must_have_skills = $this->resolveSkills($vacancy->Job->must_have_skills, Skill::class);
                    $vacancy->Job->good_to_have_skills = $this->resolveSkills($vacancy->Job->good_to_have_skills, Skill::class);
                    $vacancy->Job->interpersonal_skills = $this->resolveSkills($vacancy->Job->interpersonal_skills, InterpersonalSkill::class);
                }

                return $vacancy;
            });
            $jobChangeReasons = Dropdown::where('key', 'job_change_reason')->where('status', 1)->select('id', 'value as label')->get();

            return response()->json(['code' => 200, 'message' => 'Success', 'data' => ['vacancies' => $vacancies, 'jobChangeReasons' => $jobChangeReasons]], 200);
        } catch (\Exception $e) {
            Log::error('API Vacancies error: '.$e->getMessage());

            return response()->json(['code' => 500, 'message' => 'Internal Server Error', 'data' => []], 500);
        }
    }

    /**
     * Validates the vacancy and applicant eligibility before storing a public application.
     */
    public function storeResponse(Request $request)
    {
        try {
            $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'phone' => 'required|string|max:20', 'resume' => 'required|file|mimes:pdf,doc,docx|max:5120', 'portfolio' => 'nullable|file|mimes:pdf,doc,docx|max:5120', 'vacancy_id' => 'required|exists:job_vacancies,id', 'linked_in_url' => 'nullable|url', 'skills' => 'required|array', 'employment_status' => 'required|in:employed,unemployed', 'ready_to_relocate' => 'required|in:0,1', 'expected_ctc' => 'required|numeric|min:0|max:5000000', 'expected_min_in_hand' => 'nullable|numeric|min:0|max:5000000', 'current_ctc' => 'nullable|numeric|min:0|max:5000000', 'current_in_hand' => 'required|numeric|min:0|max:5000000', 'total_experience' => 'required|numeric|min:0|gte:relevant_experience', 'relevant_experience' => 'required|numeric|min:0|lte:total_experience', 'availability' => 'required_if:employment_status,employed|nullable|numeric|min:0', 'current_company' => 'required|string|max:191', 'current_designation' => 'required|string|max:191', 'previous_company' => 'nullable|string|max:191', 'job_change_reason_id' => 'required|exists:dropdowns,id', 'reason_for_job_change' => 'nullable|string|max:500', 'offer_in_hand' => 'required|string|max:191', 'highest_qualification' => 'required|string|max:191', 'graduation_year' => 'required|digits:4', 'current_city' => 'required|string|max:191', 'home_town' => 'nullable|string|max:191', 'portfolio_links' => 'nullable|array', 'portfolio_links.*' => 'url|max:191', 'additional_comment' => 'nullable|string|max:1000']);
            $vacancy = JobVacancy::with(['Job', 'jobEngagement'])->find($request->vacancy_id);
            if (! $vacancy) {
                throw ValidationException::withMessages(['vacancy_id' => ['The selected vacancy was not found.']]);
            }
            $email = strtolower(trim($request->email));
            // 1. Blacklist Check: If blacklisted, do not let him submit any application for any vacancy or position
            $blacklistedStatusId = config('variable.response_status_blacklisted_id') ?? 59;
            $isBlacklisted = Responses::whereRaw('LOWER(email) = ?', [$email])->where('status_id', $blacklistedStatusId)->exists();
            if ($isBlacklisted) {
                throw ValidationException::withMessages(['email' => ['You cannot submit an application because your profile has been blacklisted.']]);
            }
            // 2. Fetch all past applications made by this candidate
            $sixMonthsAgo = Carbon::now()->subMonths(6);
            $pastResponses = Responses::with(['jobVacancy.Job'])->whereRaw('LOWER(email) = ?', [$email])->get();
            $appliedVacancies = collect();
            foreach ($pastResponses as $item) {
                $appliedVacancies->push(['response_id' => (int) $item->id, 'vacancy_id' => $item->job_vacancy_id ? (int) $item->job_vacancy_id : null, 'job_id' => $item->jobVacancy?->job_id ? (int) $item->jobVacancy->job_id : null, 'title' => strtolower(trim($item->jobVacancy?->Job?->title ?? $item->applied_for ?? '')), 'designation_id' => $item->jobVacancy?->Job?->designation_id ?? $item->designation_id, 'department_id' => $item->jobVacancy?->Job?->department_id ?? $item->department_id, 'status_id' => $item->status_id ? (int) $item->status_id : null, 'status' => strtolower(trim($item->status ?? '')), 'created_at' => $item->created_at]);
            }
            // 3. 6 Months Rule & Application Status Check:
            // A candidate cannot apply again for the same role/position if their previous response is still in 'Pending' or 'Applied' status (even after 6 months),
            // or if it has been less than 6 months since they applied.
            $targetVacancyId = (int) $vacancy->id;
            $targetJobId = $vacancy->job_id ? (int) $vacancy->job_id : null;
            $targetTitle = strtolower(trim($vacancy->Job->title ?? ''));
            $matchingApplications = $appliedVacancies->filter(function ($app) use ($targetVacancyId, $targetJobId, $targetTitle) {
                // Same vacancy ID
                if (! empty($app['vacancy_id']) && $app['vacancy_id'] === $targetVacancyId) {
                    return true;
                }
                // Same Job ID
                if ($targetJobId && ! empty($app['job_id']) && $app['job_id'] === $targetJobId) {
                    return true;
                }
                // Same Job Title (Role/Position)
                if (! empty($targetTitle) && ! empty($app['title']) && $app['title'] === $targetTitle) {
                    return true;
                }

                return false;
            })->sortByDesc('created_at');
            if ($matchingApplications->isNotEmpty()) {
                // Check if candidate has an application still in Pending or Applied status (status has not been changed)
                $pendingStatusId = (int) (config('variable.response_status_pending_id') ?? 57);
                $appliedStatusId = (int) (config('variable.response_status_applied_id') ?? 58);
                $pendingOrAppliedStatusIds = array_filter([$pendingStatusId, $appliedStatusId]);
                $pendingOrAppliedApp = $matchingApplications->first(function ($app) use ($pendingOrAppliedStatusIds) {
                    $statusId = (int) ($app['status_id'] ?? 0);
                    $statusText = strtolower(trim($app['status'] ?? ''));

                    return in_array($statusId, $pendingOrAppliedStatusIds, true) || in_array($statusText, ['pending', 'applied'], true);
                });
                if ($pendingOrAppliedApp) {
                    $statusLabel = ! empty($pendingOrAppliedApp['status']) ? ucfirst($pendingOrAppliedApp['status']) : 'Applied';
                    throw ValidationException::withMessages(['email' => ["You have already applied for this role/position and your application is currently in {$statusLabel} status. You cannot reapply until your application status is updated."]]);
                }
                // If status was changed (e.g. Rejected), enforce the 6 Months Rule
                $latestApp = $matchingApplications->first();
                $appliedDate = ! empty($latestApp['created_at']) ? Carbon::parse($latestApp['created_at']) : Carbon::now();
                $reapplyDate = (clone $appliedDate)->addMonths(6);
                if (Carbon::now()->lt($reapplyDate)) {
                    $reapplyDateFormatted = $reapplyDate->format('d M, Y');
                    $message = "You have already applied for this role/position. You can reapply after 6 months ({$reapplyDateFormatted}).";
                    throw ValidationException::withMessages(['email' => [$message]]);
                }
            }
            // 4. Max 3 Vacancies Rule: One candidate with the same email can only apply for 3 vacancies at a time within 6 months
            $applicationsWithin6Months = $appliedVacancies->filter(function ($app) use ($sixMonthsAgo) {
                return ! empty($app['created_at']) && Carbon::parse($app['created_at'])->gte($sixMonthsAgo);
            });
            $distinctAppliedVacancyIds = $applicationsWithin6Months->pluck('vacancy_id')->unique()->filter()->values();
            if ($distinctAppliedVacancyIds->count() >= 3) {
                $earliestApp = $applicationsWithin6Months->sortBy('created_at')->first();
                $earliestDate = ! empty($earliestApp['created_at']) ? Carbon::parse($earliestApp['created_at']) : Carbon::now();
                $reapplyDate = (clone $earliestDate)->addMonths(6);
                $reapplyDateFormatted = $reapplyDate->format('d M, Y');
                $message = "You have already applied for 3 vacancies. You can reapply after 6 months ({$reapplyDateFormatted}).";
                throw ValidationException::withMessages(['email' => [$message]]);
            }
            $responseModel = new Responses;
            if ($request->hasFile('resume')) {
                $responseModel->resume = storeMedia($request->file('resume'), Str::slug($request->name).time(), 'storage/files/resumes/');
            }
            if ($request->hasFile('portfolio')) {
                $responseModel->portfolio = storeMedia($request->file('portfolio'), Str::slug($request->name).time(), 'storage/files/portfolio/');
            }
            $responseModel->name = $request->name;
            $responseModel->email = $request->email;
            $responseModel->phone = $request->phone;
            $responseModel->linked_in_url = $request->linked_in_url;
            $responseModel->expected_in_hand = $request->expected_ctc ?? 0;
            $responseModel->current_in_hand = $request->current_in_hand ?? 0;
            $responseModel->skills = is_array($request->skills) ? implode(',', $request->skills) : $request->skills;
            $responseModel->portfolio_links = is_array($request->portfolio_links) ? implode(',', $request->portfolio_links) : $request->portfolio_links;
            $responseModel->additional_comment = $request->additional_comment;
            $responseModel->highest_qualification = $request->highest_qualification;
            $responseModel->graduation_year = $request->graduation_year;
            if ($vacancy && $vacancy->Job) {
                $responseModel->department_id = $vacancy->Job->department_id;
                $responseModel->sub_department_id = $vacancy->Job->sub_department_id;
                $responseModel->designation_id = $vacancy->Job->designation_id;
                $responseModel->job_vacancy_id = $vacancy->id;
                $responseModel->applied_for = $vacancy->Job->title;
                // Match Vacancy Engagement with Responses Employment Types
                $engagement = strtolower($vacancy->jobEngagement?->value ?? '');
                $responseModel->employment_type = match (true) {
                    str_contains($engagement, 'intern') || str_contains($engagement, 'training') => 2,
                    str_contains($engagement, 'contract') || str_contains($engagement, 'freelance') => 3,
                    default => 1,
                };
            }
            // Setting a default source id for 'Website'
            $websiteSource = Dropdown::where('key', 'response_source')->where('value', 'Website')->first();
            $responseModel->source_id = $websiteSource ? $websiteSource->id : 71;
            $responseModel->status_id = config('variable.response_status_applied_id') ?? 58;
            $responseModel->save();
            $jobVacancyResponse = new JobVacancyResponse;
            $jobVacancyResponse->vacancy_id = $request->vacancy_id;
            $jobVacancyResponse->response_id = $responseModel->id;
            $jobVacancyResponse->status = $responseModel->status_id ?? config('variable.response_status_applied_id');
            $jobVacancyResponse->round = 0;
            $jobVacancyResponse->save();
            // Create or update HrResponse
            $hrResponse = HrResponse::firstOrNew(['job_response_id' => $responseModel->id]);
            $hrResponse->current_location = $request->current_city;
            $hrResponse->notice_period = $request->availability;
            $hrResponse->availability = is_numeric($request->availability) ? (int) $request->availability : null;
            $hrResponse->current_ctc = $request->current_ctc;
            $hrResponse->expected_ctc = $request->expected_ctc;
            $hrResponse->employment_status = $request->employment_status;
            $hrResponse->current_in_hand = $request->current_in_hand;
            $hrResponse->expected_min_in_hand = $request->expected_min_in_hand;
            $hrResponse->expected_max_in_hand = null;
            $hrResponse->total_experience = is_numeric($request->total_experience) ? $request->total_experience * 12 : $request->total_experience;
            $hrResponse->experience = is_numeric($request->relevant_experience) ? $request->relevant_experience * 12 : $request->relevant_experience;
            $hrResponse->current_company = $request->current_company;
            $hrResponse->current_designation = $request->current_designation;
            $hrResponse->previous_company = $request->previous_company;
            $hrResponse->offer_in_hand = $request->offer_in_hand;
            $hrResponse->reason = $request->reason_for_job_change;
            $hrResponse->job_change_reason_id = $request->job_change_reason_id;
            $hrResponse->home_location = $request->home_town;
            $hrResponse->ready_to_relocate = $request->ready_to_relocate;
            if (empty($hrResponse->lead_status_id)) {
                $pendingLeadStatus = Dropdown::where('key', 'lead_status')->where('value', 'Pending')->first();
                if ($pendingLeadStatus) {
                    $hrResponse->lead_status_id = $pendingLeadStatus->id;
                    $hrResponse->lead_status = $pendingLeadStatus->value;
                }
            }
            $hrResponse->save();

            return response()->json(['code' => 200, 'message' => 'Application submitted successfully.', 'data' => []], 200);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?: 'Validation failed';

            return response()->json(['code' => 422, 'message' => $firstMessage, 'errors' => $e->errors(), 'data' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('API Apply error: '.$e->getMessage());

            return response()->json(['code' => 500, 'message' => 'An error occurred. Please try again.', 'data' => []], 500);
        }
    }

    /**
     * Normalizes stored job responsibilities into an array for the public listing.
     */
    private function resolveResponsibilities($data)
    {
        if (empty($data)) {
            return [];
        }
        if (is_array($data)) {
            return $data;
        }
        $decoded = json_decode($data, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        return is_string($data) ? [$data] : [];
    }

    /**
     * Converts stored job skill selections into display values for the public listing.
     */
    private function resolveSkills($skillsData, $modelClass = Skill::class)
    {
        if (empty($skillsData)) {
            return [];
        }
        if (is_array($skillsData)) {
            return $skillsData;
        }
        // If it's a JSON array string
        $decoded = json_decode($skillsData, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // If it's a comma-separated list of IDs
        $ids = explode(',', $skillsData);
        $isNumericIds = true;
        foreach ($ids as $id) {
            if (! is_numeric(trim($id))) {
                $isNumericIds = false;
                break;
            }
        }
        if ($isNumericIds && class_exists($modelClass)) {
            return $modelClass::whereIn('id', $ids)->pluck('name')->toArray();
        }

        // Otherwise return as a single element array or split if it contains commas
        return $ids;
    }
}
