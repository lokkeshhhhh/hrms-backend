<?php

namespace App\Http\Controllers\Api\Employee;

use App\Enums\Permission;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Career\CareerChangeRequest;
use App\Http\Requests\Employee\Career\CareerListRequest;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Services\Employee\EmployeeCareerHistoryService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;

final class EmployeeCareerHistoryController extends ApiController
{
    public function __construct(private readonly EmployeeCareerHistoryService $service) {}

    /**
     * Pages career changes for employee history, with optional employee and self-service scoping.
     */
    public function index(CareerListRequest $request)
    {
        $actor = $request->user();
        $canViewAll = $actor->can(Permission::EmployeeCareerViewAll->value);
        $scope = $request->validated('scope', $canViewAll ? 'all' : 'mine');
        abort_if($scope === 'all' && ! $canViewAll, 403);

        return ApiPayload::paginated($this->service->index(
            $actor,
            $scope === 'mine',
            $request->validated('employee_id'),
            ApiPagination::fromRequest($request),
        ), ['scope' => $scope]);
    }

    /**
     * Records a career change and applies the resulting employee assignment or compensation changes in the same transaction.
     */
    public function store(CareerChangeRequest $request)
    {
        return $this->respond($this->service->store($request->validated(), $request->user()));
    }

    /**
     * Loads a career change with the organization choices needed for the history screen.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Updates an existing career change and reconciles its effect on employee details and salary history.
     */
    public function edit(CareerChangeRequest $request, $id)
    {
        return $this->respond($this->service->edit($request->validated(), $request->user(), $id));
    }

    /**
     * Sends the employee a notice about the recorded career change.
     */
    public function mail(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->mail($request->validated('id')));
    }

    /**
     * Revokes an eligible career change and restores the affected employment and salary details from history.
     */
    public function revokeCareer(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->revokeCareer($request->validated('id')));
    }
}
