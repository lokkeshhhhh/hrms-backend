<?php

namespace App\Services\Recruitment;

use App\Models\Employee;
use App\Models\Referral;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReferralService
{
    /**
     * Lists employee referrals for the module overview.
     */
    public function index()
    {
        $role = auth()->user()->roles->first()->name;
        $types = ['Employee', 'Intern', 'Trainee'];
        $relations = ['Family & Friends', 'Colleague from Ex-Company', 'Personal Connect', 'LinkedIn Connect', 'No Relation'];
        $recommendations = ['I endorse', 'Great fit', "I don't endorse", 'Check for eligibility'];
        if (auth()->user()->hasPermissionTo('referral_read_all')) {
            $referrals = Referral::orderBy('date', 'desc')->get();
        } elseif (auth()->user()->hasPermissionTo('referral_read')) {
            $userId = auth()->user()->id;
            $referrals = Referral::where('referral_by', $userId)->get();
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }

        return compact('referrals', 'types', 'role', 'relations', 'recommendations');
    }

    /**
     * Loads employees for a new employee referral.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('referral_create')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();

            return compact('employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Submits an employee referral for recruitment review.
     */
    public function store(Request $request)
    {
        $request->validate(['date' => 'date', 'type' => 'required', 'name' => 'required|string|max:191', 'phone' => 'required|digits:10|regex:/^[0-9]+$/', 'email' => 'required|email|max:191', 'relation' => 'required|in:0,1,2,3,4', 'recommendation' => 'required|in:0,1,2,3', 'contacted' => 'required', 'resume' => 'nullable|mimes:pdf,doc,docx|max:2048']);
        if (auth()->user()->hasPermissionTo('referral_create')) {
            if ($request->contacted == 'on') {
                $contacted = 1;
            } else {
                $contacted = 0;
            }
            $referral = new Referral;
            $referral->referral_by = $request->employee_id ?? auth()->user()->id;
            $referral->type = $request->type;
            $referral->name = $request->name;
            $referral->phone = $request->phone;
            $referral->email = $request->email;
            $referral->remarks = $request->remarks;
            $referral->contacted = $contacted;
            $referral->date = $request->date ?? Carbon::now()->format('Y-m-d');
            $referral->incentive = $request->incentive;
            $referral->status = $request->status ?? '0';
            $referral->relation = $request->relation;
            $referral->recommendation = $request->recommendation;
            $referral->linkedin = $request->linkedin;
            if ($request->hasFile('resume')) {
                $startYear = date('m') >= 4 ? date('y') : date('y') - 1;
                $phone = substr($request->name, 0, 4);
                do {
                    $filename = 'resume-'.$phone.$startYear.'-referral-'.substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
                } while (file_exists($filename));
                if (! Storage::exists(storage_path('private/referrals/resumes'))) {
                    Storage::makeDirectory(storage_path('private/referrals/resumes'));
                }
                $file = $request->file('resume');
                $incomingFileExtension = $file->getClientOriginalExtension();
                $fileName = $filename.'.'.$incomingFileExtension;
                $stored = Storage::putFileAs('private/referrals/resumes/', $file, $fileName);
                $referral->resume = $fileName;
            }
            if ($request->status == '1') {
                $referral->approved_date = Carbon::now()->format('Y-m-d');
            }
            if ($referral->save()) {
                return ApiPayload::result('message', 'Referral created successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads a referral and the employee choices required to edit it.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('referral_update')) {
            $referral = Referral::where('id', $id)->first();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();

            return compact('referral', 'employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected employee referral.
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasPermissionTo('referral_update')) {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
        $request->validate(['date' => 'date', 'type' => 'required', 'name' => 'required|string|max:191', 'phone' => 'required|digits:10|regex:/^[0-9]+$/', 'email' => 'required|email|max:191', 'relation' => 'required|in:0,1,2,3,4', 'recommendation' => 'required|in:0,1,2,3', 'contacted' => 'required', 'resume' => 'nullable|mimes:pdf,doc,docx|max:2048']);
        $referral = Referral::findOrFail($id);
        $referral->referral_by = $request->employee_id ?? auth()->user()->id;
        $referral->type = $request->type;
        $referral->name = $request->name;
        $referral->phone = $request->phone;
        $referral->email = $request->email;
        $referral->remarks = $request->remarks;
        $referral->contacted = $request->contacted == 'on' ? 1 : 0;
        $referral->date = $request->date ?? Carbon::now()->format('Y-m-d');
        $referral->incentive = $request->incentive;
        $referral->status = $request->status ?? '0';
        $referral->relation = $request->relation;
        $referral->recommendation = $request->recommendation;
        $referral->linkedin = $request->linkedin;
        if ($request->status == '1') {
            $referral->approved_date = Carbon::now()->format('Y-m-d');
        }
        if ($request->hasFile('resume')) {
            $startYear = date('m') >= 4 ? date('y') : date('y') - 1;
            $prefix = substr($request->name, 0, 4);
            do {
                $filename = 'resume-'.$prefix.$startYear.'-referral-'.substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
            } while (Storage::exists('private/referrals/resumes/'.$filename));
            $file = $request->file('resume');
            $extension = $file->getClientOriginalExtension();
            $fileName = $filename.'.'.$extension;
            $stored = Storage::putFileAs('private/referrals/resumes/', $file, $fileName);
            if ($stored) {
                if ($referral->resume && Storage::exists('private/referrals/resumes/'.$referral->resume)) {
                    Storage::delete('private/referrals/resumes/'.$referral->resume);
                }
                $referral->resume = $fileName;
            }
        }
        if ($referral->update()) {
            return ApiPayload::result('message', 'Referral updated successfully');
        }

        return ApiPayload::result('error', 'An error occurred. Please try again');
    }

    /**
     * Removes the selected employee referral.
     */
    public function delete($id)
    {
        if (auth()->user()->hasPermissionTo('referral_delete')) {
            $referral = Referral::where('id', $id)->first();
            if ($referral->delete()) {
                return ApiPayload::result('message', 'Referral deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records that the referral reward has been paid.
     */
    public function markPaid(Request $request)
    {
        if (auth()->user()->hasPermissionTo('referral_paid')) {
            $referral = Referral::where('id', $request->id)->first();
            $referral->incentive_paid = $request->status;
            if ($referral->save()) {
                return response()->json(['success' => 'Mark Paid Successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Serves the stored resume attached to a referral.
     */
    public function viewResume($resume)
    {
        $path = 'private/referrals/resumes/'.$resume;
        if (! Storage::exists($path)) {
            abort(404, 'Resume not found.');
        }

        return response()->file(Storage::path($path));
    }
}
