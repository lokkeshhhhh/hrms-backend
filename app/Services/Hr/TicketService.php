<?php

// * USE "./vendor/bin/pint app/Http/Controllers/TicketController.php" for formatting. Always format before committing.

namespace App\Services\Hr;

use App\Events\ActivityLog;
use App\Http\Requests\TicketReplyRequest;
use App\Http\Requests\TicketRequest;
use App\Jobs\TicketGenerateEmail;
use App\Mail\TicketStatusUpdated;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketParticipantHistory;
use App\Models\TicketReply;
use App\Models\User;
use App\Support\ApiPayload;
use App\Support\PrivateMedia;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TicketService
{
    public function __construct()
    {
        // $this->middleware(['auth', 'permission:ticket.read']);
    }

    /**
     * Groups visible tickets into active, closed, and cancelled lists.
     */
    public function index()
    {
        /** @var User */
        $authUser = auth()->user();
        $employees = Employee::working()->orderBy('fname', 'asc')->selectEmployeeFields(['id', 'user_id', 'employee_id', 'fname', 'mname', 'lname', 'is_hidden', 'status'])->get();
        if ($authUser->hasPermissionTo('ticket.status_update')) {
            $tickets = Ticket::with('latestReply:id,is_requester_visible,ticket_replies.ticket_id,created_at')->latest()->get();
        } elseif ($authUser->hasPermissionTo('ticket.support_view')) {
            $ticketCategoriesArr = TicketCategory::where('user_id', $authUser->id)->pluck('id')->toArray();
            $tickets = Ticket::with('latestReply:id,is_requester_visible,ticket_replies.ticket_id,created_at')->where('raised_by', $authUser->id)->orWhere(function ($query) use ($ticketCategoriesArr) {
                $query->whereIn('category_id', $ticketCategoriesArr);
            })->latest()->get();
        } else {
            $tickets = Ticket::with('latestReply:id,is_requester_visible,ticket_replies.ticket_id,created_at')->where('raised_by', $authUser->id)->latest()->get();
        }
        $activeTickets = $tickets->whereIn('status', ['0', '1'])->values()->all();
        $closedTickets = $tickets->whereIn('status', ['2', '3'])->values()->all();
        $cancelledTickets = $tickets->where('status', '4')->values()->all();

        return compact('activeTickets', 'closedTickets', 'cancelledTickets', 'employees');
    }

    /**
     * Loads departments for a new internal support ticket.
     */
    public function create()
    {
        $departments = Department::where('status', '1')->whereRelation('ticketCategories', 'status', '1')->get();

        return compact('departments');
    }

    /**
     * Opens an internal support ticket in the selected department and category.
     */
    public function store(TicketRequest $request)
    {
        $authUser = auth()->user();
        /** @var Department|null */
        $department = Department::where('id', $request->department_id)->select(['id', 'name'])->first();
        if (is_null($department)) {
            return ApiPayload::result('error', 'Department not found.');
        }
        /** @var TicketCategory|null */
        $ticketCategory = TicketCategory::where('id', $request->category_id)->first();
        if (is_null($ticketCategory)) {
            return ApiPayload::result('error', 'Category not found.');
        }
        if ($ticketCategory->is_restricted) {
            return ApiPayload::result('error', 'Cannot create ticket for the given category.');
        }
        // ticket id = departname + fy start + random 6 digit alphanumeric string.
        $startYear = date('m') >= 4 ? date('y') : date('y') - 1;
        $departmentName = strtoupper(substr($department->name, 0, 2));
        do {
            $ticketId = $departmentName.$startYear.substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
        } while (Ticket::where('ticket_id', $ticketId)->exists());
        /** @var Ticket|null */
        // $oldTicket = Ticket::where('ticket_id', 'LIKE', '%'.$departmentName.'%')->latest()->select('ticket_id')->first();
        // if ($oldTicket && $oldTicket->ticket_id) {
        //     $ticketId = $departmentName.(substr($oldTicket->ticket_id, 2) + 1);
        // }
        $ticket = new Ticket;
        $ticket->ticket_id = $ticketId;
        $ticket->department_id = $department->id;
        $ticket->category_id = $ticketCategory->id;
        $ticket->event_date = $ticketCategory->allowed_window > 0 ? Carbon::parse($request->event_date) : null;
        $ticket->subject = $request->subject;
        $ticket->description = $request->description;
        $ticket->raised_by = $authUser->id;
        $ticket->ticket_slug = Str::random(20);
        if (! empty($request->hasFile('file'))) {
            $filename = $ticketId;
            $file = storeMedia($request->file('file'), $filename, 'storage/images/ticket/');
            $ticket->file = $file;
        }
        $ticket->save();
        if ($ticketCategory->add_reporting_manager && isset(optional($ticket->raisedBy->employee)->reporting_manager_id)) {
            $this->createParticipantHistory($ticket->id, $ticket->raisedBy->employee->reporting_manager_id, 'added');
        }
        $emails = [];
        $categoryUserEmail = optional($ticket->category->User)->email;
        $categoryDepartmentEmails = $ticket->category->emails;
        if ($categoryUserEmail) {
            array_push($emails, $categoryUserEmail);
        }
        if ($categoryDepartmentEmails) {
            array_push($emails, ...explode(', ', $categoryDepartmentEmails));
        }
        // send all mail in the queue.
        $job = (new TicketGenerateEmail($ticket, $emails))->delay(now());
        dispatch($job);

        return ApiPayload::result('message', 'Ticket raised successfully.');
    }

    /**
     * Lists support ticket categories for the selected department.
     */
    public function fetchCategory(Request $request)
    {
        $ticketCategories = TicketCategory::where('department_id', $request->id)->where('status', 1)->select(['id', 'name', 'status', 'allowed_window', 'is_restricted', 'display_notice'])->get();

        return response()->json(['data' => $ticketCategories]);
    }

    /**
     * Loads the ticket conversation with replies, participants, and the current user's context.
     */
    public function view($ticketSlug)
    {
        /** @var User */
        $authUser = auth()->user();
        $isAjaxRequest = false;
        // * Ticket fetch
        $adminRole = $authUser->hasRole('admin');
        $ticket = $this->visibleTickets($authUser)->where('ticket_slug', $ticketSlug);
        /** @var Ticket|null */
        $ticket = $ticket->with('category:id,name,emails')->first();
        if (is_null($ticket)) {
            return recordNotFoundError($isAjaxRequest);
        }
        // * Users added via emails will be able to take all actions.
        $isAddedViaEmail = in_array($authUser->email, array_map('trim', explode(',', $ticket->category?->emails ?? '')), true);
        // * Loading replies
        if ($ticket->raised_by == $authUser->id) {
            $ticket->load(['replies' => function ($query) {
                $query->where('is_requester_visible', true)->with('ticketParticipantHistory');
            }]);
        } else {
            $ticket->load('replies.ticketParticipantHistory');
        }
        $replies = $ticket->replies;
        $replyCount = count($replies);
        // * Users for adding/removing.
        $ticketId = $ticket->id;
        $adminUserIds = User::active()->role('admin')->pluck('id');
        $excludedIds = array_filter([...$adminUserIds, $authUser->id, $ticket->assigned_to, $ticket->raised_by]);
        $users = User::active()->where(function ($query) use ($excludedIds) {
            $query->whereNotIn('id', $excludedIds);
        })->where(function ($query) use ($ticketId) {
            $query->whereDoesntHave('latestTicketParticipantHistory', function ($subQuery) use ($ticketId) {
                $subQuery->where('ticket_id', $ticketId)->where('action', 'added');
            });
        })->select(['id', 'name'])->get();
        $addedUsers = User::whereHas('latestTicketParticipantHistory', function ($subQuery) use ($ticketId) {
            $subQuery->where('ticket_id', $ticketId)->where('action', 'added');
        })->select(['id', 'name'])->get();
        if ($adminRole) {
            $role = 'admin';
        } elseif ($authUser->hasRole('hr')) {
            $role = 'hr';
        } else {
            $role = 'other';
        }

        return compact('ticket', 'replies', 'role', 'users', 'authUser', 'replyCount', 'addedUsers', 'isAddedViaEmail');
    }

    /**
     * Removes the selected internal support ticket.
     */
    public function destroy(Ticket $ticket)
    {
        $this->visibleTickets(auth()->user())->findOrFail($ticket->id);
        $ticket->delete();

        return ApiPayload::result('message', 'Ticket deleted successfully.');
    }

    /**
     * Updates the ticket status and records the associated ticket activity.
     */
    public function changeStatus(Request $request)
    {
        $authUser = auth()->user();
        /** @var Ticket|null */
        $ticket = $this->visibleTickets($authUser)->findOrFail($request->id);
        $ticket->status = $request->status;
        $ticket->closed_by = $authUser->id;
        $ticket->save();
        $this->sendStatusUpdateMail($ticket);
        $this->removeTicketMembers($ticket->id);

        return response()->json(['message' => 'Status changed successfully.']);
    }

    /**
     * Adds a reply to the selected ticket and handles any submitted attachment.
     */
    public function reply(TicketReplyRequest $request, Ticket $ticket)
    {
        // TODO: Additional checks apart from the permission to be applied, e.g. the reply can only be by either an admin or who raised the ticket or the one who has been assigned the ticket. Also confirm if someone having the permission ticket.status_update can reply.
        /** @var User */
        $authUser = auth()->user();
        $this->visibleTickets($authUser)->findOrFail($ticket->id);
        $ticketReply = new TicketReply;
        $ticketReply->ticket_id = $ticket->id;
        $ticketReply->is_requester_visible = $ticket->raised_by == $authUser->id || $request->boolean('for_everyone');
        $ticketReply->message = $request->message;
        $ticketReply->reply_by = $authUser->id;
        if (! empty($request->hasfile('file'))) {
            $filename = $ticket->ticket_id.random_int(1, 9999);
            $file = storeMedia($request->file('file'), $filename, 'storage/images/ticket/');
            $ticketReply->file = $file;
        }
        $ticketReply->save();
        if ($ticketReply->is_requester_visible == true) {
            $ticket->status = 1;
            $ticket->save();
        }
        // TODO: Raise an ActivityLog event for all the members added to the ticket.
        if ($authUser->id != $ticket->raised_by && $ticketReply->is_requester_visible == 1) {
            $activity = ['message' => 'Ticket: A new reply came on ticket with subject - '.$ticket->subject, 'type' => 'create', 'sender_id' => $authUser->id, 'receiver_id' => $ticket->raised_by];
            ActivityLog::dispatch($activity);
        }

        return ApiPayload::result('message', 'Reply added successfully.');
    }

    /**
     * Updates the employee assigned to handle the ticket.
     */
    public function assign(Request $request)
    {
        /** @var Ticket|null */
        $ticket = Ticket::where('id', $request->ticket_id)->first();
        if (is_null($ticket)) {
            return recordNotFoundError(true);
        }
        $ticket->assigned_to = $request->assigned_to;
        $ticket->save();

        return response()->json(['success' => 'Ticket assigned successfully.', 'assigned_to' => $ticket->assignedTo->name]);
    }

    /**
     * Lists tickets assigned to the current user.
     */
    public function assignedTickets()
    {
        /** @var User */
        $authUser = auth()->user();
        // ! Deprecated
        // $allSupportPermissions = $authUser->getAllPermissions()
        //     ->filter(function ($permission) {
        //         return Str::startsWith($permission->name, 'support_ticket');
        //         //stristr is like preg_match which can be used instead of startsWith
        //     })
        //     ->pluck('name')
        //     ->all();
        $tickets = Ticket::where('assigned_to', $authUser->id)->orWhere(function ($query) {
            $query->whereHas('latestTicketParticipantHistory', function ($subQuery) {
                $subQuery->where('action', 'added');
            });
        })->orWhere(function ($query) use ($authUser) {
            $query->whereHas('category', function ($subQuery) use ($authUser) {
                $subQuery->whereRaw("? = ANY(string_to_array(emails, ','))", [$authUser->email]);
            });
        });
        // ! Deprecated
        // if (count($allSupportPermissions) > 0) {
        //     $tickets = $tickets->orWhere(function ($query) use ($allSupportPermissions) {
        //         $query->whereHas('category', function ($subQuery) use ($allSupportPermissions) {
        //             $subQuery->whereIn('permission', $allSupportPermissions);
        //         });
        //     });
        // }
        $tickets = $tickets->latest()->get();
        $activeTickets = $tickets->whereIn('status', ['0', '1'])->values()->all();
        $closedTickets = $tickets->whereIn('status', ['2', '3'])->values()->all();
        $cancelledTickets = $tickets->where('status', '4')->values()->all();

        return compact('activeTickets', 'closedTickets', 'cancelledTickets');
    }

    /**
     * Removes the selected reply from the ticket conversation.
     */
    public function deleteReply(Request $request, TicketReply $ticketReply)
    {
        $user = $request->user();
        $this->visibleTickets($user)->findOrFail($ticketReply->ticket_id);
        abort_unless($user->hasRole('admin') || $ticketReply->reply_by == $user->id, 403);
        $ticketReply->delete();

        return response()->json(['message' => 'Reply deleted successfully.']);
    }

    /**
     * Cancels the ticket.
     */
    public function cancel(Request $request)
    {
        /** @var Ticket|null */
        $ticket = $this->visibleTickets($request->user())->with('category:id,emails', 'raisedBy:id,email')->findOrFail($request->id);
        abort_unless($request->user()->hasRole('admin') || $ticket->raised_by == $request->user()->id, 403);
        $ticket->status = 4;
        $ticket->save();
        $this->sendStatusUpdateMail($ticket);
        $this->removeTicketMembers($ticket->id);

        return response()->json(['success' => 'Ticket cancelled successfully.']);
    }

    /**
     * Adds participants to the support ticket conversation.
     */
    public function addMember(Request $request, Ticket $ticket)
    {
        // TODO: Add check - Only user not already added can be made a member of the ticket. Raise an ActivityLog to the added member.
        /** @var User $user */
        $authUser = auth()->user();
        if (! $authUser->hasRole('admin') && $ticket->assigned_to != $authUser->id && $authUser->cannot('ticket.status_update')) {
            return unauthorizedAccessError(true);
        }
        if ($ticket->status != 0 && $ticket->status != 1) {
            return response()->json(['message' => 'Ticket status has been updated, cannot perform this action.'], 400);
        }
        $this->createParticipantHistory($ticket->id, $request->user_id, 'added', $isPerformedByRequired = true);

        return response()->json(['message' => 'Participant added successfully.']);
    }

    /**
     * Removes the selected participants from the ticket.
     */
    public function removeMembers(Request $request, Ticket $ticket)
    {
        // TODO: Add check - Only added member can be removed.
        /** @var User $user */
        $authUser = auth()->user();
        if (! $authUser->hasRole('admin') && $ticket->assigned_to != $authUser->id && $authUser->cannot('ticket.status_update')) {
            return unauthorizedAccessError(true);
        }
        if ($ticket->status != 0 && $ticket->status != 1) {
            return response()->json(['message' => 'Ticket status has been updated, cannot perform this action.'], 400);
        }
        $this->removeTicketMembers($ticket->id, $request->users, $isPerformedByRequired = true);

        return response()->json(['message' => 'Participant(s) removed successfully.']);
    }

    /**
     * Records changes to the people taking part in the ticket.
     */
    private function createParticipantHistory(int|string $ticketId, int|string $userId, string $type, bool $isPerformedByRequired = false)
    {
        /** @var User $user */
        $authUser = auth()->user();
        $ticketParticipantHistory = new TicketParticipantHistory(['ticket_id' => $ticketId, 'user_id' => $userId, 'performed_by_user_id' => $isPerformedByRequired ? $authUser->id : null, 'action' => $type]);
        $ticketParticipantHistory->save();
        $systemTicketReply = new TicketReply(['ticket_id' => $ticketId, 'ticket_participant_history_id' => $ticketParticipantHistory->id, 'is_requester_visible' => false, 'message' => 'System generated reply: '.($isPerformedByRequired ? 'Participant '.$type.' by '.$authUser->name : $ticketParticipantHistory->user->name.' was '.$type)]);
        $systemTicketReply->save();
    }

    /**
     * Pushes TicketStatusUpdated email to queue for ticket raiser and ticket category department emails, if any.
     */
    private function sendStatusUpdateMail(Ticket $ticket)
    {
        $emails = [];
        if ($ticket->raisedBy->email) {
            $emails[] = $ticket->raisedBy->email;
        }
        if ($ticket->category->emails) {
            $departmentMails = explode(', ', $ticket->category->emails);
            array_push($emails, ...$departmentMails);
        }
        foreach ($emails as $key => $email) {
            $type = $ticket->raisedBy->email == $email ? 2 : 1;
            Mail::to($email)->queue(new TicketStatusUpdated($ticket, $type));
        }
    }

    /**
     * Filters Ticket instances by employee_id (required), start_date & end_date (if any, applied on created_at).
     */
    public function filter(Request $request)
    {
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $userId = $request->employee;
        if (is_null($userId)) {
            return ApiPayload::result('error', 'Please select an employee first.');
        }
        /** @var Builder */
        $tickets = Ticket::query();
        if ($request->employee) {
            $tickets = $tickets->raisedBy($userId);
        }
        if ($request->start_date) {
            $tickets = $tickets->where('created_at', '>', Carbon::parse($request->start_date)->startOfDay());
        }
        if ($request->end_date) {
            $tickets = $tickets->where('created_at', '<', Carbon::parse($request->end_date)->endOfDay());
        }
        $tickets = $tickets->latest('created_at')->get();
        $activeTickets = $tickets->whereIn('status', ['0', '1'])->values()->all();
        $closedTickets = $tickets->whereIn('status', ['2', '3'])->values()->all();
        $cancelledTickets = $tickets->where('status', '4')->values()->all();
        $employeeId = $userId;
        $start = $request->start_date;
        $end = $request->end_date;

        return compact('activeTickets', 'closedTickets', 'cancelledTickets', 'employees', 'employeeId', 'start', 'end');
    }

    /**
     * Removes ticket participant associations.
     */
    private function removeTicketMembers(int $ticketId, ?array $userIds = null, bool $isPerformedByRequired = false)
    {
        if (is_null($userIds)) {
            /** @var array $userIds */
            $userIds = User::whereHas('latestTicketParticipantHistory', function ($subQuery) use ($ticketId) {
                $subQuery->where('ticket_id', $ticketId)->where('action', 'added');
            })->pluck('id')->sort()->all();
        }
        foreach ($userIds as $key => $userIdToBeRemoved) {
            $this->createParticipantHistory($ticketId, $userIdToBeRemoved, 'removed', $isPerformedByRequired);
        }
    }

    /**
     * Returns the attachment stored against the ticket.
     */
    public function attachment(Ticket $ticket)
    {
        $this->visibleTickets(auth()->user())->findOrFail($ticket->id);

        return PrivateMedia::download('images/ticket', $ticket->file);
    }

    /**
     * Returns the attachment stored against a ticket reply.
     */
    public function replyAttachment(TicketReply $reply)
    {
        $user = auth()->user();
        $ticket = $this->visibleTickets($user)->findOrFail($reply->ticket_id);
        abort_if($ticket->raised_by == $user->id && ! $reply->is_requester_visible, 404);

        return PrivateMedia::download('images/ticket', $reply->file);
    }

    /**
     * Scopes the ticket query to records visible to the current user.
     */
    private function visibleTickets(User $user): \Illuminate\Database\Eloquent\Builder
    {
        $tickets = Ticket::query();
        if ($user->hasRole('admin')) {
            return $tickets;
        }

        return $tickets->where(function ($query) use ($user): void {
            $query->where('raised_by', $user->id)->orWhere('assigned_to', $user->id)
                ->orWhereHas('latestTicketParticipantHistory', fn ($history) => $history->where('action', 'added'))
                ->orWhereHas('category', fn ($category) => $category->whereRaw("? = ANY(regexp_split_to_array(emails, '[[:space:]]*,[[:space:]]*'))", [$user->email]));
        });
    }
}
