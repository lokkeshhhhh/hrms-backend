<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\KnowledgeBase;
use App\Models\Skill;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class KnowledgeBaseService
{
    /**
     * Lists knowledge base entries for the module overview.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_read')) {
            $knowledgeBase = KnowledgeBase::where('created_by', auth()->user()->id)->get();

            return compact('knowledgeBase');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads article categories for a new knowledge base entry.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_create')) {
            $categories = Skill::where('status', '1')->where('department', auth()->user()->employee->department_id)->get();

            return compact('categories');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Submits an employee knowledge base entry.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_create')) {
            $knowledgeBase = new KnowledgeBase;
            $knowledgeBase->department_id = auth()->user()->employee->department_id;
            $knowledgeBase->category_id = $request->category_id;
            $knowledgeBase->title = $request->title;
            $knowledgeBase->link = $request->link;
            $knowledgeBase->description = $request->description;
            $knowledgeBase->created_by = auth()->user()->id;
            if ($knowledgeBase->save()) {
                return ApiPayload::result('message', 'Added Knowledge Base Successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the employee's entry and the available department and category choices for editing.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update')) {
            $knowledgeBase = KnowledgeBase::where('id', $id)->where('created_by', auth()->user()->id)->first();
            if ($knowledgeBase) {
                $departments = Department::where('status', '1')->get();
                $categories = Skill::where('status', '1')->where('department', $knowledgeBase->department_id)->get();

                return compact('knowledgeBase', 'departments', 'categories');
            } else {
                return ApiPayload::result('error', "You don't have access rights");
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected knowledge base entry.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update')) {
            $knowledgeBase = KnowledgeBase::where('id', $id)->first();
            if ($knowledgeBase) {
                $knowledgeBase->category_id = $request->category_id;
                $knowledgeBase->title = $request->title;
                $knowledgeBase->link = $request->link;
                $knowledgeBase->description = $request->description;
                $knowledgeBase->updated_by = auth()->user()->id;
                if ($knowledgeBase->update()) {
                    return ApiPayload::result('message', 'Updated Knowledge Base Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', "You don't have access rights");
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected knowledge base entry.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_read')) {
            $knowledgeBase = KnowledgeBase::where('id', $id)->first();

            return compact('knowledgeBase');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected knowledge base entry.
     */
    public function show()
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_read')) {
            $knowledgeBase = KnowledgeBase::where('status', '1')->where('department_id', auth()->user()->employee->department_id)->get();

            return compact('knowledgeBase');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Marks a knowledge base entry as outdated.
     */
    public function outdate(Request $request)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update')) {
            $knowledgeBase = KnowledgeBase::where('id', $request->id)->first();
            if ($knowledgeBase) {
                $knowledgeBase->is_outdated = 1;
                $knowledgeBase->remarks = $request->remarks;
                $knowledgeBase->updated_by = auth()->user()->id;
                if ($knowledgeBase->update()) {
                    return response()->json(['message' => 'Knowledge marked out dated successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }
}
