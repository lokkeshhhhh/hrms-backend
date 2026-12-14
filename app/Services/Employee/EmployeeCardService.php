<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Models\ManagedFile;
use App\Services\Storage\ManagedFileService;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

final class EmployeeCardService
{
    public const FIELDS = ['photo', 'name', 'employee_code', 'department', 'designation', 'office', 'joining_date'];

    public const DEFAULTS = [
        'organization_name' => null,
        'logo' => null,
        'orientation' => 'landscape',
        'template' => 'classic',
        'primary_color' => '#12213D',
        'secondary_color' => '#E9EFF8',
        'front_fields' => ['photo', 'name', 'employee_code', 'designation'],
        'back_fields' => ['department', 'office', 'joining_date'],
        'qr_verification' => false,
    ];

    public function __construct(
        private readonly EmployeePolicySettings $settings,
        private readonly ManagedFileService $files,
    ) {}

    /**
     * Loads the organization's ID card layout, branding, and QR verification settings.
     */
    public function template(): array
    {
        $template = $this->settings->get('id_card', self::DEFAULTS);
        $template['organization_name'] ??= config('app.name');

        return $template;
    }

    /**
     * Allows a card for an active or probationary employee whose joining date has arrived and whose separation is unrecorded.
     */
    public function eligible(Employee $employee): bool
    {
        return ! $employee->trashed() && $employee->exit_type === null
            && in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true)
            && $employee->joining_date !== null && $employee->joining_date <= today()->toDateString()
            && filled($employee->employee_code);
    }

    /**
     * Assembles the configured card fields, branding, and signed verification URL for an eligible employee.
     */
    public function preview(Employee $employee): array
    {
        abort_unless($this->eligible($employee), 422, 'The employee is not eligible for an ID card.');
        $template = $this->template();
        $employee->loadMissing(['department', 'designation', 'primaryHeadquarter', 'profileFile.connectionRecord']);
        $values = [
            'photo' => $this->image($employee->profileFile),
            'name' => $employee->fullName,
            'employee_code' => $employee->employee_code,
            'department' => $employee->department?->name,
            'designation' => $employee->designation?->name,
            'office' => $employee->primaryHeadquarter?->name,
            'joining_date' => $employee->joining_date,
        ];
        $fields = function (array $selected) use ($values) {
            $ordered = [];
            foreach ($selected as $key) {
                $ordered[$key] = $values[$key];
            }

            return $ordered;
        };
        $logo = $template['logo'] !== null ? ManagedFile::where('uuid', $template['logo'])
            ->where('path', 'like', 'branding/id-cards/%')->first() : null;
        $verification = $template['qr_verification']
            ? URL::signedRoute('employees.card.verify', ['employee' => $employee->uuid], absolute: false)
            : null;

        return [
            'template' => $template,
            'logo' => $this->image($logo),
            'front' => $fields($template['front_fields']),
            'back' => $fields($template['back_fields']),
            'verification_url' => $verification === null ? null : rtrim(config('app.url'), '/').$verification,
        ];
    }

    /**
     * Renders the employee ID card PDF and adds a QR code when verification is enabled.
     */
    public function pdf(Employee $employee): Response
    {
        $card = $this->preview($employee);
        $qr = $card['verification_url'] === null ? null
            : 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer(192, 4)))->writeString($card['verification_url']));
        $size = $card['template']['orientation'] === 'portrait' ? [0, 0, 216, 340] : [0, 0, 340, 216];

        return Pdf::loadView('backend.employee.employeeCard', ['card' => $card, 'qr' => $qr])
            ->setPaper($size)->download('employee-id-card.pdf');
    }

    /**
     * Returns current card validity and the organization name for a valid card without serializing the employee profile.
     */
    public function verify(Employee $employee): array
    {
        $valid = $this->template()['qr_verification'] && $this->eligible($employee);

        return ['valid' => $valid, 'organization' => $valid ? $this->template()['organization_name'] : null];
    }

    /**
     * Reads an eligible managed image and encodes it for the ID card template.
     */
    private function image(?ManagedFile $file): ?string
    {
        if ($file === null || $file->availability !== 'available' || $file->size_bytes > 5 * 1024 * 1024
            || ! in_array($file->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $bytes = $this->files->disk($file)->get($file->path);

        return $bytes === null ? null : 'data:'.$file->mime_type.';base64,'.base64_encode($bytes);
    }
}
