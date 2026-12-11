@extends('layouts.letterhead')
@section('content')
<div class="fs-14">
    <h3>
        <u>
            <center>To Whomsoever It May Concern </center>
        </u>
    </h3>
    <br>
    {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
    <br>
    <p>
        This is to certify that <b>{{ $employee->fullName }}</b> has completed @if($employee->gender == 'female') her @else his @endif internship with our organization, <b>Incretive Private Limited ("The Company")</b> as a <b>{{ucfirst($employee->designation->name)}}</b> for a duration of {{$employee->duration}} months.
    </p>
    <p>
        During @if($employee->gender == 'female') her @else his @endif tenure, we found <b>{{ $employee->fullName }}</b> to be hardworking and responsible. @if($employee->gender == 'female') She @else He @endif has handled The Company's operations very effectively.
    </p>
    <p>
        We wish @if($employee->gender == 'female') her @else him @endif the best for his future !!
    </p>
    <br />
    <div class="sign-div">
        @include('layouts.hrDiv')
    </div>
</div>
@endsection