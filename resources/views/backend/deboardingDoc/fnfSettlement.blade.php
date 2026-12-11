@extends('layouts.letterhead')
@section('content')
<div class="fs-14">
    <h3>
        <u>
            <center>Full and Final Settlement</center>
        </u>
    </h3>
    {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
    <br />
    <p>
        This is to certify that, I <b>{{ $employee->fullName }}</b> with Lancers ID <b>{{ucfirst($employee->employee_id)}}</b> no outstanding or pending dues towards <b>Incretive Private Limited ("The Company")</b> as of and till <b>{{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}</b>.
        The Company confirms that @if($employee->gender == 'female') she @else he @endif has submitted and deposited all The Company’s belongings (Digital & Physical) and the account has been settled as of the mentioned date.
        <br />
        <br />
        In addition to this, The Company does not owe anything (monetary or otherwise) and is not liable to address any requests or grievances directed towards The Company, its subsidiaries, employees, officers, or directors. Furthermore, he/she does not have any further claims or demands against The Company that could potentially result in legal complexities, implications, or liability for The Company.
    </p>
    <br />
    <br />
    <br />
    <div class="sign-div">
        @include('layouts.hrDiv')
        <div class="candidate-div">
            <br />
            <br />
            {{ $employee->fullName }}
        </div>
    </div>
</div>
@endsection