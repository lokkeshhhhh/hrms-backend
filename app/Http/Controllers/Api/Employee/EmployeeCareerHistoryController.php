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

    public function store(CareerChangeRequest $request)
    {
        return $this->respond($this->service->store($request->validated(), $request->user()));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit(CareerChangeRequest $request, $id)
    {
        return $this->respond($this->service->edit($request->validated(), $request->user(), $id));
    }

    public function mail(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->mail($request->validated('id')));
    }

    public function revokeCareer(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->revokeCareer($request->validated('id')));
    }
}
