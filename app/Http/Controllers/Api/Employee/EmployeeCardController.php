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

    public function template(): JsonResponse
    {
        return ApiPayload::send($this->cards->template());
    }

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

    public function logo(Request $request): JsonResponse
    {
        $data = $request->validate(['logo' => 'required|image|mimes:png,jpeg,webp|max:2048|dimensions:max_width=1600,max_height=1600']);
        $file = $this->files->upload($data['logo'], 'branding/id-cards', $request->user()->id);

        return ApiPayload::send(['id' => $file->uuid], code: 201);
    }

    public function preview(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->cards->preview($employee));
    }

    public function ownPreview(Request $request): JsonResponse
    {
        return $this->preview($request->user()->employee()->firstOrFail());
    }

    public function pdf(Employee $employee): Response
    {
        return $this->cards->pdf($employee);
    }

    public function ownPdf(Request $request): Response
    {
        return $this->pdf($request->user()->employee()->firstOrFail());
    }

    public function verify(Employee $employee): JsonResponse
    {
        return ApiPayload::send($this->cards->verify($employee));
    }

    public function photo(Employee $employee): Response
    {
        return $this->photos->download($employee);
    }

    public function ownPhoto(Request $request): Response
    {
        return $this->photo($request->user()->employee()->firstOrFail());
    }
}
