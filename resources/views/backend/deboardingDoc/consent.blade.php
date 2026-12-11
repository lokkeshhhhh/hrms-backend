<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consent Form</title>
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
            <center>To Whomsoever It May Concern </center>
        </h3>
        {{date('d F, Y',strtotime(\Carbon\Carbon::now()))}}
        <br />
        <p>
            This is to give my consent that I, <b>{{ $employee->fullName }}</b> with Employee ID <b>{{ucfirst($employee->employee_id)}}</b> have served as a <b>{{ucfirst($employee->designation->name)}}</b> at Incretive Private Limited. My experience has been satisfactory with the company and I have received all due payments towards full and final settlement for the supplies of material/services by me.
        </p>
        <br />
        <p>
            It is further certified that, I have no other outstanding demand against Incretive Private Limited or it’s subsidiaries, employees, officers and directors, and declare that I have no further claim/demand for whatsoever against the Company.
        </p>
        <br />
        <br />
        <br />
        <div class="sign-div">
            <div class="hr-div">
                Yours faithfully,
                <br />
                <br />
                <br />
                <br />
                {{ $employee->fullName }}
                <br />
                <br />
                Date:
            </div>
        </div>
    </div>
</div>
</body>

</html>