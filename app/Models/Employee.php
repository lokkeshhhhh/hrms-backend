<?php

namespace App\Models;

use App\Traits\Encrypt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
        'pri_country_code',
        'pri_phone_number',
        'sec_country_code',
        'sec_phone_number',
        'address',
        'city',
        'state',
        'country',
        'zip_code',
        'pan',
        'dob',
        'gender',
        'age',
        'basic_salary',
        'uan_number',
        'esic_number',
        'status',
        'is_suspended',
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
        'guardian_name',
        'appointment_date',
        'ctc',
        'duration',
        'exit_type',
        'resignation_date',
        'opted_for_buyout',
        'buyout_amount',
        'resignation_acceptance_date',
        'notice_period_duration',
        'fnf_date',
        'deboarding_date',
        'exit_status',
        'people_manager',
        'personal_email',
        'sub_department_id',
        'pri_hq_id',
        'sec_hq_id',
    ];

    /*
        *Status
        0 = 'Inactive'
        1 = 'Active'
        2 = 'In-Progress' (Without user record)
    */

    /*
        * exit_type
        0 = Termination
        1 = Resignation
    */

    /*
        * exit_status
        0 => Default / Before deboarded
        1 => Deboarded
        2 => FnF completed
    */

    protected $casts = [
        'is_suspended' => 'boolean',
        'exit_type' => 'integer',
    ];

    protected $hidden = [
        'account_number', 'bank_name', 'branch_name', 'ifsc_code', 'upi_id',
        'pan', 'gst', 'uan_number', 'esic_number',
        'basic_salary', 'ctc', 'buyout_amount', 'received_documents',
        'personal_email', 'dob', 'address', 'zip_code',
        'emergency_contact_name', 'emergency_contact_number', 'emergency_contact_country_code',
    ];

    protected $appends = [
        'is_probation',
        'is_recently_joined',
        'is_deboarded',
        'is_serving_notice_period',
        'full_name',
    ];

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
        return $this->belongsTo(User::class, 'people_manager', 'id');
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

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'employee_id', 'id');
    }

    public function employeeReferences(): HasMany
    {
        return $this->hasMany(EmployeeReference::class, 'employee_id', 'id');
    }

    public function projectEmployees(): HasMany
    {
        return $this->hasMany(ProjectEmployee::class, 'employee_id', 'id');
    }

    public function employeeWithoutEmail(): HasOne
    {
        return $this->hasOne(EmployeesWithoutEmail::class);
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
        return Attribute::make(
            get: fn () => (! is_null($this->deboarding_date)) && (Carbon::parse($this->deboarding_date))->isPast(),
        );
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
            get: fn () => (! is_null($this->appointment_date)) && Carbon::parse($this->appointment_date)->isFuture(),
        );
    }

    // * Scopes
    /**
     * Scope to include active "unsuspended" employees whose deboarding_date has passed.
     */
    public function scopePastDeboardingDate($query): void
    {
        $query->where('status', 1)->where('is_suspended', false)->where('deboarding_date', '<', date('Y-m-d'))->whereNotNull('deboarding_date');
    }
}
