<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JOB APPOINTMENT LETTER</title>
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

<body>
    <div id="header">
        <div class="logo-div">
            <img style="max-width:225px;" src="file://{{ public_path('assets/img/logo-rectangle.png') }}" alt="Global Lancers" />
        </div>
        <div class="contact-div">
            <a href="tel:919529708616"><img src="file://{{ public_path('assets/img/phone-call.png') }}" width="7%"></span> +91 9529 708 616</a>
            <br />
            <a href="www.lancersglobal.com"><img src="file://{{ public_path('assets/img/globe.png') }}" width="7%"><span> www.lancersglobal.com</span></a>
            <br />
            <a href="mailto:info@lancersglobal.com"><img src="file://{{ public_path('assets/img/email.png') }}" width="7%"><span> info@lancersglobal.com</span>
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
        <h3><u>
                <center>JOB APPOINTMENT LETTER</center>
            </u></h3>
        {{$appointmentDate}},
        <br />
        <br />
        <br />
        <b> Dear {{$employeeName}},</b>
        <br />
        <br />
        We, at <b>Incretive Private Limited (The Company)</b>, are pleased to extend this offer of @if($employee->role_id == config('variable.employee_role_id')) employment @else Internship @endif for the position of <b>{{$employee->designation->name}}</b> effective from <b>{{$appointmentDate}}</b>.
        <br />
        <br />
        <b>Tentative Salary Breakdown</b>
        <br />
        <br />
        You will be entitled to an annual compensation of INR {{$fixedSalary}} CTC.
        <br />
        The salary breakdown will be according to the following structure:
        <br />
        <br />
        <table style="width: 100%;">
            <tr>
                <th>Basic Salary</th>
                <td>Rs. {{$salaryBifurcation->basic_salary}}</td>
            </tr>
            <tr>
                <th>House Rent Allowance (HRA)</th>
                <td>Rs. {{$salaryBifurcation->hra}}</td>
            </tr>
            <tr>
                <th>Allowances</th>
                <td>Rs. {{$salaryBifurcation->special_allowance}}</td>
            </tr>
            <tr>
                <th>Amenities</th>
                <td>Rs. {{$salaryBifurcation->cc_allowance}}</td>
            </tr>
        </table>
        <br />
        <b>Increments and Incentives</b>
        <br />
        <br />
        You are entitled to normal increments, which are based on consistency of your performance review and reports along with this the front end will be appraised with an incentive as per targets achieved. @if($employee->role_id == config('variable.employee_role_id')) For satisfactory performance, the salary increment will be considered per year. @endif
        <br />
        <br />
        <b>Termination</b>
        <br />
        <br />
        The Company reserves the right to terminate the @if($employee->role_id == config('variable.employee_role_id'))employment of any employee @else internship of any intern @endif for just cause or any other reasons, at any time without notice and without payment in lieu of notice.
        <br /><br />
        <b>Standard Agreements</b>
        You will be required, as a condition of your @if($employee->role_id == config('variable.employee_role_id')) employment @else internship @endif with <b>Incretive Private Limited (The Company)</b>, to sign the following standard Agreements:
        <ul>
            <li>Copyright Agreement</li>
            <li>Non-Disclosure Agreement</li>
            <li>Non-compete and Non-Solicitation Agreement.</li>
        </ul>
        <br />
        <div style="page-break-after: always;"></div>
        <b>Privacy</b>
        <br />
        <br />
        You are required to observe and uphold all of Incretive Private Limited’s privacy policies and procedures as implemented or varied from time to time. Collection, storage, access to and dissemination of employee personal information will be in accordance with privacy legislation.
        <br />
        <br />
        <b> Interpretation, Amendment and Enforcement</b>
        <br />
        <br />
        This letter agreement supersedes and replaces any prior agreements, representations or understandings (whether written, oral, implied or otherwise) between you and <b>Incretive Private Limited (The Company)</b> and constitutes the complete agreement between you and <b>Incretive Private Limited (The Company)</b> regarding the subject matter set forth herein.
        <br />
        <br />
        We welcome you to our team for a long, successful and mutually rewarding relationship.
        <br />
        <br />
        <b> Welcome Onboard!</b>
        <br />
        <br />
        <div class="sign-div">
            <div class="hr-div">
                Sincerely,
                <br />
                <br />
                <br />
                <!-- {{ucWords($hrManager)}} -->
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
                <br />
                <b>{{$employeeName}}</b>
            </div>
        </div>
    </div>
</div>
</body>

</html>