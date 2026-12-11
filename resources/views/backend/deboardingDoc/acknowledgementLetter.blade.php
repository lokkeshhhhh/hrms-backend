@extends('layouts.letterhead')
@section('content')
@php
$from = \Carbon\Carbon::parse($employee->joining_date);
$to = \Carbon\Carbon::parse($employee->deboarding_date);
$employmentDuration = $from->diff($to)->format('%y years %m months');
@endphp
<div class="fs-12">
    <h3>
        <u>
            <center>LETTER OF ACKNOWLEDGEMENT</center>
        </u>
    </h3>
    <br />
    {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
    <br />
    <p>
        This is to confirm that I, <b>{{ $employee->fullName }}</b> with Lancer ID <b>{{ucfirst($employee->employee_id)}}</b>, have worked as <b>{{$employee->designation->name}}</b> at <b>Incretive Private Limited ("The Company")</b> for <b>{{ $employmentDuration }}</b> since <b>{{date('d F, Y',strtotime($from))}}</b>. I, hereby, state that I am satisfied with the experience that I had during my employment period and have explored a new avenue of the profession with The Company. I also confirm that I have been duly compensated for my services.
        <br />
        <br />
        I confirm, agree and give my consent to the following points:
    </p>
    <ol>
        <li>
            I have received all the original documents that I submitted while being onboarded at the time of joining as an employee in The Company. Going forward from now, I understand that The Company is no more responsible for any compensation or documents’ security.
        </li>
        <br />
        <li>
            I have handed over all the assets according to the asset policy, including, but not limited to my laptop, charger, mobile, mouse, keyboard, etc., to the HR department.
        </li>
        <br />
        <li>
            I have deleted all the confidential information, project files, project deliverables, client information, client data, and every other information written in the Copyright Agreement. In addition to this, I have erased all the emails and correspondence related to my stint at The Company, if any, from my personal devices and personal email, or from any other personal mode.
        </li>
        <br />
        <li>
            I am legally prohibited from using any of The Company's files, projects, or work produced at The Company in my portfolio or personal space as the copyright of these rests with The Company. I confirm that all of The Company's assets, projects, and deliverables have been handed over to the concerned person in charge and the HR department.
        </li>
        <br />
        <li>
            I certify that I have no pending requests or grievances against The Company or any of its subsidiaries, employees, officers, or directors. Furthermore, I declare that I have no additional claims or demands against The Company that may give rise to any legal complication, implication, or any legal liability on The Company.
        </li>
        <br />
        <li>
            I will adhere to The Company agreements that I duly signed at the time of joining.
        </li>
    </ol>
    <br />
    <table style="width: 100% !important;;">
        <tr>
            <th style="width: 5%;">#</th>
            <th style="width:25%">Name of the Project</th>
            <th>Files and Assets</th>
            <th style="width: 20%;">Acknowledgement</th>
        </tr>
        @php
        $count = 0;
        $projectCount = count($projects);
        $additionalRowCount = 8 - $projectCount;
        @endphp
        @foreach($projects as $key=>$project)
        <tr>
            <td>{{$count+=1}}</td>
            <td>{{$project->name}}</td>
            <td></td>
            <td></td>
        </tr>
        @endforeach
        @if($projectCount < 8)
        @for($i = 1; $i <= $additionalRowCount; $i += 1)
        @php
        $count+=1;
        @endphp
        <tr>
            <td>{{ $count }}</td>
            <td></td>
            <td></td>
            <td></td>
        </tr>
        @endfor
        @endif
    </table>
    <br>
    In case of any future clarifications, I will be available at <u>+{{$employee->pri_country_code}} {{$employee->pri_phone_number}}</u> @if($employee->sec_phone_number) , <u>+{{$employee->sec_country_code}} {{$employee->sec_phone_number}}</u> @endif and Email : @if($employee->personal_email) {{$employee->personal_email}} @else _______________________________________ @endif
    <br />
    <div class="sign-div">
        <div class="hr-div">
            <br />
            <br />
            <br />
            <br />
            DATE
        </div>
        <div class="candidate-div">
            <br />
            <br />
            <br />
            <br />
            {{ strtoupper($employee->fullName) }}
        </div>
    </div>
</div>
@endsection