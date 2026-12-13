<?php

namespace Tests\Unit;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\EmploymentType;
use App\Enums\Employee\ExitStatus;
use App\Enums\Employee\ExitType;
use App\Http\Requests\Employee\AddressDetailRequest;
use App\Http\Requests\Employee\EmergencyDetailRequest;
use App\Http\Requests\Employee\PersonalDetailRequest;
use App\Http\Requests\Employee\SalaryDetailRequest;
use App\Models\Employee;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class EmployeeDetailsTest extends TestCase
{
    public function test_address_request_accepts_the_named_object(): void
    {
        $address = [
            'address_line_1' => 'Main Road',
            'address_line_2' => 'Suite 4',
            'address_line_3' => null,
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'country' => 'India',
            'postal_code' => '012345',
        ];

        $request = $this->addressRequest($address);
        $request->validateResolved();

        $validated = $request->validated();
        ksort($address);
        ksort($validated);
        $this->assertSame($address, $validated);
    }

    public function test_address_request_rejects_an_unknown_key(): void
    {
        $request = $this->addressRequest([
            'address_line_one' => 'Main Road',
            'city' => 'Jaipur',
            'state' => 'Rajasthan',
            'country' => 'India',
            'zip_code' => '012345',
            'extra' => 'Unknown',
        ]);

        $this->expectException(ValidationException::class);
        $request->validateResolved();
    }

    public function test_employee_keeps_identifiers_in_their_groups_and_derives_age_and_monthly_ctc(): void
    {
        $employee = new Employee([
            'dob' => today()->subYears(25)->toDateString(),
            'department_id' => '8',
            'ctc' => 1200000,
            'account_number' => '00001234',
        ]);

        $this->assertSame(25, $employee->age);
        $this->assertSame(100000.0, $employee->basic_salary);
        $this->assertSame('8', (string) $employee->department_id);
        $this->assertArrayNotHasKey('organization_details', $employee->getAttributes());
        $this->assertArrayNotHasKey('payroll_details', $employee->getAttributes());
        $this->assertSame('1200000.00', $employee->ctc);
        $this->assertSame('00001234', $employee->bank_details['account_number']);
        $this->assertArrayNotHasKey('bank_details', $employee->toArray());
    }

    public function test_employee_stores_joining_date_and_document_fields_in_their_objects(): void
    {
        $employee = new Employee([
            'joining_date' => '2026-12-01',
            'doc_link_expiry_date' => '2026-12-31',
            'is_doc_link_expired' => false,
            'received_documents' => ['Passport', 'Signed agreement'],
        ]);

        $this->assertArrayNotHasKey('employment_details', $employee->getAttributes());
        $this->assertSame([
            'joining_date' => '2026-12-01', 'employment_type' => EmploymentType::FTE->value,
        ], $employee->toArray()['employment_details']);
        $this->assertSame([
            'doc_link_expiry_date' => '2026-12-31',
            'is_doc_link_expired' => false,
            'received_documents' => ['Passport', 'Signed agreement'],
        ], $employee->document_details);
        $this->assertSame('2026-12-01', $employee->joining_date);
        $this->assertArrayNotHasKey('document_details', $employee->toArray());
    }

    public function test_separation_status_keeps_the_cause_through_settlement(): void
    {
        $status = EmployeeStatus::exiting(ExitType::Termination, ExitStatus::Settled);

        $this->assertSame(EmployeeStatus::TerminatedSettled, $status);
        $this->assertSame(ExitType::Termination, $status->exitType());
        $this->assertSame(ExitStatus::Settled, $status->exitStatus());
        $this->assertTrue($status->isSuspended());
    }

    public function test_secondary_phone_requires_a_complete_object(): void
    {
        $request = PersonalDetailRequest::create('/', 'POST', [
            'fname' => 'Test', 'lname' => 'Employee', 'dob' => '2000-01-01', 'gender' => 'Other',
            'contact_details' => [
                'personal_email' => 'fixture@example.test',
                'primary_phone' => ['country_code' => 91, 'mobile_number' => '9876543210'],
                'secondary_phone' => ['country_code' => 91],
            ],
        ])->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));

        try {
            $request->validateResolved();
            $this->fail('Expected validation to reject the incomplete secondary phone.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('contact_details.secondary_phone', $error->errors());
            $this->assertArrayNotHasKey('pri_phone_number', $error->errors());
        }
    }

    public function test_phone_validation_uses_the_selected_calling_code(): void
    {
        $payload = [
            'fname' => 'Test', 'lname' => 'Employee', 'dob' => '2000-01-01', 'gender' => 'Other',
            'contact_details' => [
                'primary_phone' => ['country_code' => '+354', 'phone_number' => '4101234'],
                'secondary_phone' => null,
                'personal_email' => null,
            ],
        ];
        $request = PersonalDetailRequest::create('/', 'POST', $payload)
            ->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));
        $request->validateResolved();
        $employee = new Employee($request->validated());
        $this->assertEquals($payload['contact_details'], $employee->contact_details);

        $payload['contact_details']['primary_phone']['country_code'] = '+91';
        $request = PersonalDetailRequest::create('/', 'POST', $payload)
            ->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));
        $this->expectException(ValidationException::class);
        $request->validateResolved();
    }

    public function test_emergency_contact_list_has_a_five_contact_limit(): void
    {
        $contacts = array_fill(0, 6, [
            'name' => 'Test Contact', 'country_code' => '91', 'phone_number' => '0999999999', 'relation' => 'Sibling',
        ]);
        $request = EmergencyDetailRequest::create('/', 'POST', [
            'emergency_contact_details' => ['blood_group' => 'O+', 'contacts' => $contacts],
        ])->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));

        $this->expectException(ValidationException::class);
        $request->validateResolved();
    }

    public function test_annual_ctc_rejects_more_than_two_decimal_places(): void
    {
        $request = SalaryDetailRequest::create('/', 'POST', ['payroll_details' => ['ctc' => '100.001']])
            ->setContainer($this->app)->setRedirector($this->app->make(Redirector::class));

        $this->expectException(ValidationException::class);
        $request->validateResolved();
    }

    private function addressRequest(array $address): AddressDetailRequest
    {
        return AddressDetailRequest::create('/', 'POST', ['address' => $address])
            ->setContainer($this->app)
            ->setRedirector($this->app->make(Redirector::class));
    }
}
