<?php

namespace App\Models;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\EmploymentType;
use App\Enums\Employee\ExitStatus;
use App\Enums\Employee\ExitType;
use App\Enums\Employee\MaritalStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Rules\EmployeePhoneNumber;
use App\Support\EmployeeDetails;
use App\Support\PostalAddress;
use App\Traits\Encrypt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use Encrypt, HasFactory, HasPublicUuid, SoftDeletes;

    protected $tables = 'employees';

    protected $fillable = [
        'employee_id',
        'user_id',
        'fname',
        'mname',
        'lname',
        'image',
        'department_id',
        'designation_id',
        'joining_date',
        'doc_link_expiry_date',
        'is_doc_link_expired',
        'reporting_manager_id',
        'email_address',
        'mailbox_pending',
        'pri_country_code',
        'pri_phone_number',
        'sec_country_code',
        'sec_phone_number',
        'address',
        'address_line_one',
        'address_line_two',
        'address_line_three',
        'contact_details',
        'emergency_contacts',
        'bank_details',
        'emergency_contact_details',
        'document_details',
        'city',
        'state',
        'country',
        'zip_code',
        'pan',
        'dob',
        'gender',
        'uan_number',
        'esic_number',
        'status',
        'blood_group',
        'emergency_contact_name',
        'emergency_contact_number',
        'emergency_contact_country_code',
        'emergency_contact_relation',
        'bank_name',
        'branch_name',
        'account_number',
        'ifsc_code',
        'upi_id',
        'received_documents',
        'is_probation',
        'probation_period',
        'deleted_at',
        'sub_manager_id',
        'is_wfh',
        'appointment_date',
        'ctc',
        'resignation_date',
        'opted_for_buyout',
        'buyout_amount',
        'resignation_acceptance_date',
        'notice_period_duration',
        'fnf_date',
        'deboarding_date',
        'people_manager',
        'people_manager_id',
        'personal_email',
        'sub_department_id',
        'pri_hq_id',
        'sec_hq_id',
        'employee_code', 'work_email', 'profile_image', 'primary_hq_id', 'secondary_hq_id',
        'probation_period_days', 'notice_period_days', 'pan_number', 'gst_number',
        'termination_date', 'employment_type', 'probation_end_date', 'confirmation_date', 'last_working_date',
        'separation_type', 'separation_reason', 'marital_status', 'nationality',
        'address_line_1', 'address_line_2', 'address_line_3', 'area', 'postal_code', 'account_holder_name',
    ];

    protected $attributes = ['references' => '[]', 'employment_type' => EmploymentType::FTE->value];

    protected $casts = [
        'status' => EmployeeStatus::class,
        'employment_type' => EmploymentType::class,
        'separation_type' => ExitType::class,
        'marital_status' => MaritalStatus::class,
        'is_probation' => 'boolean',
        'is_wfh' => 'boolean',
        'opted_for_buyout' => 'boolean',
        'buyout_amount' => 'decimal:2',
        'ctc' => 'decimal:2',
        'address' => 'array',
        'contact_details' => 'array',
        'bank_details' => 'array',
        'emergency_contact_details' => 'array',
        'document_details' => 'array',
        'mailbox_pending' => 'boolean',
        'offboarding_review' => 'array',
        'probation_review' => 'array',
        'onboarding_review' => 'array',
        'onboarding_completed_at' => 'datetime',
        'fnf_completed_at' => 'datetime',
        'account_setup_expires_at' => 'datetime',
        'references' => 'array',
    ];

    protected $hidden = [
        'account_number', 'bank_name', 'branch_name', 'ifsc_code', 'upi_id',
        'pan', 'gst', 'pan_number', 'gst_number', 'uan_number', 'esic_number', 'account_holder_name',
        'basic_salary', 'ctc', 'buyout_amount', 'received_documents', 'document_details', 'references',
        'bank_details', 'emergency_contact_details', 'payroll_details', 'address_line_one', 'address_line_two', 'address_line_three', 'contact_details', 'emergency_contacts',
        'account_setup_token_hash', 'account_setup_expires_at', 'onboarding_invitation_version', 'onboarding_review', 'probation_review', 'offboarding_review',
        'profile_file_id', 'personal_email', 'dob', 'address', 'zip_code', 'postal_code', 'mailbox_pending',
        'address_line_1', 'address_line_2', 'address_line_3', 'area', 'blood_group', 'marital_status', 'nationality', 'separation_reason',
        'emergency_contact_name', 'emergency_contact_number', 'emergency_contact_country_code', 'emergency_contact_relation',
    ];

    protected $appends = [
        'is_recently_joined',
        'is_deboarded',
        'is_serving_notice_period',
        'full_name',
    ];

    public function getAttribute($key)
    {
        $key = EmployeeDetails::COLUMN_ALIASES[$key] ?? $key;
        if (is_string($key) && ! array_key_exists($key, $this->attributes)) {
            $location = EmployeeDetails::location($key);
            if ($location) {
                [$column, $field] = $location;

                return data_get(parent::getAttribute($column), $field);
            }
            if ($key === 'people_manager') {
                return parent::getAttribute('people_manager_id');
            }
        }

        return parent::getAttribute($key);
    }

    public function setAttribute($key, $value)
    {
        $key = EmployeeDetails::COLUMN_ALIASES[$key] ?? $key;
        if ($key === 'address' && is_string($value)) {
            $key = 'address_line_1';
        }
        if ($key === 'address' && is_array($value)) {
            $value = PostalAddress::normalize($value) + PostalAddress::DEFAULTS;
        }
        if ($key === 'contact_details' && is_array($value)) {
            $value += ['secondary_phone' => null, 'personal_email' => null];
            foreach (['primary_phone', 'secondary_phone'] as $phone) {
                if (! is_array($value[$phone] ?? null)) {
                    continue;
                }
                if (array_key_exists('mobile_number', $value[$phone])) {
                    $value[$phone] += ['phone_number' => $value[$phone]['mobile_number']];
                    unset($value[$phone]['mobile_number']);
                }
                $value[$phone]['country_code'] = EmployeePhoneNumber::normalizeCountryCode($value[$phone]['country_code'] ?? null);
            }
        }
        if ($key === 'people_manager') {
            $key = 'people_manager_id';
        }
        if ($value !== null && in_array($key, EmployeeDetails::EMPLOYMENT_DATES, true)) {
            return parent::setAttribute($key, Carbon::parse($value)->toDateString());
        }
        $location = EmployeeDetails::location($key);
        if (! $location) {
            return parent::setAttribute($key, $value);
        }

        [$column, $field] = $location;
        $group = parent::getAttribute($column) ?? match ($column) {
            'address' => PostalAddress::DEFAULTS,
            'contact_details' => ['secondary_phone' => null, 'personal_email' => null],
            'emergency_contact_details' => ['contacts' => []],
            default => [],
        };
        $value = match (true) {
            $value === null => null,
            in_array($key, ['pri_country_code', 'sec_country_code', 'emergency_contact_country_code'], true) => EmployeePhoneNumber::normalizeCountryCode($value),
            in_array($key, ['emergency_contacts', 'received_documents'], true) => $value,
            $key === 'is_doc_link_expired' => (bool) $value,
            $key === 'doc_link_expiry_date' => Carbon::parse($value)->toDateString(),
            default => (string) $value,
        };

        data_set($group, $field, $value);
        if (str_starts_with($field, 'secondary_phone.') && ! array_filter($group['secondary_phone'], fn ($part) => $part !== null)) {
            $group['secondary_phone'] = null;
        }

        return parent::setAttribute($column, $group);
    }

    public function attributesToArray(): array
    {
        $result = parent::attributesToArray();
        // Existing API consumers also read the validated fields by their flat names.
        foreach (EmployeeDetails::FIELDS as $column => $fields) {
            if (in_array($column, EmployeeDetails::NORMALIZED_GROUPS, true)) {
                if (! in_array($column, $this->getHidden(), true)) {
                    $details = [];
                    foreach ($fields as $field) {
                        if (array_key_exists($field, $this->attributes) && array_key_exists($field, $result)) {
                            // The stored flag captures assigned probation terms. The legacy field reports current probation.
                            $details[$field] = $field === 'is_probation' ? (bool) $this->attributes[$field] : $result[$field];
                        }
                    }
                    if ($details !== []) {
                        $result[$column] = $details;
                    }
                }

                continue;
            }
            if (! array_key_exists($column, $this->attributes)) {
                continue;
            }
            foreach ($fields as $legacy => $key) {
                if (! in_array($legacy, $this->getHidden(), true)) {
                    $result[$legacy] = $this->getAttribute($legacy);
                }
            }
        }
        if (array_key_exists('people_manager_id', $result)) {
            $result['people_manager'] = $result['people_manager_id'];
        }
        foreach (EmployeeDetails::COLUMN_ALIASES as $legacy => $current) {
            if (array_key_exists($current, $result) && ! in_array($legacy, $this->getHidden(), true)) {
                $result[$legacy] = $result[$current];
            }
        }
        if (array_key_exists('status', $this->attributes)) {
            $result += [
                'is_hidden' => $this->is_hidden,
                'is_suspended' => $this->is_suspended,
                'exit_type' => $this->exit_type?->value,
                'exit_status' => $this->exit_status->value,
            ];
        }

        return $result;
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->status?->label());
    }

    protected function formattedAddress(): Attribute
    {
        return Attribute::make(get: fn () => implode(', ', array_filter([
            $this->address_line_1, $this->address_line_2, $this->address_line_3, $this->area, $this->city, $this->state, $this->country, $this->postal_code,
        ], fn ($line) => $line !== null && $line !== '')));
    }

    protected function age(): Attribute
    {
        return Attribute::make(get: fn () => $this->dob ? Carbon::parse($this->dob)->age : null);
    }

    protected function basicSalary(): Attribute
    {
        return Attribute::make(get: fn () => $this->ctc === null ? null : round($this->ctc / 12, 2));
    }

    protected function isHidden(): Attribute
    {
        return Attribute::make(get: fn () => (int) ($this->status === EmployeeStatus::Hidden));
    }

    protected function isSuspended(): Attribute
    {
        return Attribute::make(get: function (): bool {
            if (array_key_exists('account_status', $this->attributes)) {
                return $this->account_status !== null && ! (bool) $this->account_status;
            }

            return $this->relationLoaded('user') && $this->user !== null
                ? ! $this->user->status : ($this->status?->isSuspended() ?? false);
        });
    }

    protected function exitType(): Attribute
    {
        return Attribute::make(get: fn () => $this->separation_type ?? $this->status?->exitType());
    }

    protected function exitStatus(): Attribute
    {
        return Attribute::make(get: fn () => $this->status?->exitStatus() ?? ExitStatus::Pending);
    }

    public function activeStatus(): EmployeeStatus
    {
        return $this->is_probation && $this->confirmation_date === null
            ? EmployeeStatus::Probation : EmployeeStatus::Active;
    }

    public function isIntern(): bool
    {
        return $this->employment_type === EmploymentType::STIPEND;
    }

    public function activationDetails(): array
    {
        return ['status' => $this->activeStatus()];
    }

    public function scopeWorking(Builder $query): void
    {
        $query->whereIn($this->qualifyColumn('status'), EmployeeStatus::working());
    }

    public function scopeWithUserRole(Builder $query, int|string|array $roleIds): void
    {
        $query->whereHas('user.roles', fn (Builder $roles) => $roles->whereKey($roleIds));
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), '!=', EmployeeStatus::Hidden);
    }

    public function scopeSelectEmployeeFields(Builder $query, array $fields): void
    {
        $query->select(EmployeeDetails::columns($fields));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function badge()
    {
        return $this->hasMany(AssignedBadge::class, 'employee_id', 'id');
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function subDepartment()
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id', 'id');
    }

    public function reportingManager()
    {
        return $this->belongsTo(User::class, 'reporting_manager_id', 'id');
    }

    public function subManager()
    {
        return $this->belongsTo(User::class, 'sub_manager_id', 'id');
    }

    public function peopleManager()
    {
        return $this->belongsTo(User::class, 'people_manager_id', 'id');
    }

    public function profileFile(): BelongsTo
    {
        return $this->belongsTo(ManagedFile::class);
    }

    public function settlement(): HasOne
    {
        return $this->hasOne(EmployeeSettlement::class);
    }

    public function assignedAssets()
    {
        return $this->hasMany(Asset::class, 'employee_id', 'id')->where('is_recovered', 0);
    }

    /** Fetches related projects through the ProjectEmployee model. */
    public function Projects(): HasManyThrough
    {
        return $this->hasManyThrough(
            Project::class,
            ProjectEmployee::class,
            'employee_id',
            'id',
            'id',
            'project_id'
        );
    }

    public function Salaries(): HasMany
    {
        return $this->hasMany(Salary::class, 'employee_id', 'id');
    }

    public function SalaryBifurcations(): HasMany
    {
        return $this->hasMany(SalaryBifurcation::class, 'employee_id', 'id');
    }

    public function AttendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'user_id', 'user_id');
    }

    public function Leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'employee_id', 'id');
    }

    public function Tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'raised_by', 'user_id');
    }

    public function Timelogs(): HasMany
    {
        return $this->hasMany(Timelog::class, 'user_id', 'user_id');
    }

    public function TimelogRequests(): HasMany
    {
        return $this->hasMany(TimelogRequest::class, 'user_id', 'user_id');
    }

    public function Expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'employee_user_id', 'user_id');
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(EmployeeDocumentRequest::class);
    }

    public function employeeDocuments(): HasManyThrough
    {
        return $this->hasManyThrough(EmployeeDocument::class, EmployeeDocumentRequest::class);
    }

    public function projectEmployees(): HasMany
    {
        return $this->hasMany(ProjectEmployee::class, 'employee_id', 'id');
    }

    public function primaryHeadquarter()
    {
        return $this->belongsTo(Headquarter::class, 'primary_hq_id', 'id');
    }

    public function secondaryHeadquarter()
    {
        return $this->belongsTo(Headquarter::class, 'secondary_hq_id', 'id');
    }

    // * Attributes
    /**
     * Determine if the employee has recently joined.
     */
    protected function isRecentlyJoined(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->joining_date !== null && Carbon::today()->diffInMonths(Carbon::parse($this->joining_date), true) <= 3,
        );
    }

    /**
     * Determine if the employee has been deboarded.
     */
    protected function isDeboarded(): Attribute
    {
        return Attribute::make(get: fn () => $this->exit_status !== ExitStatus::Pending);
    }

    /**
     * Determine if the employee is serving notice period.
     */
    protected function isServingNoticePeriod(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->resignation_acceptance_date !== null
                && Carbon::parse($this->resignation_acceptance_date)->isPast()
                && $this->last_working_date >= today()->toDateString(),
        );
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: function () {
                return is_null($this->mname) ? ucwords($this->fname.' '.$this->lname) : ucwords($this->fname.' '.$this->mname.' '.$this->lname);
            },
        );
    }

    protected function fullNameWithEmployeeID(): Attribute
    {
        return Attribute::make(
            get: function () {
                $fullName = is_null($this->mname) ? ucwords($this->fname.' '.$this->lname) : ucwords($this->fname.' '.$this->mname.' '.$this->lname);
                $name = $fullName.' ('.$this->employee_id.')';

                return $name;
            },
        );
    }

    protected function documentUploadUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => route('employee.uploadDocumentsReferences', ['hashedID' => $this->encrypt($this->uuid, $this->onboarding_invitation_version)]),
        );
    }

    // * Scopes
    /**
     * Scope to include active "unsuspended" employees whose deboarding_date has passed.
     */
    public function scopePastDeboardingDate($query): void
    {
        $query->whereIn('status', [EmployeeStatus::Resigned, EmployeeStatus::Terminated])
            ->where('last_working_date', '<', today()->toDateString());
    }
}
