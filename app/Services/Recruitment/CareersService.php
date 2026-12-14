<?php

namespace App\Services\Recruitment;

use App\Models\Country;
use App\Models\Job;
use App\Models\JobVacancyResponse;
use App\Models\Responses;
use App\Models\Skill;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CareersService
{
    /**
     * Lists active careers postings and their vacancies for the requested engagement type.
     */
    public function jobs($type, $count)
    {
        if ($count == 'all') {
            $jobs = Job::where('type', $type)->where('status', 1)->orderBy('created_at', 'desc')->with('Vacancy')->get();
        } else {
            $jobs = Job::where('type', $type)->where('status', 1)->orderBy('created_at', 'desc')->with('Vacancy')->take(min(max((int) $count, 1), 100))->get();
        }

        return sendResponse($jobs, 'Jobs List', 200);
    }

    /**
     * Returns an active public job posting and its vacancies by slug.
     */
    public function getJobBySlug($slug)
    {
        $jobs = Job::where('slug', $slug)->where('status', 1)->with('Vacancy')->firstOrFail();

        return sendResponse($jobs, 'Job Details', 200);
    }

    /**
     * Lists active skills available on the careers application form.
     */
    public function skills()
    {
        $skills = Skill::where('status', 1)->get();

        return sendResponse($skills, 'Skills List', 200);
    }

    /**
     * Lists countries available to applicants on the careers application form.
     */
    public function countries()
    {
        $countries = Country::orderBy('name', 'asc')->get();

        return sendResponse($countries, 'Countries List', 200);
    }

    /**
     * Checks for recent applications before recording a careers submission.
     */
    public function responseStore(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:191'],
            'vacancy_id' => ['required', 'exists:job_vacancies,id'],
            'skills' => ['sometimes', 'array'],
            'skills.*' => ['integer', 'exists:skills,id'],
            'resume' => ['sometimes', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'portfolio' => ['sometimes', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);
        $skills = null;
        if ($request->skills) {
            $skills = implode(',', $request->skills);
        }
        $oldResponse = Responses::where('email', $request->email)->whereDate('created_at', '>=', Carbon::now()->subMonthNoOverflow(3)->format('Y-m-d'))->first();
        // Responses with created date less then 3 months will be updated instead of creating new data entry for those.
        if ($oldResponse) {
            if ($request->file('resume')) {
                $resume = $request->file('resume');
                $resumeFileName = storeMedia($resume, Str::slug($request->name), 'storage/files/resumes/');
                $oldResponse->resume = $resumeFileName;
            }
            if ($request->file('portfolio')) {
                $portfolio = $request->file('portfolio');
                $portfolioFileName = storeMedia($portfolio, Str::slug($request->name), 'storage/files/portfolio/');
                $oldResponse->portfolio = $portfolioFileName;
            }
            $oldResponse->name = $request->name;
            $oldResponse->email = $request->email;
            $oldResponse->phone = $request->phone;
            $oldResponse->linked_in_url = $request->linked_in_url;
            $oldResponse->current_in_hand = $request->current_in_hand ?? '0';
            $oldResponse->expected_in_hand = $request->expected_in_hand ?? '0';
            $oldResponse->applied_for = $request->applied_for;
            $oldResponse->type = $request->type;
            $oldResponse->skills = $skills;
            $oldResponse->source = 'website';
            $oldResponse->status = 'applied';
            if ($oldResponse->update()) {
                $jobVacancyResponse = new JobVacancyResponse;
                $jobVacancyResponse->vacancy_id = $request->vacancy_id;
                $jobVacancyResponse->response_id = $oldResponse->id;
                $jobVacancyResponse->status = $oldResponse->status;
                $jobVacancyResponse->round = 0;
                $jobVacancyResponse->save();

                return response()->json(['data' => 'success']);
            } else {
                return response()->json(['data' => 'error']);
            }
        } else {
            $response = new Responses;
            if ($request->file('resume')) {
                $resume = $request->file('resume');
                $resumeFileName = storeMedia($resume, Str::slug($request->name), 'storage/files/resumes/');
                $response->resume = $resumeFileName;
            }
            if ($request->file('portfolio')) {
                $portfolio = $request->file('portfolio');
                $portfolioFileName = storeMedia($portfolio, Str::slug($request->name), 'storage/files/portfolio/');
                $response->portfolio = $portfolioFileName;
            }
            $response->name = $request->name;
            $response->email = $request->email;
            $response->phone = $request->phone;
            $response->linked_in_url = $request->linked_in_url;
            $response->current_in_hand = $request->current_in_hand ?? '0';
            $response->expected_in_hand = $request->expected_in_hand ?? '0';
            $response->applied_for = $request->applied_for;
            $response->type = $request->type;
            $response->skills = $skills;
            $response->source = 'website';
            $response->status = 'applied';
            if ($response->save()) {
                $jobVacancyResponse = new JobVacancyResponse;
                $jobVacancyResponse->vacancy_id = $request->vacancy_id;
                $jobVacancyResponse->response_id = $response->id;
                $jobVacancyResponse->status = $response->status;
                $jobVacancyResponse->round = 0;
                $jobVacancyResponse->save();

                return response()->json(['data' => 'success']);
            } else {
                return response()->json(['data' => 'error']);
            }
        }
    }
}
