<?php

namespace App\Services\Recruitment;

use App\Models\InterpersonalSkill;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InterpersonalSkillService
{
    /**
     * Lists interpersonal skills for the module overview.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_read')) {
            $interpersonalSkills = InterpersonalSkill::all();

            return compact('interpersonalSkills');
        } else {
            return ApiPayload::result('error', 'Unauthorised Error');
        }
    }

    /**
     * Returns the new skill form payload after checking permission to create interpersonal skills.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_create')) {
            return [];
        } else {
            return ApiPayload::result('error', 'Unauthorised Error');
        }
    }

    /**
     * Creates an interpersonal skill after checking for a duplicate name.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_create')) {
            if (InterpersonalSkill::where('name', $request->name)->first()) {
                return ApiPayload::result('error', 'Interpersonal Skill with name name already exists.');
            } else {
                $interpersonalSkill = new InterpersonalSkill;
                $interpersonalSkill->name = $request->name;
                if ($interpersonalSkill->save()) {
                    return ApiPayload::result('message', 'Interpersonal Skill Added Successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Error');
        }
    }

    /**
     * Loads the interpersonal skill for editing.
     *
     * @param  InterpersonalSkill  $interpersonalSkill
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_update')) {
            $interpersonalSkill = InterpersonalSkill::where('id', $id)->first();
            if ($interpersonalSkill) {
                return compact('interpersonalSkill');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Error');
        }
    }

    /**
     * Renames an interpersonal skill after checking the name is available.
     *
     * @param  InterpersonalSkill  $interpersonalSkill
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_update')) {
            $interpersonalSkill = InterpersonalSkill::where('id', $id)->first();
            if ($interpersonalSkill) {
                $existingSkill = InterpersonalSkill::where('name', $request->name)->where('id', '!=', $interpersonalSkill->id)->first();
                if ($existingSkill) {
                    return ApiPayload::result('error', 'Interpersonal Skill with name name already exists.');
                } else {
                    $interpersonalSkill->name = $request->name;
                    if ($interpersonalSkill->update()) {
                        return ApiPayload::result('message', 'Interpersonal Skill Updated Successfully.');
                    } else {
                        return ApiPayload::result('error', 'An error occurred. Please try again.');
                    }
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Error');
        }
    }

    /**
     * Changes the status of the selected interpersonal skill.
     *
     * @param  InterpersonalSkill  $interpersonalSkill
     * @return Response
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('interpersonal_skill_update')) {
            $interpersonalSkill = InterpersonalSkill::where('id', $request->id)->first();
            if ($interpersonalSkill) {
                $interpersonalSkill->status = $request->status;
                if ($interpersonalSkill->update()) {
                    return response()->json(['success' => 'Status updated successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Error']);
        }
    }
}
