<?php

namespace App\Http\Requests\Employee;

use App\Support\PostalAddress;

final class AddressDetailRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return PostalAddress::rules();
    }
}
