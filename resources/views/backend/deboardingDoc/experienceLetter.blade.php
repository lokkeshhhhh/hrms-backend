@extends('layouts.letterhead')
@section('title')
Experience Letter
@endsection
@php
$joiningDate = \Carbon\Carbon::parse($employee->joining_date);
$deboardingDate = \Carbon\Carbon::parse($employee->last_working_date);
$employmentDuration = $joiningDate->diff($deboardingDate)->format('%y years %m months');
@endphp
@section('content')
<div class="fs-14">
    <h3>
        <u>
            <center>To Whomsoever It May Concern </center>
        </u>
    </h3>
    <br />
    {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
    <br />
    <p>
        This is to certify that <b>{{ $employee->fullName }}</b> has worked with <b>Incretive Private Limited ("The Company")</b> as <b>@if($employee->designation) {{$employee->designation->name}}@endif</b> for <b>{{ $employmentDuration }}</b> starting from <b>{{date('d F, Y',strtotime($employee->joining_date))}}</b> upto <b>{{date('d F, Y',strtotime($employee->last_working_date))}}</b>.
    </p>
    @if($character == 0)
    <p>
        During @if($employee->gender == 'female') her @else his @endif tenure with <b>The Company</b>, we found <b>{{ $employee->fullName }}</b> to be honest, hardworking & responsible.
    </p>
    @endif
    <p>
        @if($employee->gender == 'female') She @else He @endif has done an exemplary job while working with us & has always maintained professional relations with the team & colleagues.
    </p>
    <p>
        We wish @if($employee->gender == 'female') her @else him @endif all the best in @if($employee->gender == 'female') her @else his @endif future opportunities.
    </p>
    <br />
    <div class="sign-div">
        @include('layouts.hrDiv')
    </div>
</div>
@endsection