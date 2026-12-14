<?php

namespace App\Services\Hr;

use App\Jobs\SendNoticeEmail;
use App\Models\Department;
use App\Models\Notice;
use App\Models\NoticeConsent;
use App\Models\Role;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NoticeService
{
    /**
     * Lists notices for administration with role, department, and notice-type filters.
     */
    public function index(?string $type = null)
    {
        if (auth()->user()->hasPermissionTo('notice_read')) {
            if ($type && ! in_array($type, ['archived', 'recent'])) {
                return ApiPayload::result('error', 'Page does not exist, please check & retry.');
            }
            if ($type == 'archived') {
                $notices = Notice::where('status', false)->orderByDesc('is_pinned')->latest('updated_at')->get();
            } else {
                $today = Carbon::now();
                $lastYear = (clone $today)->subYearNoOverflow();
                $notices = Notice::where(function ($query) use ($today, $lastYear) {
                    return $query->where('status', true)->orWhere(function ($query) use ($today, $lastYear) {
                        return $query->where('status', false)->whereBetween('updated_at', [$lastYear, $today]);
                    });
                })->orderByDesc('status')->orderByDesc('is_pinned')->latest('updated_at')->get();
            }
            $roles = Role::whereNotIn('name', ['admin', 'hr'])->select(['id', 'name'])->get();
            $departments = Department::where('status', 1)->select(['id', 'name'])->get();
            $notices->each(function ($notice) use ($roles, $departments): void {
                $notice->role_names = $roles->whereIn('id', explode(',', $notice->role_id ?? ''))->pluck('name')->values();
                $notice->department_names = $departments->whereIn('id', explode(',', $notice->department_id ?? ''))->pluck('name')->values();
            });

            return compact('notices', 'roles', 'departments', 'type');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads roles and departments for a new notice.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('notice_create')) {
            $roles = Role::whereNotIn('name', ['admin', 'hr'])->get();
            $departments = Department::where('status', 1)->get();

            return compact('roles', 'departments');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Creates a notice with the selected audience and publication settings.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('notice_create')) {
            $notice = new Notice;
            if ($request->is_pinned == 'on') {
                $pinned = 1;
            } else {
                $pinned = 0;
            }
            if ($request->file('attachment')) {
                $attachment = $request->file('attachment');
                $attachmentFileName = time().'.'.$request->file('attachment')->getClientOriginalExtension();
                $attachmentFilePath = 'storage/notice/attachments/';
                $attachment->move($attachmentFilePath, $attachmentFileName);
                $notice->attachment = $attachmentFileName;
            }
            $notice->title = $request->title;
            $notice->description = $request->description;
            $notice->url = $request->url;
            $notice->is_pinned = $pinned;
            if (in_array(config('variable.employee_role_id'), $request->role_id)) {
                $notice->is_consent_required = $request->is_consent_required ?? 0;
                $notice->is_consent_skippable = $request->is_consent_required ? $request->is_consent_skippable ?? 0 : null;
            }
            $notice->publish_expiry_date = $request->publish_expiry_date;
            if ($request->role_id) {
                $notice->role_id = implode(',', $request->role_id);
            }
            if ($request->department_id) {
                $notice->department_id = implode(',', $request->department_id);
            }
            if ($notice->save()) {
                return ApiPayload::result('message', 'Notice created successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads the notice, selected audience, and available department and role choices.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('notice_update')) {
            $notice = Notice::where('id', $id)->first();
            if ($notice->is_consent_required) {
                return ApiPayload::result('error', 'Cannot edit notice in which employee consent is required.');
            }
            $departments = Department::where('status', 1)->get();
            $roles = Role::whereNotIn('name', ['admin', 'hr'])->get();
            $roleId = explode(',', $notice->role_id);
            $departmentId = explode(',', $notice->department_id);

            return compact('notice', 'departments', 'roles', 'roleId', 'departmentId');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the notice and the audience selected to receive it.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('notice_update')) {
            $notice = Notice::where('id', $id)->first();
            if ($notice->is_consent_required) {
                return ApiPayload::result('error', 'Cannot edit notice in which employee consent is required.');
            }
            $oldFile = $notice->attachment;
            if ($request->is_pinned == 'on') {
                $pinned = 1;
            } else {
                $pinned = 0;
            }
            if ($notice) {
                if ($request->file('attachment')) {
                    $attachment = $request->file('attachment');
                    $attachmentFileName = time().'.'.$request->file('attachment')->getClientOriginalExtension();
                    $attachmentFilePath = 'storage/notice/attachments/';
                    $attachment->move($attachmentFilePath, $attachmentFileName);
                    $notice->attachment = $attachmentFileName;
                }
                $notice->title = $request->title;
                $notice->is_pinned = $pinned;
                $notice->description = $request->description;
                $notice->url = $request->url;
                $notice->role_id = $request->role_id ? implode(',', $request->role_id) : null;
                $notice->department_id = $request->department_id ? implode(',', $request->department_id) : null;
                if (in_array(config('variable.employee_role_id'), $request->role_id)) {
                    $notice->is_consent_required = $request->is_consent_required ?? 0;
                    $notice->is_consent_skippable = $request->is_consent_required ? $request->is_consent_skippable ?? 0 : null;
                }
                $notice->publish_expiry_date = $request->publish_expiry_date;
            }
            if ($notice->save()) {
                Storage::delete('/public/notice/attachments/'.$oldFile);

                return ApiPayload::result('message', 'Notice updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Removes the selected notice.
     */
    public function delete($id)
    {
        if (auth()->user()->hasPermissionTo('notice_delete')) {
            $notice = Notice::where('id', $id)->first();
            if ($notice->delete()) {
                Storage::delete('/public/notice/attachments/'.$notice->attachment);

                return ApiPayload::result('message', 'Notice deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Returns the notices visible in the employee-facing view.
     */
    public function view()
    {
        if (auth()->user()->hasPermissionTo('notice_read')) {
            $pinnedNotices = Notice::where('status', '1')->where('is_pinned', '1')->orderby('updated_at', 'desc')->get();
            $generalNotices = Notice::where('status', '1')->where('is_pinned', '0')->whereDate('updated_at', '>', Carbon::now()->subDays(30))->orderby('updated_at', 'desc')->get();
            $notices = collect($generalNotices)->merge($pinnedNotices);

            return compact('notices');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Changes the status of the selected notice.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('notice_update')) {
            $notice = Notice::find($request->id)->update(['status' => $request->status]);

            return response()->json(['success' => 'Status changed successfully.']);
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Sends the published notice to the selected audience.
     */
    public function sendNotice(Request $request)
    {
        if (auth()->user()->hasPermissionTo('notice_create')) {
            $responseId = $request->id;
            $details = ['responseId' => $responseId];
            // send all mail in the queue.
            $job = (new SendNoticeEmail($details))->delay(now()->addSeconds(5));
            dispatch($job);
            if ($job) {
                return response()->json(['success' => 'Email Sent Successfully']);
            } else {
                return response()->json(['error' => 'An error occurred.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Publishes the selected notice again.
     */
    public function republish(Request $request)
    {
        if (! auth()->user()->hasPermissionTo('notice_update')) {
            if (true) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Access'], 403);
            }

            return ApiPayload::result('error', 'Unauthorized Access');
        }
        $request->validate(['notice_id' => ['required', 'integer', 'exists:notices,id'], 'publish_expiry_date' => ['required', 'date', 'after:today']]);
        $notice = Notice::where('id', $request->notice_id)->first();
        if (! $notice) {
            if (true) {
                return response()->json(['success' => false, 'message' => 'Notice not found. Please check & retry.'], 404);
            }

            return ApiPayload::result('error', 'Notice not found. Please check & retry.');
        }
        $notice->publish_expiry_date = $request->publish_expiry_date;
        $notice->updated_at = Carbon::now();
        if ($notice->save()) {
            if (true) {
                return response()->json(['success' => true, 'message' => 'Notice republished successfully.']);
            }

            return ApiPayload::result('message', 'Notice republished successfully.');
        }
        if (true) {
            return response()->json(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
        }

        return ApiPayload::result('error', 'An error occurred. Please try again.');
    }

    /**
     * Updates whether the notice appears as pinned.
     */
    public function changePinStatus(Request $request)
    {
        $notice = Notice::where('id', $request->id)->first();
        if (! $notice) {
            return response()->json(['error' => 'Notice not found, please check & retry.']);
        }
        $notice->is_pinned = $request->is_pinned;
        if ($notice->save()) {
            $updatedStatus = $notice->is_pinned ? 'pinned' : 'unpinned';

            return response()->json(['success' => "Notice {$updatedStatus} successfully."]);
        } else {
            $updatedStatus = $request->is_pinned ? 'pinned' : 'unpinned';

            return response()->json(['error' => "Notice could not be {$updatedStatus}, please retry."]);
        }
    }

    /**
     * Updates whether the notice requires employee acknowledgment.
     */
    public function toggleConsent(Request $request)
    {
        $request->validate(['notice_id' => 'required|exists:notices,id', 'kepp_consents' => 'required|in:0,1', 'action_type' => 'required|in:0,1', 'skippable' => 'required|in:0,1']);
        try {
            if (! auth()->user()->hasPermissionTo('notice.toggle_consent')) {
                throw new Exception('Unauthorized Access', 403);
            }
            $notice = Notice::where('id', $request->notice_id)->whereRaw("? = ANY(string_to_array(role_id, ','))", [(string) config('variable.employee_role_id')])->first();
            if (! $notice) {
                throw new Exception('Notice not found, please check & retry.', 404);
            }
            $notice->is_consent_required = ! $notice->is_consent_required;
            if ($request->action_type == 0) {
                if ($request->kepp_consents == 1) {
                    NoticeConsent::where('notice_id', $notice->id)->update(['status' => 0]);
                } else {
                    NoticeConsent::where('notice_id', $notice->id)->delete();
                }
            } else {
                $notice->is_consent_skippable = $request->skippable;
            }
            $notice->save();

            return response()->json(['code' => 200, 'message' => 'Notice consent toggled successfully.']);

            return ApiPayload::result('message', 'Notice consent toggled successfully.');
        } catch (\Throwable $th) {
            return response()->json(['code' => $th->getCode() ? $th->getCode() : 0, 'message' => $th->getMessage()]);
        }
    }

    /**
     * Lists the acknowledgments recorded for the selected notice.
     */
    public function getConsents($id)
    {
        try {
            if (! auth()->user()->hasPermissionTo('notice.read_consents')) {
                throw new Exception('Unauthorized Access', 403);
            }
            $notice = Notice::find($id);
            if (! $notice) {
                return response()->json(['error' => 'Notice not found'], 404);
            }
            $consents = NoticeConsent::with('user')->where('notice_id', $id)->get()->map(function ($consent) {
                return ['employee_name' => $consent->user->name, 'employee_id' => $consent->user->employee->employee_id ?? $consent->user->id, 'consented_at' => $consent->created_at->format('d M Y, h:i A'), 'consent_status' => $consent->skip_date ? 'Skipped' : 'Consented', 'badge_bg' => $consent->skip_date ? 'outline-warning' : 'outline-success', 'skip_date_passed' => $consent->skip_date ? $consent->skip_date->lessThan(now()) : false, 'skip_date' => $consent->skip_date ? $consent->skip_date->format('d M Y, h:i A') : '-'];
            });

            return response()->json(['notice' => ['title' => $notice->title, 'published_at' => $notice->updated_at->format('d M Y')], 'consents' => $consents]);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 403);
        }
    }
}
