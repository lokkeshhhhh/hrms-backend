<?php

namespace App\Services\Recruitment;

use App\Models\InterpersonalSkill;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InterpersonalSkillService
{
    /**
     * Display a listing of the resource.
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
     * Show the form for creating a new resource.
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
     * Store a newly created resource in storage.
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
     * Show the form for editing the specified resource.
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
     * Update the specified resource in storage.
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
     * Remove the specified resource from storage.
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
