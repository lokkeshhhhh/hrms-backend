<?php

namespace App\Http\Controllers\Api\Hr;

use App\Actions\DeleteOrganizationRecord;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Organization\HeadquarterRequest;
use App\Models\Headquarter;
use App\Services\Hr\HeadquarterService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class HeadquarterController extends ApiController
{
    public function __construct(private readonly HeadquarterService $service) {}

    public function index(Request $request)
    {
        return ApiPayload::paginated($this->service->index(ApiPagination::fromRequest($request)));
    }

    public function create()
    {
        return ApiPayload::send($this->service->create());
    }

    public function store(HeadquarterRequest $request)
    {
        return ApiPayload::send(['headquarter' => $this->service->store($request->validated())], 'Headquarters added successfully.', 201);
    }

    public function view(Headquarter $headquarter)
    {
        return ApiPayload::send(['headquarter' => $headquarter]);
    }

    public function edit(Headquarter $headquarter)
    {
        return ApiPayload::send($this->service->edit($headquarter));
    }

    public function update(HeadquarterRequest $request, Headquarter $headquarter)
    {
        return ApiPayload::send(['headquarter' => $this->service->update($headquarter, $request->validated())], 'Headquarters updated successfully.');
    }

    public function destroy(Request $request, DeleteOrganizationRecord $delete)
    {
        $data = $request->validate(['delete_hq_id' => 'required|integer|min:1']);
        $delete(Headquarter::findOrFail($data['delete_hq_id']));

        return ApiPayload::send(message: 'Headquarters deleted successfully.');
    }

    public function fetchFilledEmployees(Request $request)
    {
        $data = $request->validate(['hqId' => 'required|integer|min:1']);
        $headquarter = Headquarter::findOrFail($data['hqId']);

        return ApiPayload::paginated($this->service->fetchFilledEmployees($headquarter, ApiPagination::fromRequest($request)), [
            'headquarter' => $headquarter->name,
        ]);
    }
}
