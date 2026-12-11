<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exit Interview</title>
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
        <h3>
            <center><u>Exit Interview</u></center>
        </h3>
        <p>
            <b>Employee : {{$employee->fullName}} ({{$employee->employee_id}})</b>
            <br />
            <br />
            <b> Date : {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}</b>
            <br />
            <br />
            <b> Interviewer : {{config('variable.hr_name')}}</b>
        </p>
        <br />
        <p>1. Why are you leaving?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>2. Was salary an issue?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>3. Do you feel you were fairly compensated for the position you held?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>4. Did you like/enjoy your job?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>5. Was your job what you expected it to be? If not, how did it differ?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>6. Do you feel you were placed in a position compatible with your skills?  If not, explain.</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>7. Do you think you should have been offered more training/development within the position you held?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <div style="page-break-after: always;"></div>
        <p>8. What was the greatest challenge you faced in your position?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>9. How did you find the morale within your department?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>10. Was there anything the company could have done to improve morale?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>11. What was your supervisor like to work for?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <div style="page-break-after: always;"></div>

        <p>12. Were the working conditions suitable? (i.e. hours, work area, etc.)</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>13. Did you feel you were well informed regarding the company's policies and procedures? If not, why?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>14. Is there anything we could have done differently that may have affected your decision to leave?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
        <br />
        <p>15. Would you reconsider employment with this company?</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <div style="page-break-after: always;"></div>
        <p>16. Additional comments</p>
        <p>
            <br />
            <hr />
            <br />
            <hr />
            <br />
            <hr />
        </p>
        <br />
    <br />
    <br />
    <div class="sign-div">
        <div class="hr-div">
            <br />
            <br />
            <br />
            DATE
        </div>
        <div class="candidate-div">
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