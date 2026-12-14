<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\ReferralService;
use Illuminate\Http\Request;

final class ReferralController extends ApiController
{
    public function __construct(private readonly ReferralService $service) {}

    /**
     * Lists employee referrals for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees for a new employee referral.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Submits an employee referral for recruitment review.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads a referral and the employee choices required to edit it.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected employee referral.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected employee referral.
     */
    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    /**
     * Records that the referral reward has been paid.
     */
    public function markPaid(Request $request)
    {
        return $this->respond($this->service->markPaid($request));
    }

    /**
     * Serves the stored resume attached to a referral.
     */
    public function viewResume($resume)
    {
        return $this->respond($this->service->viewResume($resume));
    }
}
