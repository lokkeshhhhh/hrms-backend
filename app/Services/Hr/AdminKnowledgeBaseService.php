<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\KnowledgeBase;
use App\Models\Skill;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class AdminKnowledgeBaseService
{
    /**
     * Lists knowledge base entries for the module overview.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_read_all')) {
            $knowledgeBase = KnowledgeBase::all();

            return compact('knowledgeBase');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads departments for a new knowledge base entry.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_create_all')) {
            $departments = Department::where('status', '1')->get();

            return compact('departments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a knowledge base entry from the administrative form.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_create_all')) {
            $knowledgeBase = new KnowledgeBase;
            $knowledgeBase->department_id = $request->department_id;
            $knowledgeBase->category_id = $request->category_id;
            $knowledgeBase->title = $request->title;
            $knowledgeBase->link = $request->link;
            $knowledgeBase->description = $request->description;
            $knowledgeBase->created_by = auth()->user()->id;
            $knowledgeBase->status = 1;
            $knowledgeBase->level = $request->level;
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
     * Loads the article, departments, and categories for an administrative edit.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update_all')) {
            $knowledgeBase = KnowledgeBase::where('id', $id)->first();
            $departments = Department::where('status', '1')->get();
            $categories = Skill::where('status', '1')->where('department', $knowledgeBase->department_id)->get();

            return compact('knowledgeBase', 'departments', 'categories');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected knowledge base entry.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update_all')) {
            $knowledgeBase = KnowledgeBase::where('id', $id)->first();
            if ($knowledgeBase) {
                $knowledgeBase->department_id = $request->department_id;
                $knowledgeBase->category_id = $request->category_id;
                $knowledgeBase->title = $request->title;
                $knowledgeBase->link = $request->link;
                $knowledgeBase->description = $request->description;
                $knowledgeBase->level = $request->level;
                $knowledgeBase->updated_by = auth()->user()->id;
                if ($knowledgeBase->update()) {
                    return ApiPayload::result('message', 'Updated Knowledge Base Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', 'Unauthorised Access');
            }
        }
    }

    /**
     * Lists available knowledge base categories.
     */
    public function fetchCategory(Request $request)
    {
        $categories = Skill::where('status', '1')->where('department', $request->id)->get();

        return response()->json(['data' => $categories]);
    }

    /**
     * Records administrative approval of a knowledge base entry.
     */
    public function approve(Request $request)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update_all')) {
            $knowledgeBase = KnowledgeBase::where('id', $request->id)->first();
            if ($knowledgeBase) {
                $knowledgeBase->status = 1;
                $knowledgeBase->approved_by = auth()->user()->id;
                if ($knowledgeBase->update()) {
                    return response()->json(['message', 'Knowledge Base Item Approved Successfully.']);
                } else {
                    return response()->json(['error', 'An error occurred. Please try again.']);
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records administrative rejection of a knowledge base entry.
     */
    public function reject(Request $request)
    {
        if (auth()->user()->hasPermissionTo('knowledge_base_update_all')) {
            $knowledgeBase = KnowledgeBase::where('id', $request->id)->first();
            if ($knowledgeBase) {
                $knowledgeBase->status = 2;
                $knowledgeBase->remarks = $request->remarks;
                $knowledgeBase->updated_by = auth()->user()->id;
                if ($knowledgeBase->update()) {
                    if ($knowledgeBase->delete()) {
                        return response()->json(['message', 'Knowledge Base Item Deleted Successfully.']);
                    }
                } else {
                    return response()->json(['error', 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the featured status of a knowledge base entry.
     */
    public function markStar(Request $request)
    {
        $knowledgeBase = KnowledgeBase::where('id', $request->id)->first();
        if ($knowledgeBase) {
            $knowledgeBase->star = $request->status;
            if ($knowledgeBase->update()) {
                return response()->json(['success' => 'Marked Star Successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }
}
