<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title')</title>
</head>
<style>
  #header {
    left: 0px;
    right: 0px;
    height: 60px;
    display: flex;
  }

  .logo-div {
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
    line-height: 1.5;
    font-size: 12px;
  }

  #footer {
    position: fixed;
    font-size: 14px;
    text-align: center;
    left: 0px;
    bottom: 0px;
    right: 0px;
    height: 80px;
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

  .text-muted {
    color: #333;
    font-size: 0.75rem;
  }

  .hr {
    border-top: 0.5px solid rgba(0, 0, 0, 0.2);
    margin-bottom: 5px;
    margin-top: 10px;
  }

  body,
  small {
    text-align: justify;
    border: 1px solid rgba(0, 0, 0, 0.2);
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

  .align-middle {
    vertical-align: middle !important;
  }

  .fs-14 {
    font-size: 14px !important;
  }

  .fs-12 {
    font-size: 12px !important;
  }

  .fs-16 {
    font-size: 16px !important;
  }

  .page-break {
    page-break-after: always;
  }
</style>

<body>
  <div id="header">
    <div class="col-6">
      <div class="logo-div">
        <img style="max-width:225px;" src="file://{{ public_path('assets/img/logo-rectangle.png') }}" alt="Global Lancers" />
      </div>
    </div>
    <div class="col-6">
      <div class="contact-div">
        <div style="margin-bottom: 2px;">
          <a href="tel:919529708616">
            <img src="file://{{ public_path('assets/img/phone-call.png') }}" width="12px" height="12px" class="align-middle">
            <span>&nbsp;+91 9529 708 616</span>
          </a>
        </div>
        <div style="margin-bottom: 2px;">
          <a href="www.lancersglobal.com">
            <img src="file://{{ public_path('assets/img/globe.png') }}" width="12px" height="12px" class="align-middle">
            <span>&nbsp;www.lancersglobal.com</span>
          </a>
        </div>
        <div>
          <a href="mailto:info@lancersglobal.com">
            <img src="file://{{ public_path('assets/img/email.png') }}" width="12px" height="12px" class="align-middle">
            <span>&nbsp;info@lancersglobal.com</span>
          </a>
        </div>
      </div>
    </div>
  </div>
  <div class="hr" style="padding:0 100;"></div>
  <div id="footer" style="padding: 0 25px">
    <div class="hr"></div><br />
    <b>INCRETIVE PRIVATE LIMITED</b> <br />
    <span class="fs-12">CIN: U74999RJ2016PTC054956 |
      257 Jagdamba Apartment, Katewa Nagar, New Sanganer Road, Jaipur, Rajasthan, India - 302019</span>
  </div>
  <div id="content">
      @yield('content')
  </div>
</body>

</html>