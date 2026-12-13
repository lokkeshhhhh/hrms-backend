<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acknowledgement Letter</title>
</head>
<style>
   #header {
        left: 0px;
        top: -180px;
        right: 0px;
        height: 80px;
        display: flex;
    }

    .logo-div {
        padding-top: 15px;
        width: 70%;
        float: left;
    }

    table,
    tr,
    th,
    td {
        border: 1px solid black;
    }

    th,
    td {
        padding: 5px;
    }

    .contact-div {
        float: right;
        width: 29%;
        line-height: 1.3;
    }

    #footer {
        position: fixed;
        font-size:14px;
        text-align: center;
        left: 0px;
        bottom: -80px;
        right: 0px;
        height: 170px;
        background-color: rgba(255, 255, 255, 0);
    }

    #content {
        margin-bottom: 60px;
    }

    * {
        font-family: 'Montserrat', sans-serif;
        line-height: 1.2;
    }

    body {
        background-image: url('assets/img/grey-logo.png');

        background-repeat: no-repeat;
        background-position: center center;
    }

    html {
        margin: 20px;
        padding: 0;
    }

    a {
        text-decoration: none;
        color: #333;
    }

    #hr {
        border-top: 0.5px solid #8080806d;
        margin-bottom: 5px;
        margin-top: 10px;
    }
    body,
    small {
        text-align: justify;
        border: 1px solid rgba(0, 0, 0, 0.123);
        padding: 25px;
        color: #333 !important;
    }

    .sign-div {
        display: flex;
    }

    .hr-div {
        width: 70%;
        float: left;
    }

    .candidate-div {
        width: 30%;
        float: right;
    }
</style>
@php
    $from = \Carbon\Carbon::parse($employee->joining_date);
    $to = \Carbon\Carbon::parse($employee->last_working_date);
    $diffInMonths = $from->diffInMonths($to);
@endphp

<body>
    <div id="header">
        <div class="logo-div">
            <img style="max-width:225px;" src="file://{{ public_path('assets/img/logo-rectangle.png') }}" alt="Global Lancers" />
        </div>
        <div class="contact-div">
            <a href="tel:919529708616"><img src="file://{{ public_path('assets/img/phone-call.png') }}" width="7%"></span> +91 9529 708 616</a>
            <br />
            <a href="www.lancersglobal.com"><img src="file://{{ public_path('assets/img/globe.png') }}" width="7%"><span>
                    www.lancersglobal.com</span></a>
            <br />
            <a href="mailto:info@lancersglobal.com"><img src="file://{{ public_path('assets/img/email.png') }}" width="7%"><span>
                    info@lancersglobal.com</span>
            </a>
            <br />
        </div>
    </div>
    <div id="hr"></div>
    <div id="footer" style="padding: 0 25px">
        <div id="hr"></div><br />
        <b>INCRETIVE PRIVATE LIMITED</b> <br />
        <span style="font-size: 12px">CIN: U74999RJ2016PTC054956 |
        257 Jagdamba Apartment, Katewa Nagar, New Sanganer Road, Jaipur, Rajasthan, India - 302019</span>
    </div>
    <div id="content">
    <div class="body-div">
        <br />
        <br />

        <h3>
            <u>
                <center>LETTER OF ACKNOWLEDGEMENT</center>
            </u>
        </h3>
        <br />
        {{ date('d F, Y', strtotime(\Carbon\Carbon::now())) }}
        <br />
        <br />

        <p>
            This is to confirm that I, <b>{{  $employee->fullName  }}</b> with
            Lancer ID <b>{{ ucfirst($employee->employee_id) }}</b>, have worked as
            <b>{{ $employee->designation->name }}</b> at <b>Incretive Private Limited (The Company)</b> for
            <b>{{ $diffInMonths }} Months</b> since <b>{{ date('d F, Y', strtotime($from)) }}</b>. I, hereby, state that
            I am satisfied with the experience that I had during my internship period and have explored a new avenue of
            the profession with the Company. I also confirm that I have been duly compensated for my services.
            <br />
            <br />
            I confirm, agree and give my consent to the following points:
        </p>

        <ol>
            <li>
                I have received all the original documents that I submitted while being onboarded at the time of joining
                as an intern in the company. Going forward from now, I understand that the company is no more
                responsible for any compensation or documents’ security.
            </li>
            <br />

            <li>
                I have handed over all the assets according to the asset policy, including, but not limited to my
                laptop, charger, mobile, mouse, keyboard, etc., to the HR department.
            </li>
            <br />

            <li>
                I have deleted all the confidential information, project files, project deliverables, client
                information, client data, and every other information written in the Copyright Agreement. In addition to
                this, I have erased all the emails and correspondence related to my stint at the company, if any, from
                my personal devices and personal email, or from any other personal mode.
            </li>
            <br />

            <li>
                I am legally prohibited from using any of the company's files, projects, or work produced at Incretive
                Pvt. Ltd. (The Company) in my portfolio or personal space as the copyright of these rests with the
                Company. I confirm that all of the company's assets, projects, and deliverables have been handed over to
                the concerned person in charge and the HR department.
            </li>
            <br />

            <li>
                I certify that I have no pending requests or grievances against Incretive Private Limited (The Company)
                or any of its subsidiaries, employees, officers, or directors. Furthermore, I declare that I have no
                additional claims or demands against the Company that may give rise to any legal complication,
                implication, or any legal liability on the Company.
            </li>
            <br />

            <li>
                I will adhere to the company agreements that I duly signed at the time of joining.
            </li>
        </ol>
        <br />
        <div style="page-break-after: always;"></div>
        <br />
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
            @endphp
            @foreach ($projects as $key => $project)
                <tr>
                    <td>{{ $count += 1 }}</td>
                    <td>{{ $project->name }}</td>
                    <td></td>
                    <td></td>
                </tr>
            @endforeach
            <tr>
                <td>{{ $count += 1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>{{ $count += 1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>{{ $count += 1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>{{ $count += 1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>{{ $count += 1 }}</td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </table>
        <br />
        In case of any future clarifications, I will be available at <u>{{ $employee->pri_country_code }}
            {{ $employee->pri_phone_number }}</u>
        @if ($employee->sec_phone_number)
            , <u>{{ $employee->sec_country_code }} {{ $employee->sec_phone_number }}</u>
            @endif and Email : @if ($employee->personal_email)
                {{ $employee->personal_email }}
            @else
                _______________________________________
            @endif
            <br />
            <div class="sign-div">
                <div class="hr-div">
                    <br />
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
                    <br />
                    SIGNATURE
                </div>
            </div>
    </div>
</div>
</body>

</html>
