<?php

namespace App\Services\Hr;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssignedBadge;
use App\Models\AssignKPI;
use App\Models\Badge;
use App\Models\Employee;
use App\Models\Flag;
use App\Models\Invoices\Invoice;
use App\Models\Notice;
use App\Models\NoticeConsent;
use App\Models\Salary;
use App\Models\User;
use App\Services\Employee\EmployeeEmailService;
use App\Services\Salaries\SalarySlip;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class EmployeePortalService
{
    /**
     * Returns the signed-in employee's profile and payroll summary.
     */
    public function profile(): array
    {
        $employee = auth()->user()->employee()->with(['department:id,uuid,name', 'designation:id,uuid,name'])->first();
        $profile = null;
        $lastPayout = 0;
        $totalDeposits = 0;
        if ($employee) {
            $department = $employee->department;
            $designation = $employee->designation;
            $profile = [
                'id' => $employee->uuid,
                'name' => $employee->fullName,
                'employee_code' => $employee->employee_code,
                'work_email' => $employee->work_email,
                'department' => $department ? ['id' => $department->uuid, 'name' => $department->name] : null,
                'designation' => $designation ? ['id' => $designation->uuid, 'name' => $designation->name] : null,
                'profile_photo_url' => ($employee->profile_file_id !== null || $employee->profile_image !== null)
                    ? route('employee.profile.own-photo') : null,
            ];
            if (Schema::hasTable('salaries')) {
                $lastPayout = Salary::where('employee_id', $employee->id)->whereNotNull('paid_date')->latest()->first();
                $totalDeposits = Salary::where('employee_id', $employee->id)->where('status', 1)->get()->sum('monthly_deduction');
            }
        }

        return compact('lastPayout', 'totalDeposits') + ['employee' => $profile];
    }

    /**
     * Updates the signed-in employee's work mailbox password through the mailbox provider.
     */
    public function changeMailPassword(Request $request)
    {
        $data = $request->validate([
            'new_password' => ['required', 'string', Password::defaults(), 'same:confirm_password'],
        ], ['new_password.same' => 'Password confirmation does not match']);
        $employee = $request->user()->employee()->firstOrFail();
        app(EmployeeEmailService::class)->updatePassword(['email' => $employee->work_email, 'password' => $data['new_password']]);

        return ApiPayload::result('message', 'Mail account password updated successfully.');
    }

    /**
     * Loads the signed-in employee's KPI report.
     */
    public function kpiReportView()
    {
        $userId = auth()->user()->id;
        $assignedKpis = AssignKPI::where('user_id', $userId)->get();

        return compact('assignedKpis');
    }

    /**
     * Returns the terms for the selected employee badge.
     */
    public function badgeTermsAndConditions($id)
    {
        $badge = Badge::where('id', $id)->first();

        return compact('badge');
    }

    /**
     * Lists badges awarded to the signed-in employee.
     */
    public function assignedBadges()
    {
        $employee = Employee::where('user_id', auth()->user()->id)->first();
        if ($employee) {
            $todaysDate = Carbon::now()->format('Y-m-d');
            $assignedBadges = AssignedBadge::where('employee_id', $employee->id)->where('end_date', '>=', $todaysDate)->where('start_date', '<=', $todaysDate)->where('is_revoked', 0)->get();
            $badges = Badge::all();
            $allBadges = [];
            foreach ($badges as $badge) {
                $badgeCount = AssignedBadge::where('employee_id', $employee->id)->where('badge_id', $badge->id)->count();
                $badgeRevokedCount = AssignedBadge::where('employee_id', $employee->id)->where('badge_id', $badge->id)->where('is_revoked', 1)->count();
                $allBadges[] = ['assigned_count' => $badgeCount, 'badge_name' => $badge->name, 'revoked_count' => $badgeRevokedCount];
            }

            return compact('assignedBadges', 'allBadges');
        } else {
            return ApiPayload::result('success', 'Success.');
        }
    }

    /**
     * Returns notices available to the signed-in employee.
     */
    public function viewNotice()
    {
        $role = auth()->user()->roles->first();
        $department = Employee::where('user_id', auth()->user()->id)->first();
        if (auth()->user()->hasAnyRole('admin|hr')) {
            $notices = Notice::all();
        } else {
            $pinnedNoticesOfParticular = Notice::where('status', '1')->where('is_pinned', '1')->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $role?->id])->whereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $department?->department_id])->orderby('updated_at', 'desc')->get();
            $pinnedNoticesOfRole = Notice::where('status', '1')->where('is_pinned', '1')->where('department_id', null)->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $role?->id])->orderby('updated_at', 'desc')->get();
            $pinnedNoticesOfDepartment = Notice::where('status', '1')->where('is_pinned', '1')->where('role_id', null)->whereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $department?->department_id])->orderby('updated_at', 'desc')->get();
            $pinnedNoticesOfAll = Notice::where('status', '1')->where('is_pinned', '1')->where('role_id', null)->where('department_id', null)->orderby('updated_at', 'desc')->get();
            $pinnedNoticesRoleAndDepartment = $pinnedNoticesOfRole->merge($pinnedNoticesOfDepartment);
            $pinnedNoticesParticular = $pinnedNoticesRoleAndDepartment->merge($pinnedNoticesOfParticular);
            $pinnedNotices = $pinnedNoticesParticular->merge($pinnedNoticesOfAll);
            $noticesOfParticular = Notice::where('status', '1')->where('is_pinned', '0')->where(function ($q) {
                $q->where('is_consent_required', 1)->orWhere(function ($q2) {
                    $q2->where('is_consent_required', 0)->whereDate('publish_expiry_date', '>', Carbon::now());
                });
            })->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $role?->id])->whereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $department?->department_id])->orderby('publish_expiry_date', 'desc')->get();
            $noticesOfRole = Notice::where('status', '1')->where('is_pinned', '0')->where(function ($q) {
                $q->where('is_consent_required', 1)->orWhere(function ($q2) {
                    $q2->where('is_consent_required', 0)->whereDate('publish_expiry_date', '>', Carbon::now());
                });
            })->where('department_id', null)->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) $role?->id])->orderby('publish_expiry_date', 'desc')->get();
            $noticesOfDepartment = Notice::where('status', '1')->where('is_pinned', '0')->where(function ($q) {
                $q->where('is_consent_required', 1)->orWhere(function ($q2) {
                    $q2->where('is_consent_required', 0)->whereDate('publish_expiry_date', '>', Carbon::now());
                });
            })->where('role_id', null)->whereRaw("? = ANY(string_to_array(department_id, ','))", [(string) $department?->department_id])->orderby('publish_expiry_date', 'desc')->get();
            $noticesOfAll = Notice::where('status', '1')->where('is_pinned', '0')->whereDate('publish_expiry_date', '>', Carbon::now())->where('role_id', null)->where('department_id', null)->orderby('publish_expiry_date', 'desc')->get();
            $noticesRoleAndDepartment = $noticesOfRole->merge($noticesOfDepartment);
            $noticesParticular = $noticesRoleAndDepartment->merge($noticesOfParticular);
            $generalNotices = $noticesParticular->merge($noticesOfAll);
            $notices = $pinnedNotices->merge($generalNotices);
        }
        $is_open_modal = session('is_open_modal', false);

        return compact('notices', 'is_open_modal');
    }

    /**
     * Lists flags recorded for the signed-in employee.
     */
    public function flagEarned()
    {
        if (auth()->user()->hasPermissionTo('flag_view')) {
            $flags = Flag::where('user_id', auth()->user()->id)->get();

            return compact('flags');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the employee's salary history for self-service.
     */
    public function salaryDisplay()
    {
        if (auth()->user()->hasPermissionTo('salary_view')) {
            $employee = Employee::where('user_id', auth()->user()->id)->first();
            if ($employee) {
                $salaries = Salary::where('employee_id', $employee->id)->where('status', '1')->orderBy('created_at', 'desc')->limit(9)->get();

                return compact('salaries');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Checks the current password and confirmation before updating it and invalidating the web session.
     */
    public function changePassword(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password', 'new_password' => [Password::defaults(), 'same:confirm_password']], ['current_password.required' => 'Current password is required', 'current_password.current_password' => 'Current password should match your existing password', 'new_password.same' => 'Password confirmation does not match']);
        /** @var User|null */
        $user = auth()->user();
        $user->password = bcrypt($request->new_password);
        if ($user->update()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return ApiPayload::result('status', 'Password updated successfully. Login with new password');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Updates the signed-in employee's self-service settings.
     */
    public function configUpdate(Request $request)
    {
        $user = User::where('id', auth()->user()->id)->first();
        $settings = [$request->key => $request->status];
        $user->config = $settings;
        if ($user->save()) {
            return response()->json(['success' => 'Mode changed successfully']);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again']);
        }
    }

    // public function downloadSalaryPdf($id)
    // {
    // 	$salary = Salary::where("id", $id)->first();
    // 	$employee = Employee::where("id", $salary->employee_id)->first();
    // 	$month = Carbon::parse($salary->salary_date)->format('m');
    // 	$year = Carbon::parse($salary->salary_date)->format('Y');
    // 	dd($year);
    // 	if (Storage::disk('public')->exists("salary")) {
    // 		$file = Storage::disk('public')->get("salary/" . $employee->fname . $employee->lname . $employee->employee_id . $month . $year . '_slip' . '.pdf');
    // 		// return Storage::download(storage_path(). '/assets/media/' . $asset);
    // 		return Storage::download('public/salary/' . $employee->fname . $employee->lname . $employee->employee_id . $month . $year . '_slip' . '.pdf');
    // 	} else {
    // 		return redirect()->back()->with('error', 'An error occurred while downloading the invoice');
    // 	}
    // }
    /**
     * Downloads the selected salary slip accessible to the signed-in employee.
     */
    public function downloadSalaryPdf($id)
    {
        $user = auth()->user();
        $salary = Salary::query()
            ->when(! $user->can('salaries.salary.index'), fn ($query) => $query->where('employee_id', $user->employee?->id))
            ->findOrFail($id);
        if ($salary) {
            $employee = Employee::where('id', $salary->employee_id)->visible()->first();
            $pdf = Pdf::loadView('backend.salary.pdf', SalarySlip::data($employee, $salary));
            $filename = 'Salary_Slip-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'_'.Carbon::parse($salary->salary_date)->format('m').'_'.Carbon::parse($salary->salary_date)->format('Y').'.pdf';

            return $pdf->download($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Renders the selected salary slip for printing.
     */
    public function printSalaryPdf($id)
    {
        // retreive all records from db
        $salary = Salary::where('id', $id)->where('employee_id', auth()->user()->employee?->id)->first();
        if ($salary && ! auth()->user()->hasRole('intern')) {
            $employee = Employee::where('id', $salary->employee_id)->first();
            // share data to view
            $pdf = Pdf::loadView('backend.salary.pdf', SalarySlip::data($employee, $salary));
            // download PDF file with download method
            $filename = 'Salary_Slip-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'_'.Carbon::parse($salary->salary_date)->format('m').'_'.Carbon::parse($salary->salary_date)->format('Y').'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'Unauthorised access.');
        }
    }

    /**
     * Returns activity history for the signed-in employee.
     */
    public function activityLog(int $userId, ApiPagination $page): LengthAwarePaginator
    {
        return ActivityLog::where('receiver_id', $userId)->where('created_at', '>', Carbon::now()->subDays(30))
            ->latest('created_at')->latest('id')->paginate($page->perPage, page: $page->page);
    }

    /**
     * Lists assets assigned to the signed-in employee.
     */
    public function assignedAssets()
    {
        $employee = Employee::where('user_id', auth()->user()->id)->first();
        $assignedAssets = collect();
        if ($employee) {
            $assignedAssets = Asset::where('employee_id', $employee->id)->where('is_recovered', '0')->orderBy('assigned_on', 'asc')->get();
        }

        return compact('assignedAssets');
    }

    /**
     * Records consumption of an eligible asset assigned to the employee.
     */
    public function markConsumed(Request $request)
    {
        $asset = Asset::where('id', $request->id)->where('employee_id', auth()->user()->employee?->id)->first();
        if ($asset) {
            $asset->is_recovered = 1;
            $asset->recovered_on = Carbon::now();
            if ($asset->update()) {
                return response()->json(['data' => 'Asset Marked Consumed Successfully']);
            } else {
                return response()->json(['error' => 'An error occurred. Please Try Again.']);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please Try Again.']);
        }
    }

    /**
     * Lists required notices for the employee's audience that still need acknowledgment.
     */
    public function contentNotices()
    {
        try {
            $user = Auth::user();
            $departmentId = $user->employee?->department_id;
            $consentedNoticeIds = NoticeConsent::where([['user_id', $user->id], ['status', 1]])->whereNull('skip_date')->pluck('notice_id');
            $requiredNotices = Notice::where([['is_consent_required', 1], ['status', 1]])->where(function ($q) {
                $q->where('is_consent_required', 1)->orWhere(function ($q2) {
                    $q2->where('is_consent_required', 0)->whereDate('publish_expiry_date', '>', Carbon::now());
                });
            })->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) config('variable.employee_role_id')])->where(function ($q) use ($departmentId) {
                $q->whereNull('department_id')->orWhere('department_id', '');
                if (! empty($departmentId)) {
                    $q->orWhereRaw("? = ANY(string_to_array(department_id, ','))", [$departmentId]);
                }
            })->whereNotIn('id', $consentedNoticeIds)->select('id', 'title')->get();

            return response()->json(['notices' => $requiredNotices], 200);
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Records the employee's acknowledgment of a notice.
     */
    public function storeNoticeConsent(Request $request)
    {
        try {
            $noticeId = $request->id;
            $action = $request->action;
            $notice = Notice::where([['id', $noticeId], ['status', 1]])->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) config('variable.employee_role_id')])->first();
            if (! $notice) {
                throw new Exception('Invalid notice id, please try again.', 422);
            }
            $existingConsent = NoticeConsent::where([['notice_id', $notice->id], ['user_id', Auth::user()->id], ['status', 1]])->first();
            if ($existingConsent && ! $existingConsent->skip_date) {
                throw new Exception('Consent is alredy exists for the same notice.', 400);
            }
            if (! $existingConsent) {
                $existingConsent = new NoticeConsent;
            }
            $existingConsent->notice_id = $notice->id;
            $existingConsent->user_id = Auth::user()->id;
            $existingConsent->ip = $request->ip();
            if ($action == 0) {
                $skipDays = config('variable.notice_consent_skip_days');
                $skipDate = now()->addDays($skipDays);
                $existingConsent->skip_date = $skipDate;
            } else {
                $existingConsent->skip_date = null;
            }
            $existingConsent->save();

            return response()->json(['status' => 'success', 'message' => 'Consent for this notice has been submitted.'], 200);
        } catch (\Throwable $th) {
            return response()->json(['status' => 'failed', 'message' => $th->getMessage()], 500);
        }
    }
}
