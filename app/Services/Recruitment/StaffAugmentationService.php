<?php

namespace App\Services\Recruitment;

use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\IndustryType;
use App\Models\InterpersonalSkill;
use App\Models\Skill;
use App\Models\StaffAugmentation;
use App\Models\StaffAugmentationProject;
use App\Models\StaffAugmentationSkill;
use App\Support\ApiPayload;
use App\Support\LegacyImage as Image;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use PDF;

class StaffAugmentationService
{
    /**
     * Lists staff augmentation profiles for the module overview.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('staff_read')) {
            $staffs = StaffAugmentation::all();

            return compact('staffs');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads departments, designations, skills, industries, and phone codes for a new staff augmentation profile.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('staff_create')) {
            $departments = Department::where('status', '1')->orderBy('name', 'asc')->get();
            $designations = Designation::where('status', '1')->orderBy('name', 'asc')->get();
            $interpersonalSkills = InterpersonalSkill::where('status', '1')->get();
            $skills = Skill::where('status', '1')->orderBy('name', 'asc')->get();
            $countries = Country::orderBy('name', 'asc')->get();
            $phoneCodes = Country::where('phonecode', '!=', null)->select('phonecode')->orderBy('phonecode', 'asc')->distinct()->pluck('phonecode')->toArray();
            $industries = IndustryType::orderBy('name', 'asc')->get();

            return compact('departments', 'interpersonalSkills', 'industries', 'phoneCodes', 'countries', 'designations', 'skills');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a staff augmentation profile with its project and skill details.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('staff_create')) {
            $staff = new StaffAugmentation;
            $staff->name = $request->name;
            $staff->email = $request->email;
            $staff->country_code = $request->country_code;
            $staff->phone = $request->phone;
            $staff->linkedin = $request->linkedin;
            $staff->department_id = $request->department_id;
            $staff->designation_id = $request->designation_id;
            $staff->industries = implode(', ', $request->industries);
            $staff->profile_summary = $request->profile_summary;
            $staff->total_experience = $request->total_experience;
            $staff->relevant_experience = $request->relevant_experience;
            $staff->address_line1 = $request->address_line1;
            $staff->address_line2 = $request->address_line2;
            $staff->address_line3 = $request->address_line3;
            $staff->city = $request->city;
            $staff->state = $request->state;
            $staff->country = $request->country;
            $staff->staff_id = $this->assignStaffId(substr($staff->Department->name, 0, 2), substr($staff->Designation->name, 0, 2), substr($request->country, 0, 1), substr($request->name, 0, 1));
            $staff->interpersonal_skills = implode(', ', $request->interpersonal_skills);
            if (! empty($request->hasFile('image'))) {
                $filename = $request->name;
                $imageUrl = $this->storeMedia($request->file('image'), $filename);
                if ($imageUrl) {
                    $staff->image = $imageUrl;
                }
            }
            if ($staff->save()) {
                foreach ($request->items['item'] as $key => $item) {
                    $staffAugmentationProject = new StaffAugmentationProject(['staff_id' => $staff->id, 'name' => $request->items['name'][$key], 'duration' => $request->items['duration'][$key], 'role' => $request->items['role'][$key], 'responsibility' => $request->items['responsibility'][$key]]);
                    $staffAugmentationProject->save();
                }
                foreach ($request->skills as $skill) {
                    $staffAugmentationSkill = new StaffAugmentationSkill(['staff_id' => $staff->id, 'skill_id' => $skill]);
                    $staffAugmentationSkill->save();
                }

                return ApiPayload::result('message', 'Staff added successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the staff profile with its project history and skills.
     *
     * @param  StaffAugmentation  $staffAugmentation
     * @return Response
     */
    public function show($id)
    {
        if (auth()->user()->hasPermissionTo('staff_read')) {
            $staff = StaffAugmentation::where('staff_id', $id)->first();
            if ($staff) {
                $projects = StaffAugmentationProject::where('staff_id', $staff->id)->get();
                $skills = StaffAugmentationSkill::where('staff_id', $staff->id)->get();

                return compact('staff', 'projects', 'skills');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the staff profile, existing skill and project records, and profile form options.
     *
     * @param  StaffAugmentation  $staffAugmentation
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('staff_update')) {
            $staff = StaffAugmentation::where('staff_id', $id)->first();
            if ($staff) {
                $departments = Department::where('status', '1')->orderBy('name', 'asc')->get();
                $designations = Designation::where('status', '1')->orderBy('name', 'asc')->get();
                $interpersonalSkills = InterpersonalSkill::where('status', '1')->get();
                $skills = Skill::where('status', '1')->orderBy('name', 'asc')->get();
                $countries = Country::orderBy('name', 'asc')->get();
                $phoneCodes = Country::where('phonecode', '!=', null)->select('phonecode')->orderBy('phonecode', 'asc')->distinct()->pluck('phonecode')->toArray();
                $industries = IndustryType::orderBy('name', 'asc')->get();
                $projects = StaffAugmentationProject::where('staff_id', $staff->id)->get();
                $staffSkills = StaffAugmentationSkill::where('staff_id', $staff->id)->get();

                return compact('departments', 'interpersonalSkills', 'industries', 'phoneCodes', 'countries', 'designations', 'skills', 'staff', 'projects', 'staffSkills');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the profile, project history, and skills.
     *
     * @param  StaffAugmentation  $staffAugmentation
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('staff_update')) {
            $staff = StaffAugmentation::where('id', $id)->first();
            if ($staff) {
                $staff->name = $request->name;
                $staff->email = $request->email;
                $staff->country_code = $request->country_code;
                $staff->phone = $request->phone;
                $staff->linkedin = $request->linkedin;
                $staff->department_id = $request->department_id;
                $staff->designation_id = $request->designation_id;
                $staff->industries = implode(', ', $request->industries);
                $staff->profile_summary = $request->profile_summary;
                $staff->total_experience = $request->total_experience;
                $staff->relevant_experience = $request->relevant_experience;
                $staff->address_line1 = $request->address_line1;
                $staff->address_line2 = $request->address_line2;
                $staff->address_line3 = $request->address_line3;
                $staff->city = $request->city;
                $staff->state = $request->state;
                $staff->country = $request->country;
                $staff->interpersonal_skills = implode(', ', $request->interpersonal_skills);
                if (! empty($request->hasFile('image'))) {
                    $filename = $request->name;
                    $imageUrl = $this->storeMedia($request->file('image'), $filename);
                    if ($imageUrl) {
                        $staff->image = $imageUrl;
                    }
                }
                if ($staff->update()) {
                    StaffAugmentationProject::where('staff_id', $staff->id)->delete();
                    StaffAugmentationSkill::where('staff_id', $staff->id)->delete();
                    foreach ($request->items['item'] as $key => $item) {
                        $staffAugmentationProject = new StaffAugmentationProject(['staff_id' => $staff->id, 'name' => $request->items['name'][$key], 'duration' => $request->items['duration'][$key], 'role' => $request->items['role'][$key], 'responsibility' => $request->items['responsibility'][$key]]);
                        $staffAugmentationProject->save();
                    }
                    foreach ($request->skills as $skill) {
                        $staffAugmentationSkill = new StaffAugmentationSkill(['staff_id' => $staff->id, 'skill_id' => $skill]);
                        $staffAugmentationSkill->save();
                    }

                    return ApiPayload::result('message', 'Staff updated successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Stores the uploaded image for a staff augmentation profile.
     */
    public function storeMedia($file, $filename)
    {
        if (! empty($file)) {
            $savelocation = 'storage/images/staff/';
            if (! file_exists($savelocation)) {
                mkdir($savelocation, 0755, true);
            }
            $imagename = Str::slug($filename).rand(1, 999).'.'.$file->getClientOriginalExtension();
            Image::make($file->getRealPath())->save($savelocation.$imagename);

            return $imagename;
        }
    }

    /**
     * Generates the staff identifier used by the augmentation profile.
     */
    public function assignStaffId($department, $designation, $country, $name)
    {
        $staffId = strtoupper($department).strtoupper($designation).strtoupper($country).strtoupper($name).rand(1, 999);

        return $staffId;
    }

    /**
     * Renders the staff profile with its project history and skills for printing.
     */
    public function print($id)
    {
        $staff = StaffAugmentation::where('staff_id', $id)->first();
        if ($staff) {
            $projects = StaffAugmentationProject::where('staff_id', $staff->id)->get();
            $staffSkills = StaffAugmentationSkill::where('staff_id', $staff->id)->with('Skill')->get();
            $skills = collect($staffSkills)->groupBy('Skill.department');

            return compact('staff', 'projects', 'skills');
            // $pdf = PDF::loadView('backend.staffAugmentation.pdf', compact('staff', 'projects', 'skills'));
            // return $pdf->stream('backend.salary.pdf');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }
}
