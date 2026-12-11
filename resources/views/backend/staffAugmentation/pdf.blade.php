<!DOCTYPE html>
<html>

<head>
    <title>{{$staff->staff_id}} | {{$staff->name}}</title>
    <link rel="shortcut icon" href="https://lancersglobal.com/assets/img/logo-square-white.png">
    <link href="{{asset('assets/css/bootstrap.min.css')}}" rel="stylesheet">
    <link rel="stylesheet" href="{{asset('assets/gl-icons/glicon.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/css/font-poppins.css')}}">
    <style>
        body {
            color: #455A64;
            background-color: #0A0A0A10;
            font-family: "Poppins";
            line-height: 1.6;
        }
        .projects-section{
            position: relative;
        }
        .projects-section::after {
            content: '';
            position: absolute;
            top:10%;
            left:5%;
            width: 90%;
            height:90%;
            background-image: url("{{asset('assets/img/grey-logo.png')}}");
            background-repeat: no-repeat;
            background-position: center center;
            background-size: contain;
        }

        a {
            text-decoration: none;
            color: #0A0A0A;
            background-color: transparent !important;
        }

        a:hover {
            color: #0A0A0A;
        }

        .contact-info {
            align-items: center;
        }

        .card {
            background-color: #ffffff70;
            border-top: none;
            border-radius: 0px 0px 10px 10px;
        }

        .info-section {
            padding: 0px 40px 20px 40px;
            background-color: #ffffff70;
        }

        .details-section {
            background-color: #EFEFEF;
            padding: 10px 40px;
        }

        .project-section-heading {
            background-color: #042476;
            border-radius: 15px;
            width: 100%;
            color: #fff;
            padding: 10px 10px;
            font-weight: 600;
        }

        .projects-list {
            padding: 5px 10px !important;
        }

        .project-title {
            font-size: 18px;
            font-weight: 600;
        }

        .project-sub-title {
            font-size: 16px;
            font-weight: 500;
        }

        .left-side-border {
            border-left: 4px solid #042476;
        }

        .display-4 {
            color: #042476;
            font-weight: 500;
        }

        .experience-section {
            padding: 10px 10px 0px 0px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="col-12">
            <div class="row">
                <div class="col-4 info-section">
                    <div class="card">
                        <div class="card-inner">
                            <div class="gl-contacts-div">
                                <div class="text-center pt-4">
                                    <img src="{{asset('assets/img/Logo-square-black.png')}}" width="180px">
                                </div>
                                <div class="contact-info pt-3 ps-5">
                                    <i class="icon-phone pe-1" style="color:#042476;"></i>
                                    <a href="tel:9529708616" target="_blank" class="p-0 m-0">+91 95297 08616</a>
                                    </p>
                                    <p>
                                        <i class="icon-GL_message_1 pe-1 fw-bolder" style="color:#042476;"></i>
                                        <a href="mailto:sales@lancersglobal.com" target="_blank" class="p-0 m-0">sales@lancersglobal.com</a>
                                    </p>
                                    <p>
                                        <i class="icon-GL_message_1 pe-1 fw-bolder" style="color:#042476;"></i>
                                        <a href="mailto:hr@lancersglobal.com" target="_blank" class="p-0 m-0">hr@lancersglobal.com</a>
                                    </p>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div class="experience-section">
                        @if(isset($staff->industries))
                        <div class="industries-section pt-4">
                            <h5><span class="left-side-border me-2"></span>Industries Served</h5>
                            <div class="ms-2">
                                {{$staff->industries}}
                            </div>
                        </div>
                        @endif
                        @if(isset($staff->relevant_experience))
                        <div class="industries-section pt-4">
                            <h5><span class="left-side-border me-2"></span>Work Experience</h5>
                            <div class="ms-2">
                                {{$staff->relevant_experience}} Months
                            </div>
                        </div>
                        @endif
                        @if(isset($skills))
                        <div class="industries-section pt-4">
                            <h5><span class="left-side-border me-2"></span>Technical Skills</h5>
                            <div class="skills-list">
                                <ul class="m-0">
                                    @foreach($skills as $skill)
                                    <li>
                                        @foreach($skill as $key=>$item)
                                        @php
                                        $skillList[$key] = ucfirst($item->Skill->name);
                                        @endphp
                                        @endforeach
                                        @php
                                        $skillListString = implode(', ',$skillList);
                                        @endphp
                                        {{$skillListString}}
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        @endif
                        @if(isset($staff->interpersonal_skills))
                        <div class="interpersonal-skill-section pt-4">
                            <h5><span class="left-side-border me-2"></span>Interpersonal Skills</h5>
                            <div class="ms-2">
                                {{$staff->interpersonal_skills}}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="col-8 details-section">
                    <div class="personal-details">
                        <h2 class="display-4 pt-3">{{$staff->name}}</h2>
                        <h5>{{$staff->Designation->name}}</h5>
                        <p class="pt-2 profile-summary">{{$staff->profile_summary}}
                    </div>
                    <div class="projects-section">
                        <h5 class="project-section-heading ps-4">Major Projects</h5>
                        <div class="projects-list ms-3">
                            @foreach($projects as $project)
                            <div class="col-12 pt-1 pb-1">
                                <div class="project-title">
                                    {{$project->name}}
                                </div>
                                <div class="row project-sub-title">
                                    <span class="col-8">{{$project->role}}</span>
                                    <span class="col-4 text-end">{{$project->duration}} Months</span>
                                </div>
                            </div>
                            <div class="col-12 pt-2">
                                {{$project->responsibility}}
                            </div>
                            <hr />
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>