<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\Permission;
use App\Models\TicketCategory;
use App\Models\User;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicketCategoryService
{
    /**
     * Lists ticket categories for the module overview.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('ticket_category.read')) {
            $ticketCategories = TicketCategory::all();

            return compact('ticketCategories');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads departments and users for a new ticket category.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('ticket_category.create')) {
            $departments = Department::where('status', '1')->get();
            $users = User::select(['id', 'name'])->permission('ticket.support_view')->get();

            return compact('departments', 'users');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Creates a ticket category and configures its department and permission associations.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('ticket_category.create')) {
            $emailsArray = explode(',', $request->emails);
            foreach ($emailsArray as $item) {
                $emailsTrimmedArray[] = trim($item);
            }
            $emails = implode(', ', $emailsTrimmedArray);
            $department = Department::where('id', $request->department_id)->first();
            $ticketCategoryId = 'ST'.strtoupper(substr(Str::slug($department->name), 0, 2)).strtoupper(substr(Str::slug($request->name), 0, 2)).rand(1, 99);
            // $permissionName = 'support_ticket_'.Str::slug($request->name);
            $isRestricted = (bool) $request->is_restricted;
            $ticketCategory = new TicketCategory([
                'department_id' => $request->department_id,
                'name' => $request->name,
                'allowed_window' => $request->allowed_window,
                'is_restricted' => $isRestricted,
                'add_reporting_manager' => $request->add_reporting_manager ?? false,
                'display_notice' => $isRestricted ? $request->display_notice : null,
                'emails' => $emails,
                'ticket_category_id' => $ticketCategoryId,
                // 'permission' => $permissionName,
                'permission' => null,
                'user_id' => $request->user_id,
            ]);
            if ($ticketCategory->save()) {
                // * Deprecated on 03/10/2024 after discussion with Abhijeet Sir.
                // Permission::create([
                //     'name' => $ticketCategory->permission,
                // ]);
                return ApiPayload::result('message', 'Ticket category added successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads the category and the departments and users available for assignment.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('ticket_category.update')) {
            $ticketCategory = TicketCategory::where('id', $id)->first();
            $departments = Department::where('status', '1')->get();
            $users = User::select(['id', 'name'])->permission('ticket.support_view')->get();

            return compact('ticketCategory', 'departments', 'users');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the category and its associated departments.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('ticket_category.update')) {
            $ticketCategory = TicketCategory::where('id', $id)->first();
            if ($ticketCategory) {
                $department = Department::where('id', $request->department_id)->first();
                $ticketCategoryId = 'ST'.strtoupper(substr(Str::slug($department->name), 0, 2)).strtoupper(substr(Str::slug($request->name), 0, 2));
                $emailsArray = explode(',', $request->emails);
                foreach ($emailsArray as $item) {
                    $emailsTrimmedArray[] = trim($item);
                }
                $emails = implode(', ', $emailsTrimmedArray);
                $isRestricted = (bool) $request->is_restricted;
                $ticketCategory->allowed_window = $request->allowed_window;
                $ticketCategory->is_restricted = $isRestricted;
                $ticketCategory->add_reporting_manager = $request->add_reporting_manager ?? false;
                $ticketCategory->display_notice = $isRestricted ? $request->display_notice : null;
                $ticketCategory->department_id = $request->department_id;
                $ticketCategory->name = $request->name;
                $ticketCategory->ticket_category_id = $ticketCategoryId;
                $ticketCategory->user_id = $request->user_id;
                $ticketCategory->emails = $emails;
                if ($ticketCategory->update()) {
                    return ApiPayload::result('message', 'Ticket Category Updated Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Changes the status of the selected ticket category.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('ticket_category.update')) {
            $ticketCategory = TicketCategory::where('id', $request->id)->first();
            if ($ticketCategory) {
                $ticketCategory->status = $request->status;
                if ($ticketCategory->update()) {
                    return response()->json(['success' => 'Status updated successfully.']);
                } else {
                    return response()->json(['error' => ' An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'Unauthorized Access']);
            }
        }
    }
}
