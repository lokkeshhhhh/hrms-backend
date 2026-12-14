<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Employee\EmployeeCardService;
use App\Services\Employee\EmployeePhotoService;
use App\Services\Employee\EmployeePolicySettings;
use App\Services\Storage\ManagedFileService;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

final class EmployeeCardController extends Controller
{
    public function __construct(
        private readonly EmployeeCardService $cards,
        private readonly EmployeePolicySettings $settings,
        private readonly ManagedFileService $files,
        private readonly EmployeePhotoService $photos,
    ) {}

    /**
     * Loads the organization's ID card layout, branding, and QR verification settings.
     */
    public function template(): JsonResponse
    {
        return ApiPayload::send($this->cards->template());
    }

    /**
     * Saves a policy under a PostgreSQL transaction lock and logs the previous and updated values.
     */
    public function configure(Request $request): JsonResponse
    {
        $data = $request->validate([
            'organization_name' => 'required|string|max:65',
            'logo' => ['present', 'nullable', 'uuid', Rule::exists('managed_files', 'uuid')
                ->where(fn ($query) => $query->where('path', 'like', 'branding/id-cards/%')->where('availability', 'available'))],
            'orientation' => 'required|in:portrait,landscape',
            'template' => 'required|in:classic,compact',
            'primary_color' => 'required|regex:/^#[0-9a-f]{6}$/iD',
            'secondary_color' => 'required|regex:/^#[0-9a-f]{6}$/iD',
            'front_fields' => 'required|array|list|min:1|max:5',
            'back_fields' => 'present|array|list|max:5',
            'front_fields.*' => ['required', 'distinct', Rule::in(EmployeeCardService::FIELDS)],
            'back_fields.*' => ['required', 'distinct', Rule::in(EmployeeCardService::FIELDS)],
            'qr_verification' => 'required|boolean',
        ]);
        $this->settings->put('id_card', $data, $request->user());

        return $this->template();
    }

    /**
     * Writes a private file to the active storage connection and registers its checksum and metadata.
     */
    public function logo(Request $request): JsonResponse
    {
        $data = $request->validate(['logo' => 'required|image|mimes:png,jpeg,webp|max:2048|dimensions:max_width=1600,max_height=1600']);
        $file = $this->files->upload($data['logo'], 'branding/id-cards', $request->user()->id);

        return ApiPayload::send(['id' => $file->uuid], code: 201);
    }

    /**
     * Assembles the configured card fields, branding, and signed verification URL for an eligible employee.
     */
    public function preview(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->cards->preview($employee));
    }

    /**
     * Returns the configured ID card preview for the signed-in employee.
     */
    public function ownPreview(Request $request): JsonResponse
    {
        return $this->preview($request->user()->employee()->firstOrFail());
    }

    /**
     * Renders the employee ID card PDF and adds a QR code when verification is enabled.
     */
    public function pdf(Employee $employee): Response
    {
        return $this->cards->pdf($employee);
    }

    /**
     * Downloads the signed-in employee's ID card PDF.
     */
    public function ownPdf(Request $request): Response
    {
        return $this->pdf($request->user()->employee()->firstOrFail());
    }

    /**
     * Returns current card validity and the organization name for a valid card without serializing the employee profile.
     */
    public function verify(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->cards->verify($employee));
    }

    /**
     * Streams the employee's managed photo or falls back to the legacy profile image file.
     */
    public function photo(Employee $employee): Response
    {
        return $this->photos->download($employee);
    }

    /**
     * Serves the signed-in employee's ID card photo.
     */
    public function ownPhoto(Request $request): Response
    {
        return $this->photo($request->user()->employee()->firstOrFail());
    }
}
