<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\NoticeService;
use Illuminate\Http\Request;

final class NoticeController extends ApiController
{
    public function __construct(private readonly NoticeService $service) {}

    /**
     * Lists notices for administration with role, department, and notice-type filters.
     */
    public function index(?string $type = null)
    {
        return $this->respond($this->service->index($type));
    }

    /**
     * Loads roles and departments for a new notice.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a notice with the selected audience and publication settings.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the notice, selected audience, and available department and role choices.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the notice and the audience selected to receive it.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected notice.
     */
    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    /**
     * Returns the notices visible in the employee-facing view.
     */
    public function view()
    {
        return $this->respond($this->service->view());
    }

    /**
     * Changes the status of the selected notice.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Sends the published notice to the selected audience.
     */
    public function sendNotice(Request $request)
    {
        return $this->respond($this->service->sendNotice($request));
    }

    /**
     * Publishes the selected notice again.
     */
    public function republish(Request $request)
    {
        return $this->respond($this->service->republish($request));
    }

    /**
     * Updates whether the notice appears as pinned.
     */
    public function changePinStatus(Request $request)
    {
        return $this->respond($this->service->changePinStatus($request));
    }

    /**
     * Updates whether the notice requires employee acknowledgment.
     */
    public function toggleConsent(Request $request)
    {
        return $this->respond($this->service->toggleConsent($request));
    }

    /**
     * Lists the acknowledgments recorded for the selected notice.
     */
    public function getConsents($id)
    {
        return $this->respond($this->service->getConsents($id));
    }
}
