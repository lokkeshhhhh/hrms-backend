<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EmployeeEmailService
{
    private $url;

    private $domain;

    private $username;

    private $password;

    public function __construct()
    {
        $this->url = config('variable.email_generator_url');
        $this->domain = config('variable.email_generator_domain');
        $this->username = config('variable.email_generator_username');
        $this->password = config('variable.email_generator_password');
    }

    public function create(array $request)
    {
        $password = $request['password'];
        $email = explode('@', $request['email_address']);

        $quota = '100';
        if ($request['role_id'] == config('variable.employee_role_id')) {
            $quota = '500';
        }

        $emailCreationUrl = $this->url.'add_pop?email='.urlencode($email[0]).'&password='.urlencode($password).'&quota='.$quota.'&domain='.$this->domain;

        $response = Http::withBasicAuth($this->username, $this->password)->get($emailCreationUrl)->json();
        $isSuccessful = (bool) $response['status'];
        if (! $isSuccessful) {
            logger()->error('Email creation error with email: '.$email.' and password: '.$password, ['error' => json_encode($response['errors'], JSON_PRETTY_PRINT)]);
        }

        return $isSuccessful;
    }

    public function suspend(string $emailAddress)
    {
        $urls = [
            $this->url.'suspend_login?email='.urlencode($emailAddress).'&domain='.urlencode($this->domain),
            $this->url.'suspend_outgoing?email='.urlencode($emailAddress).'&domain='.urlencode($this->domain),
        ];

        foreach ($urls as $key => $url) {
            Http::withBasicAuth($this->username, $this->password)->get($url);
        }
    }

    public function unsuspend(string $emailAddress)
    {
        $urls = [
            $this->url.'unsuspend_login?email='.urlencode($emailAddress).'&domain='.urlencode($this->domain),
            $this->url.'unsuspend_outgoing?email='.urlencode($emailAddress).'&domain='.urlencode($this->domain),
        ];

        foreach ($urls as $key => $url) {
            Http::withBasicAuth($this->username, $this->password)->get($url);
        }
    }

    public function updatePassword(array $request)
    {
        $email = urlencode($request['email']);
        $password = urlencode($request['password']);
        $passwordUpdateUrl = $this->url.'passwd_pop?email='.$email.'&password='.$password;
        $response = Http::withBasicAuth($this->username, $this->password)->get($passwordUpdateUrl)->json();

        $isSuccessful = (bool) $response['status'];
        if (! $isSuccessful) {
            logger()->error('Password update error with email: '.$email.' and password: '.$password, ['error' => json_encode($response['errors'], JSON_PRETTY_PRINT)]);
        }

        return $isSuccessful;
    }
}
