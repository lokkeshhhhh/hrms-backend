<?php

namespace App\Services\Recruitment;

use App\Http\Requests\SkillRequest;
use App\Models\Department;
use App\Models\Skill;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class SkillService
{
    /**
     * Lists recruitment skills for the module overview.
     */
    public function index()
    {
        if (auth()->user()->cannot('skill.read')) {
            return ApiPayload::result('error', 'Unauthorised access.');
        }
        $skills = Skill::with('Department:id,name')->latest('updated_at')->get();
        $departments = Department::where('status', 1)->select('id', 'name')->get();
        $types = Skill::$types;

        return compact('skills', 'departments', 'types');
    }

    /**
     * Loads departments and skill types for a new recruitment skill.
     */
    public function create()
    {
        if (auth()->user()->cannot('skill.create')) {
            return ApiPayload::result('error', 'Unauthorised access.');
        }
        $departments = Department::where('status', 1)->select('id', 'name')->get();
        $types = Skill::$types;

        return compact('departments', 'types');
    }

    /**
     * Creates a recruitment skill from the submitted data.
     */
    public function store(SkillRequest $request)
    {
        try {
            abort_if(auth()->user()->cannot('skill.create'), 403, 'Unauthorized action.');
            $newSkills = [];
            foreach ($request->name as $value) {
                $skill = Skill::create(['department' => $request->department, 'name' => $value, 'sub_department' => $request->sub_department, 'type' => $request->type, 'status' => 1, 'is_verified' => null]);
                $skill->load(['Department:id,name', 'subDepartment:id,name']);
                array_push($newSkills, $skill);
            }

            return response()->json(['message' => 'Skill(s) added successfully', 'newSkills' => $newSkills]);
        } catch (\Throwable $th) {
            logger()->error('Skill creation error.', ['Throwable' => $th]);

            return response()->json(['message' => $th->getMessage()], throwableStatusCode($th));
        }
    }

    /**
     * Loads the recruitment skill for editing.
     */
    public function edit($id)
    {
        try {
            abort_if(auth()->user()->cannot('skill.update'), 403, 'Unauthorized access.');
            /** @var ?Skill */
            $skill = Skill::where('id', $id)->first();
            abort_if(is_null($skill), 404, 'Record not found.');
            $departments = Department::where('status', 1)->select('id', 'name')->get();
            $types = Skill::$types;

            return compact('skill', 'departments', 'types');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Saves changes to the selected recruitment skill.
     */
    public function update(SkillRequest $request, $id)
    {
        try {
            abort_if(auth()->user()->cannot('skill.update'), 403, 'Unauthorized action.');
            /** @var ?Skill */
            $skill = Skill::where('id', $id)->first();
            abort_if(is_null($skill), 404, 'Record not found.');
            $skill->name = $request->name;
            $skill->department = $request->department;
            $skill->sub_department = $request->sub_department;
            $skill->type = $request->type;
            if ($request->hasFile('image')) {
                $filename = $request->name;
                $imageUrl = storeMedia($request->file('image'), $filename, 'storage/images/skills/');
                $skill->image = $imageUrl;
            } else {
                $skill->image = $skill->image;
            }
            $skill->save();
            $skill->load(['Department:id,name', 'subDepartment:id,name']);

            return response()->json(['skill' => $skill, 'message' => 'Skill updated successfully.']);
        } catch (\Throwable $th) {
            logger()->error('Skill update error.', ['Throwable' => $th]);

            return response()->json(['message' => $th->getMessage()], throwableStatusCode($th));
        }
    }

    /**
     * Removes the selected recruitment skill.
     */
    public function destroy($id)
    {
        try {
            abort_if(auth()->user()->cannot('skill.delete'), 403, 'Unauthorized action.');
            /** @var ?Skill */
            $skill = Skill::where('id', $id)->first();
            abort_if(is_null($skill), 404, 'Record not found.');
            $skill->delete();

            return ApiPayload::result('message', 'Skill deleted successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Changes the status of the selected recruitment skill.
     */
    public function toggleStatus(Request $request)
    {
        try {
            abort_if(auth()->user()->cannot('skill.update'), 403, 'Unauthorized action.');
            /** @var ?Skill */
            $skill = Skill::where('id', $request->id)->first();
            abort_if(is_null($skill), 404, 'Record not found.');
            $skill->status = ! $skill->status;
            $skill->save();

            return response()->json(['message' => 'Status changed successfully.']);
        } catch (\Throwable $th) {
            logger()->error('Skill status toggle error.', ['Throwable' => $th]);

            return response()->json(['message' => $th->getMessage()], throwableStatusCode($th));
        }
    }

    /**
     * Marks the selected recruitment skill as verified.
     */
    public function verifySkill(Request $request)
    {
        try {
            abort_if(auth()->user()->cannot('skill.update'), 403, 'Unauthorized action.');
            /** @var ?Skill */
            $skill = Skill::where('id', $request->id)->first();
            abort_if(is_null($skill), 404, 'Record not found.');
            $skill->is_verified = true;
            $skill->save();

            return response()->json(['message' => 'Skill verified successfully.']);
        } catch (\Throwable $th) {
            logger()->error('Skill verification error.', ['Throwable' => $th]);

            return response()->json(['message' => $th->getMessage()], throwableStatusCode($th));
        }
    }

    /**
     * Returns details for the selected recruitment skill.
     */
    public function view(int $id)
    {
        return ['skill' => Skill::findOrFail($id)];
    }
}
