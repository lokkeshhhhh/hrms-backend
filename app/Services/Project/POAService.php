<?php

namespace App\Services\Project;

use App\Jobs\SendPOAReport;
use App\Models\POA;
use App\Models\POAItem;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class POAService
{
    /**
     * Lists plans of action available to the current user.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('poa_read_all')) {
            $reports = POA::where('week', null)->orderBy('created_at', 'desc')->get();
        } elseif (auth()->user()->hasPermissionTo('poa_read')) {
            $reports = POA::where('user_id', auth()->user()->id)->where('week', null)->orderBy('created_at', 'desc')->get();
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }

        return compact('reports');
    }

    /**
     * Loads projects available to the caller for a new plan-of-action report.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('poa_create')) {
            $projects = [];
            $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
            foreach ($projectManagers as $key => $projectManager) {
                $projects[$key] = Project::where('id', $projectManager->project_id)->where('status', '1')->where('is_completed', '0')->first();
            }
            $projects = collect($projects)->sortBy('name');

            return compact('projects');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a plan-of-action report and its items.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('poa_create')) {
            $poa = POA::whereDate('created_at', Carbon::now())->where('project_id', $request->project_id)->first();
            if ($poa) {
                return ApiPayload::result('error', 'Daily POA of this project already exists. Please check and try again.');
            } else {
                $latestPOA = POA::where('project_id', $request->project_id)->with('InProgressItem')->latest()->first();
                if ($latestPOA) {
                    if (count($latestPOA->InProgressItem) > 0) {
                        return ApiPayload::result('error', 'Daily POA of this project with some un-updated items are pending. Please update and try adding POA.');
                    }
                }
                $poa = new POA;
                $poa->project_id = $request->project_id;
                $poa->user_id = auth()->user()->id;
                $poa->description = $request->description;
                if ($poa->save()) {
                    return ApiPayload::result('message', 'Daily POA created successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the selected plan of action and its agenda items.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('poa_update')) {
            $poa = POA::where('id', $id)->with('POAItems')->first();
            if ($poa) {
                // $poaItems = POAItem::where('poa_id', $poa->id)->get();
                return compact('poa');
            } else {
                return ApiPayload::result('error', 'POA does not exist. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    /**
     * Saves changes to the plan-of-action report and its items.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('poa_update')) {
            $poa = POA::where('id', $id)->first();
            if ($poa) {
                $poa->description = $request->description;
                if ($poa->update()) {
                    if ($request->poa_item_id) {
                        foreach ($request->poa_item_id as $key => $poaId) {
                            $poaItem = POAItem::where('id', $poaId)->first();
                            $poaItem->status = $request->poa_item_status[$key];
                            $poaItem->update();
                        }
                    }

                    return ApiPayload::result('message', 'Daily POA updated successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected plan-of-action report.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('poa_read')) {
            $poa = POA::where('id', $id)->first();
            if ($poa) {
                $date = Carbon::parse($poa->created_at)->format('d M Y');
                $project = $poa->project->name;

                return response()->json(['date' => $date, 'project' => $project, 'poa' => $poa], 200);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Removes a plan of action and its associated items.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('poa_delete')) {
            $poa = POA::where('id', $id)->first();
            if ($poa) {
                POAItem::where('poa_id', $poa->id)->delete();
                if ($poa->delete()) {
                    return ApiPayload::result('message', 'Daily POA deleted successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists weekly plans of action available to the signed-in user.
     */
    public function weeklyIndex()
    {
        if (auth()->user()->hasPermissionTo('poa_read_all')) {
            $reports = POA::where('week', '!=', null)->orderBy('created_at', 'desc')->get();
        } elseif (auth()->user()->hasPermissionTo('poa_read')) {
            $reports = POA::where('user_id', auth()->user()->id)->where('week', '!=', null)->orderBy('created_at', 'desc')->get();
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }

        return compact('reports');
    }

    /**
     * Returns eligible week ranges for a new weekly plan of action.
     */
    public function weeklyCreate()
    {
        if (auth()->user()->hasPermissionTo('poa_create')) {
            $projects = [];
            $weekStartDates = [];
            $weekEndDates = [];
            for ($i = 0; $i < 5; $i++) {
                $now = Carbon::now()->subWeek($i);
                $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
                $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
            }

            return compact('weekStartDates', 'weekEndDates');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves a new weekly plan of action.
     */
    public function weeklyStore(Request $request)
    {
        if (auth()->user()->hasPermissionTo('poa_create')) {
            $poa = new POA;
            $poa->user_id = auth()->user()->id;
            $poa->week = $request->week;
            $poa->description = $request->description;
            if ($poa->save()) {
                return ApiPayload::result('message', 'Weekly POA created successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads a weekly plan of action and the available week ranges for editing.
     */
    public function weeklyEdit($id)
    {
        if (auth()->user()->hasPermissionTo('poa_update')) {
            $poa = POA::where('id', $id)->first();
            $weekStartDates = [];
            $weekEndDates = [];
            for ($i = 0; $i < 5; $i++) {
                $now = Carbon::now()->subWeek($i);
                $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
                $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
            }
            if ($poa) {
                return compact('poa', 'weekStartDates', 'weekEndDates');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again');
        }
    }

    /**
     * Saves changes to the selected weekly plan of action.
     */
    public function weeklyUpdate(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('poa_update')) {
            $poa = POA::where('id', $id)->first();
            if ($poa) {
                $poa->description = $request->description;
                if ($poa->update()) {
                    return ApiPayload::result('message', 'Weekly POA updated successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the report date and content for the selected weekly plan of action.
     */
    public function weeklyView($id)
    {
        if (auth()->user()->hasPermissionTo('poa_read')) {
            $poa = POA::where('id', $id)->first();
            if ($poa) {
                $date = Carbon::parse($poa->created_at)->format('d M Y');
                $week = $poa->week;

                return response()->json(['date' => $date, 'week' => $week, 'poa' => $poa], 200);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Deletes the selected weekly plan of action when the caller has access.
     */
    public function weeklyDestroy($id)
    {
        if (auth()->user()->hasPermissionTo('poa_delete')) {
            $poa = POA::where('id', $id)->first();
            if ($poa->delete()) {
                return ApiPayload::result('message', 'Weekly POA deleted successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists employees assigned to the selected project.
     */
    public function fetchMembers(Request $request)
    {
        $members = ProjectEmployee::where('project_id', $request->id)->with('employee')->get();

        return response()->json(['members' => $members], 200);
    }

    /**
     * Queues delivery of the selected plan-of-action report.
     */
    public function mailReport(Request $request)
    {
        $poaReport = POA::where('id', $request->id)->first();
        if ($poaReport) {
            // send all mail in the queue.
            $job = (new SendPOAReport($poaReport))->delay(now());
            // return response()->json([$poaReport]);
            dispatch($job);

            return response()->json(['success' => 'Mail sent successfully']);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    /**
     * Adds an agenda item to the signed-in user's plan of action for the project and date.
     */
    public function addToAgenda(Request $request)
    {
        $poa = POA::where('project_id', $request->project_id)->where('user_id', auth()->user()->id)->whereDate('created_at', Carbon::now())->with('InProgressItem')->first();
        if ($poa) {
            $poaId = $poa->id;
        } else {
            $latestPOA = POA::where('project_id', $request->project_id)->where('user_id', auth()->user()->id)->with('InProgressItem')->latest()->first();
            if ($latestPOA) {
                if (count($latestPOA->InProgressItem) > 0) {
                    return response()->json(['error' => 'Daily POA of this project with some un-updated items are pending. Please update and try adding POA.']);
                }
            }
            $poa = new POA;
            $poa->project_id = $request->project_id;
            $poa->user_id = auth()->user()->id;
            $poa->description = '<p><br>Pendencies for the project?<br></p><table class="table table-bordered"><tbody><tr><td>Member</td><td>Domain</td><td>Specifics</td><td>Priority</td></tr><tr><td></td><td><br></td><td><br></td><td><br></td></tr></tbody></table><p><br></p>';
            $poa->save();
            $poaId = $poa->id;
        }
        $existingItem = POAItem::where('poa_id', $poaId)->where('sub_task_id', $request->sub_task_id)->first();
        if ($existingItem) {
            return response()->json(['error' => "Task already exists in today's agenda successfully."]);
        } else {
            $poaItem = new POAItem;
            $poaItem->poa_id = $poaId;
            $poaItem->sub_task_id = $request->sub_task_id;
            $poaItem->allocated_hours = $request->allocated_hours;
            $poaItem->complete_today = $request->complete_today ?? '0';
            $poaItem->remarks = $request->remarks;
            $poaItem->status = 0;
            if ($poaItem->save()) {
                return response()->json(['success' => 'Task added to agenda successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        }
    }
}
