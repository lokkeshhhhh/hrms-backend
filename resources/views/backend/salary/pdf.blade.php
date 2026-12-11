<!DOCTYPE html>
<html lang="zxx" class="js">

<head>
    <title>Pay Slip :
        {{ $employee->fullName }}_{{ $employee->employee_id }}_{{ $salary->month }}_{{ $salary->year }}
    </title>
    <style>
        * {
            font-family: 'Montserrat', sans-serif;
        }

        .table-items {
            font-size: 14px;
            border: 1px solid black;
        }

        th.table-items, td.table-items {
            padding: 4px;
        }

        .fs-14 {
            font-size: 14px;
        }

        .fs-10 {
            font-size: 10px;
        }

        .mt-10 {
            margin-top: 10px;
        }

        .mt-5 {
            margin-top: 5px;
        }

        .p-10 {
            padding: 10px;
        }

        .border-bottom {
            border: 0px 0px 1px 0px solid black;
        }

        .currency-font {
            font-family: 'DejaVu Sans, sans-serif';
            font-weight: normal;
        }
    </style>
</head>

<body style="padding: 0px 5px 0px 5px;">
    <div style="text-align: center; margin-bottom: 15px;">
        <img style="border-radius:5px;" width="40%" src="file://{{ public_path('assets/img/logo-rectangle.png') }}" alt="Global Lancers" />
    </div>
    <table width="100%" style="text-align:center;border-collapse:collapse;">
        <tr>
            <td class="table-items">
                <ul style="list-style:none;">
                    <li style="font-size:20px;"><b>INCRETIVE PRIVATE LIMITED</b></li>
                    <li class="mt-5 fs-14">257 Jagdamba Apartment, Katewa Nagar, New Sanganer Road,Jaipur, Rajasthan, India - 302019</li>
                    <li class="mt-5 fs-14">CIN NUMBER : U74999RJ2016PTC054956 </li>
                    <li class="mt-5 fs-14">GSTIN:08AAECI1614D1Z2</li>
                </ul>
            </td>
        </tr>
        <tr>
            <td class="table-items" style="text-align:center; padding:5px;">
                <b>PAY SLIP - {{ date('M', strtotime($salary->salary_date)) }},
                    {{ date('Y', strtotime($salary->salary_date)) }}</b>
            </td>
        </tr>
    </table>
    <table width="100%" style="text-align:center;border-collapse:collapse;" class="table-items">
        <tr>
            <th class="table-items" width="25%">Employee ID</th>
            <td class="table-items" width="25%">{{ $employee->employee_id }}</td>
            <th class="table-items" width="25%">Employee Name</th>
            <td class="table-items" width="25%">{{ $employee->fullName }} </td>
        </tr>
        <tr>
            <th class="table-items">Department</th>
            <td class="table-items">
                @if ($employee->department)
                    {{ ucwords($employee->department->name) }}
                @else
                    NA
                @endif
            </td>
            <th class="table-items">Bank Ac. No.</th>
            <td class="table-items">{{ $employee->account_number }}</td>
        </tr>
        <tr>
            <th class="table-items">Designation</th>
            <td class="table-items">
                @if ($employee->designation)
                    {{ ucwords($employee->designation->name) }}
                @else
                    NA
                @endif
            </td>
            <th class="table-items">Bank Name</th>
            <td class="table-items">{{ ucwords($employee->bank_name) }}</td>
        </tr>
        <tr>
            <th class="table-items">Monthly CTC <span class="currency-font">(₹)</span></th>
            <td class="table-items">
                {{ $salary->monthly_ctc ?? ($employee->ctc ? round($employee->ctc / 12, 2) : 'NA') }}
            </td>
            @if($employee->uan_number)
            <th class="table-items">UAN Number</th>
            <td class="table-items">{{ $employee->uan_number }}</td>
            @else
            <th class="table-items">&nbsp;</th>
            <td class="table-items">&nbsp;</td>
            @endif
        </tr>
        <tr>
            <th class="table-items">Total Days in month</th>
            <td class="table-items">
                {{ \Carbon\Carbon::parse($salary->salary_date)->daysInMonth }}
            </td>
            @if($employee->esic_number)
            <th class="table-items">ESIC Number</th>
            <td class="table-items">{{ $employee->esic_number }}</td>
            @else
            <th class="table-items">&nbsp;</th>
            <td class="table-items">&nbsp;</td>
            @endif
        </tr>
        <tr>
            <th class="table-items">Working Days</th>
            <td class="table-items">{{ $salary->total_days }}</td>
            <th class="table-items">LOP Days</th>
            <td class="table-items">{{ $lopDays }}</td>
        </tr>
        <tr>
            <td colspan=4 style="padding:20px"></td>
        </tr>
        <tr>
            <th class="table-items">Earnings</th>
            <th class="table-items">Amount <span class="currency-font">(₹)</th>
            <th class="table-items">Deductions</th>
            <th class="table-items">Amount <span class="currency-font">(₹)</th>
        </tr>
        @foreach($earnings as $i => $earning)
        <tr>
            <th class="table-items">{{ $earning['label'] }}</th>
            <td class="table-items">{{ $earning['amount'] }}</td>
            <th class="table-items">{{ $deductions[$i]['label'] ?? '' }}</th>
            <td class="table-items">{{ isset($deductions[$i]) ? $deductions[$i]['amount'] : '' }}</td>
        </tr>
        @endforeach
        <tr>
            <th class="p-10" colspan=4></th>
        </tr>
        <tr>
            <th class="table-items">Gross Earnings</th>
            <td class="table-items">
                {{ $grossEarnings }}
            </td>
            <th class="table-items">Gross Deductions</th>
            <td class="table-items">{{ $grossDeductions }}</td>
        </tr>
        <tr>
            <th class="table-items">Net Payout <span class="currency-font">(₹)</th>
            <td class="table-items">{{ $salary->total_salary }}</td>
            <td class="table-items"></td>
            <td class="table-items"></td>
        </tr>
    </table>

    <p style="text-align: center; font-size:12px;">This document is a computer generated, hence signature not required.
    </p>
    </div>
</body>
<!-- content @e -->
