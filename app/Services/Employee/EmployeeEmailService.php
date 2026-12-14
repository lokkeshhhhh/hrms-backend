<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmploymentType;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class EmployeeEmailService
{
    /**
     * Creates the employee's work mailbox with the configured provider and updates the local pending flag on success.
     */
    public function provision(Employee $employee, User $actor, string $password): void
    {
        abort_unless($actor->can(Permission::EmployeeMailboxCreate->value), 403);
        $email = $this->providerEmail((string) $employee->work_email);
        abort_if($this->status($email)['exists'], 409, 'A mailbox already exists for this address.');
        $this->call('add_pop', [
            'email' => strstr($email, '@', true),
            'password' => $password,
            'quota' => $employee->employment_type === EmploymentType::FTE ? 500 : 100,
            'domain' => config('variable.email_generator_domain'),
        ]);
        Employee::whereKey($employee->id)->where('work_email', $email)->update(['mailbox_pending' => false]);
        activity('employee-mailbox')->performedOn($employee)->causedBy($actor)
            ->event('provisioned')->log('External employee mailbox provisioned');
    }

    /**
     * Looks up the work mailbox and returns its current provider state.
     */
    public function status(string $email): array
    {
        $email = $this->providerEmail($email);
        $data = $this->call('list_pops_with_disk', ['email' => $email]);
        foreach ($data as $mailbox) {
            if (strcasecmp((string) ($mailbox['email'] ?? ''), $email) === 0) {
                return [
                    'exists' => true,
                    'login_suspended' => isset($mailbox['suspended_login'])
                        ? filter_var($mailbox['suspended_login'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
                    'outgoing_suspended' => isset($mailbox['suspended_outgoing'])
                        ? filter_var($mailbox['suspended_outgoing'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
                ];
            }
        }

        return ['exists' => false, 'login_suspended' => null, 'outgoing_suspended' => null];
    }

    /**
     * Suspends or restores mailbox access through the provider independently of HRMS login access.
     */
    public function setSuspended(Employee $employee, User $actor, bool $suspended): void
    {
        abort_unless($actor->can(Permission::EmployeeMailboxManage->value), 403);
        $email = $this->providerEmail((string) $employee->work_email);
        $prefix = $suspended ? 'suspend_' : 'unsuspend_';
        $this->call($prefix.'login', ['email' => $email]);
        $this->call($prefix.'outgoing', ['email' => $email]);
        activity('employee-mailbox')->performedOn($employee)->causedBy($actor)
            ->event($suspended ? 'suspended' : 'restored')->log('External employee mailbox access updated');
    }

    /**
     * Sends a password change for an existing mailbox to the provider.
     */
    public function updatePassword(array $data): bool
    {
        $this->call('passwd_pop', [
            'email' => $this->providerEmail($data['email']),
            'password' => $data['password'],
        ]);

        return true;
    }

    /**
     * Checks whether the configured mailbox provider accepts the application's credentials.
     */
    public function testConnection(): void
    {
        $this->call('list_pops_with_disk', ['email' => 'hrms-connection-check@'.config('variable.email_generator_domain')]);
    }

    /**
     * Validates that the work address belongs to the mailbox provider's configured domain.
     */
    private function providerEmail(string $email): string
    {
        abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'Set a valid employee work email.');
        abort_unless(strcasecmp(substr(strrchr($email, '@'), 1), (string) config('variable.email_generator_domain')) === 0,
            422, 'The email address is outside the configured mailbox domain.');

        return strtolower($email);
    }

    /**
     * Makes an authenticated provider request and maps provider failures to a controlled application error.
     */
    private function call(string $operation, array $parameters): array
    {
        $url = config('variable.email_generator_url');
        $username = config('variable.email_generator_username');
        $password = config('variable.email_generator_password');
        abort_unless(is_string($url) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string($username) && filled($username) && is_string($password) && filled($password)
            && filled(config('variable.email_generator_domain')), 503, 'The mailbox provider is not configured.');

        try {
            $response = Http::timeout(10)->withoutRedirecting()->withBasicAuth($username, $password)->asForm()
                ->post(rtrim($url, '/').'/'.$operation, $parameters);
        } catch (ConnectionException) {
            abort(502, 'The mailbox provider could not be reached.');
        }
        $result = $response->json();
        $result = $result['result'] ?? $result;
        abort_unless($response->successful() && in_array($result['status'] ?? null, [1, true, '1'], true),
            502, 'The mailbox provider declined the request.');

        return (array) ($result['data'] ?? []);
    }
}
