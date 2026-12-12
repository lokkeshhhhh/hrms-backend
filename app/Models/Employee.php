<?php

namespace App\Models;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitStatus;
use App\Support\EmployeeDetails;
use App\Traits\Encrypt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role;

class Employee extends Model
{
    use Encrypt, HasFactory, SoftDeletes;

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
        'role_id',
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
    ];

    protected $attributes = ['references' => '[]'];

    protected $casts = [
        'status' => EmployeeStatus::class,
        'is_probation' => 'boolean',
        'ctc' => 'decimal:2',
        'address' => 'array',
        'contact_details' => 'array',
        'bank_details' => 'array',
        'emergency_contact_details' => 'array',
        'document_details' => 'array',
        'mailbox_pending' => 'boolean',
        'references' => 'array',
    ];

    protected $hidden = [
        'account_number', 'bank_name', 'branch_name', 'ifsc_code', 'upi_id',
        'pan', 'gst', 'uan_number', 'esic_number',
        'basic_salary', 'ctc', 'buyout_amount', 'received_documents', 'document_details', 'references',
        'bank_details', 'emergency_contact_details', 'payroll_details', 'address_line_one', 'address_line_two', 'address_line_three', 'contact_details', 'emergency_contacts',
        'personal_email', 'dob', 'address', 'zip_code', 'mailbox_pending',
        'emergency_contact_name', 'emergency_contact_number', 'emergency_contact_country_code', 'emergency_contact_relation',
    ];

    protected $appends = [
        'is_probation',
        'is_recently_joined',
        'is_deboarded',
        'is_serving_notice_period',
        'full_name',
    ];

    public function getAttribute($key)
    {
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
        if ($key === 'address' && is_string($value)) {
            $key = 'address_line_one';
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
        $group = parent::getAttribute($column) ?? ($column === 'emergency_contact_details' ? ['contacts' => []] : []);
        $value = match (true) {
            $value === null => null,
            in_array($key, ['pri_country_code', 'sec_country_code'], true) => (int) $value,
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
            $this->address_line_one, $this->address_line_two, $this->address_line_three, $this->city, $this->state, $this->country, $this->zip_code,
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
        return Attribute::make(get: fn () => $this->status?->isSuspended() ?? false);
    }

    protected function exitType(): Attribute
    {
        return Attribute::make(get: fn () => $this->status?->exitType());
    }

    protected function exitStatus(): Attribute
    {
        return Attribute::make(get: fn () => $this->status?->exitStatus() ?? ExitStatus::Pending);
    }

    public function activeStatus(): EmployeeStatus
    {
        return $this->is_probation
            ? EmployeeStatus::Probation : EmployeeStatus::Active;
    }

    public function scopeWorking(Builder $query): void
    {
        $query->whereIn($this->qualifyColumn('status'), EmployeeStatus::working());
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

    public function role()
    {
        return $this->belongsTo(Role::class);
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
        return $this->belongsTo(Headquarter::class, 'pri_hq_id', 'id');
    }

    public function secondaryHeadquarter()
    {
        return $this->belongsTo(Headquarter::class, 'sec_hq_id', 'id');
    }

    // * Attributes
    /**
     * Determine if the employee has recently joined.
     */
    protected function isRecentlyJoined(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::today()->diffInMonths(Carbon::parse($this->joining_date), true) <= 3,
        );
    }

    /**
     * Determine if the employee has been deboarded.
     */
    protected function isDeboarded(): Attribute
    {
        return Attribute::make(get: fn () => $this->exit_status !== ExitStatus::Pending || ($this->deboarding_date && $this->deboarding_date < today()->toDateString()));
    }

    /**
     * Determine if the employee is serving notice period.
     */
    protected function isServingNoticePeriod(): Attribute
    {
        return Attribute::make(
            get: fn () => (! is_null($this->resignation_acceptance_date)) && (Carbon::parse($this->resignation_acceptance_date))->isPast() && $this->deboarding_date >= date('Y-m-d'),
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
            get: fn () => route('employee.uploadDocumentsReferences', ['hashedID' => $this->encrypt($this->id)]),
        );
    }

    protected function isProbation(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => (bool) $value && $this->appointment_date
                && $this->appointment_date > today()->toDateString(),
        );
    }

    // * Scopes
    /**
     * Scope to include active "unsuspended" employees whose deboarding_date has passed.
     */
    public function scopePastDeboardingDate($query): void
    {
        $query->whereIn('status', [EmployeeStatus::Resigned, EmployeeStatus::Terminated])
            ->where('deboarding_date', '<', today()->toDateString());
    }
}
