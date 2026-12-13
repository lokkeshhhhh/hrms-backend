@extends('layouts.letterhead')
@section('title')
Relieving Letter
@endsection
@section('content')
@php
$from = date('d F Y', strtotime($employee->joining_date));
$deboardingDate = date('d F Y', strtotime($employee->last_working_date));
$resignationDate = date('d F Y', strtotime($employee->resignation_date));
@endphp
{{--
$type => 1 (Resignation), 0 (Termination)
$noticePeriodType => 0 (Served), 1 (Buyout), 2 (Immediate)
--}}
<div class="fs-14">
    <h3>
        <u>
            <center>To Whomsoever It May Concern </center>
        </u>
    </h3>
    <br />
    <b>Dear {{$employee->fullName}},</b>
    <br />
    <br />
    <b>Lancer ID: {{$employee->employee_id}}</b>
    <br />
    <br />
    @if ($type == 1 && $noticePeriodType == 2)
    <p>
        This is with reference to your Letter of Resignation dated <b>{{$resignationDate}}</b>. We hereby confirm that you have been relieved from the services of <b>Incretive Private Limited ("The Company")</b>, Jaipur effectively from <b>{{$deboardingDate}}</b>.
    </p>
    @else
    <p>
        This is with reference to your Letter of @if ($type == 1) Resignation dated <b>{{$resignationDate}}</b>, @elseif ($type == 0) Termination, @endif @if ($type == 1) we hereby confirm that you have @if ($noticePeriodType == 0) completed your notice period @elseif ($noticePeriodType == 1) bought out your notice period @endif @endif and hence you are relieved from the services of <b>Incretive Private Limited ("The Company")</b>, Jaipur effectively from <b>{{$deboardingDate}}</b>.
    </p>
    @endif
    <p>
        We confirm that you have been working for The Company from <b>{{$from}}</b> till <b>{{$deboardingDate}}</b> as a full-time employee{!! $employee->designation_id ? ', and your designation at the time of leaving The Company was <b>'.$employee->designation->name.'</b>.' : '.' !!}
    </p>
    <p>
        Wishing you all the best in your future endeavours.
    </p>
    <br />
    <div class="sign-div">
        @include('layouts.hrDiv')
    </div>
</div>
@endsection