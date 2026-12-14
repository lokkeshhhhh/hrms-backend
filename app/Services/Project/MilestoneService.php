<?php

namespace App\Services\Project;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectManager;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MilestoneService
{
    /**
     * Returns milestones for projects available to the caller.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('milestone_read')) {
            if (auth()->user()->hasRole('admin')) {
                $milestones = Milestone::orderBy('end_date', 'asc')->get();
            } else {
                $projects = ProjectManager::where('manager_id', auth()->user()->id)->where('is_sub_manager', '0')->get()->pluck('project_id');
                $milestones = Milestone::whereIn('project_id', $projects)->orderBy('end_date', 'asc')->get();
            }

            return compact('milestones');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads available projects for a new project milestone.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('milestone_create')) {
            if (auth()->user()->hasRole('admin')) {
                $projects = Project::where('status', '1')->where('is_completed', '0')->orderBy('name', 'asc')->get();
            } else {
                $projects = [];
                $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                foreach ($projectManagers as $key => $projectManager) {
                    $project = Project::where('id', $projectManager->project_id)->where('is_completed', 0)->where('status', '1')->first();
                    if ($project) {
                        $projects[] = $project;
                    }
                }
                $projects = collect($projects)->sortBy('name');
            }

            return compact('projects');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a milestone for the selected project.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('milestone_create')) {
            $project = Project::where('id', $request->project_id)->first();
            if ($project) {
                if (Carbon::parse($project->deadline) >= Carbon::parse($request->end_date)) {
                    $milestone = new Milestone;
                    $milestone->start_date = $request->start_date;
                    $milestone->end_date = $request->end_date;
                    $milestone->key_deliverables = $request->key_deliverables;
                    $milestone->remarks = $request->remarks;
                    $milestone->project_id = $request->project_id;
                    $milestone->created_by = auth()->user()->id;
                    $milestone->order = $request->order;
                    if ($milestone->save()) {
                        return ApiPayload::result('message', 'Milestone Added Successfully.');
                    } else {
                        return ApiPayload::result('error', 'An error occurred. Please try again.');
                    }
                } else {
                    return ApiPayload::result('error', "Milestone deadline can't be greater then the project end date.Please check.");
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the selected milestone and the caller's project choices.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('milestone_update')) {
            if (auth()->user()->hasRole('admin')) {
                $projects = Project::where('status', '1')->where('is_completed', '0')->orderBy('name', 'asc')->get();
            } else {
                $projects = [];
                $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                foreach ($projectManagers as $key => $projectManager) {
                    $project = Project::where('id', $projectManager->project_id)->where('is_completed', 0)->where('status', '1')->first();
                    if ($project) {
                        $projects[] = $project;
                    }
                }
                $projects = collect($projects)->sortBy('name');
            }
            $milestone = Milestone::where('id', $id)->first();
            if ($milestone) {
                return compact('milestone', 'projects');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected project milestone.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('milestone_update')) {
            $milestone = Milestone::where('id', $id)->first();
            if ($milestone) {
                $project = Project::where('id', $request->project_id)->first();
                if ($project) {
                    if (Carbon::parse($project->deadline) >= Carbon::parse($request->end_date)) {
                        $milestone->start_date = $request->start_date;
                        $milestone->end_date = $request->end_date;
                        $milestone->key_deliverables = $request->key_deliverables;
                        $milestone->remarks = $request->remarks;
                        $milestone->project_id = $request->project_id;
                        $milestone->order = $request->order;
                        if ($milestone->update()) {
                            return ApiPayload::result('message', 'Milestone Updated Successfully.');
                        } else {
                            return ApiPayload::result('error', 'An error occurred. Please try again.');
                        }
                    } else {
                        return ApiPayload::result('error', "Milestone deadline can't be greater then the project end date.Please check.");
                    }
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
     * Removes the selected project milestone.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('milestone_delete')) {
            $milestone = Milestone::where('id', $id)->first();
            if ($milestone) {
                if (count($milestone->tasks) > 0) {
                    return ApiPayload::result('error', "This milestone is linked with tasks and can't be deleted. Please check and try again.");
                } elseif ($milestone->delete()) {
                    return ApiPayload::result('message', 'Milestone Deleted Successfully.');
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
     * Returns details for the selected project milestone.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('project_milestone_read')) {
            $milestone = Milestone::where('id', $id)->first();
            if ($milestone) {
                return compact('milestone');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected project milestone.
     */
    public function show(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_milestone_read')) {
            $milestone = Milestone::where('id', $request->id)->first();
            if ($milestone->status == 1) {
                $status = 'Completed';
            } elseif ($milestone->status == 2) {
                $status = 'Started';
            } else {
                $status = 'Pending';
            }
            $data = ['order' => $milestone->order, 'remarks' => $milestone->remarks, 'key_deliverables' => $milestone->key_deliverables, 'start_date' => Carbon::parse($milestone->start_date)->format('d-m-Y'), 'end_date' => Carbon::parse($milestone->end_date)->format('d-m-Y'), 'project_name' => $milestone->project->name, 'status' => $status];
            if ($milestone) {
                return response()->json(['data' => $data], 200);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the milestone status after checking its scheduled start date.
     */
    public function changeStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('milestone_change_status')) {
            $milestone = Milestone::where('id', $request->id)->first();
            if ($milestone) {
                if ($request->status == 2) {
                    if ($milestone->start_date <= Carbon::now()) {
                        $milestone->status = $request->status;
                    } else {
                        return response()->json(['error' => "Milestone can't be started now. As start date is in future.Please check and update."]);
                    }
                } else {
                    $milestone->status = $request->status;
                }
                if ($milestone->update()) {
                    return response()->json(['success' => 'Status Updated Successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns milestones matching the selected criteria and the caller's project scope.
     */
    public function filter(Request $request)
    {
        $filters = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $query = Milestone::query()->orderBy('end_date');
        if (! $request->user()->hasRole('admin')) {
            $projects = ProjectManager::where('manager_id', $request->user()->id)->where('is_sub_manager', 0)->select('project_id');
            $query->whereIn('project_id', $projects);
        }
        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (! empty($filters['start_date'])) {
            $query->whereDate('end_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $query->whereDate('end_date', '<=', $filters['end_date']);
        }

        return ['milestones' => $query->get()];
    }
}
