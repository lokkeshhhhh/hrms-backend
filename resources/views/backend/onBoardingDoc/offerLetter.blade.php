@extends('layouts.letterhead')

@section('title')
JOB OFFER LETTER
@endsection

@section('content')
<div class="fs-16">
    <h3><u>
            <center>JOB OFFER LETTER</center>
        </u></h3>
    {{$offerDate}}
    <br /><br />
    <b>{{$candidateName}},</b>
    <br /><br />
    Congratulations! We are pleased to inform that you have been selected for the position of <b>{{$designation}}</b> at <b>Incretive Private Limited ("Company")</b>. @if($intern) Your Internship will start after the completion of the probation period; a minimum of {{$probationPeriod}} working days period that may extend to a month subjective to your performance in the Company. @endif
    <ul>
        <li> Date of Joining – {{$joiningDate}}</li>
        <li>Reporting Manager – {{$reportingManager}}</li>
        @if($intern && !empty($duration))
        <li>Duration of Internship – {{$duration}}</li>
        @endif
    </ul>
    @if($employee)
    Your job employment will start after completing a probation period of minimum {{$probationPeriod}} working days with the Company which starts from your date of joining i.e. {{$joiningDate}}.
    @endif
    <br />
    <br />
    <b>Position</b>
    <br />
    You agree to work at the Company as <b>{{$designation}}</b> from the effective date as mentioned above. While you are working at the Company, you will not engage in any other employment, consulting or other business activity (whether full-time or part-time) that would create a conflict of interest with the Company. By signing this letter of agreement, you confirm that you have no contractual commitments or other legal obligations that would prohibit you from performing your duties for the Company.
    <br />
    <br />
    @if($employee)
    <b>Salary Breakdown</b>
    <br />
    You will be entitled to an annual compensation of INR {{$fixedSalary}} CTC.
    <br />
    <br />
    <b>Employee Relationship</b>
    @endif
    @if($intern)
    <b> Internship Relationship</b>
    @endif
    <br />
    This is the full and complete agreement between you and the Company on the terms that you are taking this @if($intern) internship offer @else employment offer @endif at your will and you have no objection to work with the Company. Any contrary representations that may have been made to you are superseded by this letter of agreement.
    <br /><br />
    We welcome you to our team for a long, successful and mutually rewarding relationship.
    <br /><br />
    <b>Happy Joining!</b>
    <div class="sign-div">
        <div class="hr-div">
            Sincerely,
            <br />
            <br />
            <br />
            <br />
            <b>{{ucwords(config('variable.hr_name'))}}</b>
            <br />
            HR Manager
            <br />
            Global Lancers
        </div>
        <div class="candidate-div">
            <br />
            <br />
            <br />
            <br />
            <b>{{$candidateName}}</b>
            <br />
            <span class="text-muted">(Signature with date)</span>
        </div>
    </div>
</div>
@endsection