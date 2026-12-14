<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\WorkflowInstance;
use App\Models\WorkflowStepInstance;
use App\Models\WorkflowVersion;
use App\Services\Workflow\WorkflowDefinition;
use App\Services\Workflow\WorkflowExecution;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WorkflowController extends Controller
{
    public function __construct(private readonly WorkflowDefinition $definitions, private readonly WorkflowExecution $execution) {}

    /**
     * Pages employee workflows with their published versions.
     */
    public function index(Request $request): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);

        return ApiPayload::paginated(Workflow::orderBy('id')->with('publishedVersion')->paginate($page->perPage, page: $page->page));
    }

    /**
     * Returns the selected workflow and its published version.
     */
    public function show(Workflow $workflow): JsonResponse
    {
        return ApiPayload::send($workflow->load('publishedVersion'));
    }

    /**
     * Provides starter definitions for common onboarding, probation, and separation workflows.
     */
    public function options(): JsonResponse
    {
        return ApiPayload::send([
            'triggers' => WorkflowDefinition::TRIGGERS, 'conditions' => WorkflowDefinition::CONDITIONS,
            'actions' => array_keys(WorkflowDefinition::AUTOMATIC), 'human_tasks' => array_keys(WorkflowDefinition::HUMAN),
            'control_steps' => WorkflowDefinition::CONTROL, 'templates' => $this->definitions->templates(),
        ]);
    }

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function validateDefinition(Request $request): JsonResponse
    {
        $data = $request->validate(['definition' => 'required|array:trigger,conditions,steps']);

        return ApiPayload::send($this->definitions->validate($data['definition'], $request->user()));
    }

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'definition' => 'required|array:trigger,conditions,steps']);
        $workflow = new Workflow;
        $draft = $this->definitions->validate($data['definition'], $request->user());
        $workflow->forceFill(['name' => $data['name'], 'draft' => $draft, 'created_by' => $request->user()->id, 'enabled' => false])->save();
        $this->audit($workflow, $request, 'created');

        return ApiPayload::send($workflow, code: 201);
    }

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function saveDraft(Request $request, Workflow $workflow): JsonResponse
    {
        $data = $request->validate(['name' => 'sometimes|required|string|max:150', 'definition' => 'required|array:trigger,conditions,steps']);
        $draft = $this->definitions->validate($data['definition'], $request->user());
        $workflow->forceFill(['name' => $data['name'] ?? $workflow->name, 'draft' => $draft])->save();
        $this->audit($workflow, $request, 'draft_updated');

        return ApiPayload::send($workflow);
    }

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function publish(Request $request, Workflow $workflow): JsonResponse
    {
        $version = DB::transaction(function () use ($request, $workflow) {
            $workflow = Workflow::query()->lockForUpdate()->findOrFail($workflow->id);
            $definition = $this->definitions->validate($workflow->draft, $request->user());
            $version = new WorkflowVersion;
            $version->forceFill([
                'workflow_id' => $workflow->id, 'version' => 1 + $workflow->versions()->max('version'),
                'trigger' => $definition['trigger'], 'definition' => $definition, 'published_by' => $request->user()->id,
            ])->save();
            $workflow->forceFill(['published_version_id' => $version->id])->save();
            $this->audit($workflow, $request, 'published');

            return $version;
        });

        return ApiPayload::send($version, code: 201);
    }

    /**
     * Validates the trigger, steps, dependencies, permissions, and conditions before a workflow is saved or published.
     */
    public function toggle(Request $request, Workflow $workflow): JsonResponse
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        DB::transaction(function () use ($request, $workflow, $data) {
            $workflow = Workflow::query()->lockForUpdate()->findOrFail($workflow->id);
            if ($data['enabled']) {
                abort_unless($workflow->publishedVersion !== null, 422, 'Publish a workflow version before enabling it.');
                $this->definitions->validate($workflow->publishedVersion->definition, $request->user());
            }
            $workflow->forceFill(['enabled' => (bool) $data['enabled']])->save();
            $this->audit($workflow, $request, $data['enabled'] ? 'enabled' : 'disabled');
        });

        return ApiPayload::send(message: 'Workflow availability updated.');
    }

    /**
     * Disables and removes the workflow under a transaction lock, then logs the removal.
     */
    public function destroy(Request $request, Workflow $workflow): JsonResponse
    {
        DB::transaction(function () use ($request, $workflow) {
            $workflow = Workflow::query()->lockForUpdate()->findOrFail($workflow->id);
            $workflow->forceFill(['enabled' => false])->save();
            $workflow->delete();
            $this->audit($workflow, $request, 'archived');
        });

        return ApiPayload::send(message: 'Workflow archived.');
    }

    /**
     * Returns the workflow's versions from newest to oldest.
     */
    public function versions(Request $request, Workflow $workflow): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);

        return ApiPayload::paginated($workflow->versions()->orderByDesc('version')->paginate($page->perPage, page: $page->page));
    }

    /**
     * Pages workflow executions and optionally limits them to the requested status.
     */
    public function executions(Request $request): JsonResponse
    {
        $page = ApiPagination::fromRequest($request);
        $data = $request->validate(['status' => 'sometimes|in:queued,waiting,failed,completed,rejected,cancelled']);

        return ApiPayload::paginated(WorkflowInstance::with(['version:id,uuid,version', 'employee:id,uuid'])
            ->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))
            ->latest('id')->paginate($page->perPage, page: $page->page));
    }

    /**
     * Lists workflow review tasks the signed-in user has permission to handle.
     */
    public function tasks(Request $request): JsonResponse
    {
        $actor = $request->user();
        $page = ApiPagination::fromRequest($request);
        $types = collect(WorkflowDefinition::HUMAN)->filter(fn ($permission) => $permission !== null && $actor->can($permission->value))->keys()->all();
        $tasks = WorkflowStepInstance::query()->from('workflow_step_instances as steps')
            ->join('workflow_instances as instances', 'instances.id', '=', 'steps.workflow_instance_id')
            ->join('workflow_versions as versions', 'versions.id', '=', 'instances.workflow_version_id')
            ->join('employees', 'employees.id', '=', 'instances.employee_id')
            ->whereNull('employees.deleted_at')->where('instances.status', 'waiting')->where('steps.status', 'waiting')
            ->where(fn ($query) => $query->whereNull('employees.user_id')->orWhere('employees.user_id', '!=', $actor->id))
            ->whereRaw(<<<'SQL'
                EXISTS (
                    SELECT 1 FROM jsonb_array_elements(versions.definition->'steps') AS step
                    WHERE step->>'key' = steps.step_key
                    AND ((step->>'type') IN (SELECT jsonb_array_elements_text(?::jsonb))
                         OR (step->>'type' = 'request_manager_approval' AND employees.reporting_manager_id = ?))
                )
                SQL, [json_encode($types, JSON_THROW_ON_ERROR), $actor->id])
            ->select(['steps.uuid', 'steps.step_key', 'steps.started_at', 'instances.uuid as instance', 'employees.uuid as employee'])
            ->orderBy('steps.id')->paginate($page->perPage, page: $page->page);

        return ApiPayload::paginated($tasks);
    }

    /**
     * Returns an execution with its workflow version, steps, and employee identifier.
     */
    public function execution(WorkflowInstance $workflowInstance): JsonResponse
    {
        return ApiPayload::send($workflowInstance->load(['version', 'steps', 'employee:id,uuid']));
    }

    /**
     * Records a permitted human decision and queues the execution to continue or follow its rejection branch.
     */
    public function resolve(Request $request, WorkflowInstance $workflowInstance, WorkflowStepInstance $workflowStepInstance): JsonResponse
    {
        $data = $request->validate(['approved' => 'required|boolean', 'reason' => 'required|string|max:500']);
        $this->execution->resolve($workflowInstance, $workflowStepInstance, $request->user(), (bool) $data['approved'], $data['reason']);

        return ApiPayload::send(message: 'Workflow task resolved.');
    }

    /**
     * Applies an operator's retry, resume, or cancellation command to a workflow execution.
     */
    public function control(Request $request, WorkflowInstance $workflowInstance): JsonResponse
    {
        $data = $request->validate(['operation' => 'required|in:retry,resume,cancel']);
        $this->execution->control($workflowInstance, $request->user(), $data['operation']);

        return ApiPayload::send(message: 'Workflow execution updated.');
    }

    /**
     * Records a workflow administration event against the acting user and workflow.
     */
    private function audit(Workflow $workflow, Request $request, string $event): void
    {
        activity('workflow')->performedOn($workflow)->causedBy($request->user())->event($event)->log('Employee workflow '.$event);
    }
}
