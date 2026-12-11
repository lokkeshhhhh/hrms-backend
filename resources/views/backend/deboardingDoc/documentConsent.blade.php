@extends('layouts.letterhead')
@section('title')
Department Consent
@endsection
@section('content')
<div class="fs-12">
    <h3>
        <u>
            <center>To Whomsoever It May Concern </center>
        </u>
    </h3>
    <br />
    {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
    <br />
    <p>
        As of <b>{{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}</b>, we at <b>Incretive Private Limited ("The Company")</b> certify that <b>{{ $employee->fullName }}</b>, with the Lancer ID <b>{{strtoupper($employee->employee_id)}}</b>, has no outstanding dues to The Company since the time @if($employee->gender == 'male') he @else she @endif joined The Company. We confirm and acknowledge with utmost certainty that @if($employee->gender == 'male') he @else she @endif has returned all The Company belongings, both digital and physical, and settled any overdue amounts as of the specified date. In case, if there is any gap or discrepancy, or ambiguity then we as the representative of our department are going to be responsible for the same.
    </p>
    <br />
    <table style="width: 100% !important;;">
        <tr>
            <th>Department Name </th>
            <th>Representative Name </th>
            <th>Signature</th>
        </tr>
        <tr>
            <td style="height: 50px">Concerned Department</td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td style="height: 50px">IT Department</td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td style="height: 50px">Accounts Department</td>
            <td></td>
            <td></td>
        </tr>
        <tr>
            <td style="height: 50px">HR Department</td>
            <td></td>
            <td></td>
        </tr>
    </table>
</div>
@endsection