<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('assets/css/dashlite.css?ver=2.4.0') }}">
    <link id="skin-default" rel="stylesheet" href="{{ asset('assets/css/theme.css?ver=2.4.0') }}">
    <style>
        .table-items {
            font-size: 14px;
            border: 1px solid #8094AE;
        }

        .text-center {
            text-align: center;
        }

        .p-3 {
            padding: 1.2rem;
        }

        .pt-5 {
            padding: 2rem;

        }

        .pb-4 {
            padding: 1.6rem;
        }

        .pt-0 {
            padding-top: 0px !important;
        }

        .pb-0 {
            padding-bottom: 0px !important;
        }

        /*! Email Template */
        .email-wraper {
            background: #f5f6fa;
            font-size: 14px;
            line-height: 22px;
            font-weight: 400;
            color: #8094ae;
            width: 100%;
        }

        .email-wraper a {
            color: #6576ff;
            word-break: break-all;
        }

        .email-wraper .link-block {
            display: block;
        }

        .email-ul {
            margin: 5px 0;
            padding: 0;
        }

        .email-ul:not(:last-child) {
            margin-bottom: 10px;
        }

        .email-ul li {
            list-style: disc;
            list-style-position: inside;
        }

        .email-ul-col2 {
            display: flex;
            flex-wrap: wrap;
        }

        .email-ul-col2 li {
            width: 50%;
            padding-right: 10px;
        }

        .email-body {
            width: 96%;
            max-width: 620px;
            margin: 0 auto;
            background: #ffffff;
        }

        .email-success {
            border-bottom: #1ee0ac;
        }

        .email-warning {
            border-bottom: #f4bd0e;
        }

        .email-btn {
            background: #6576ff;
            border-radius: 4px;
            color: #ffffff !important;
            display: inline-block;
            font-size: 13px;
            font-weight: 600;
            line-height: 44px;
            text-align: center;
            text-decoration: none;
            text-transform: uppercase;
            padding: 0 30px;
        }

        .email-btn-sm {
            line-height: 38px;
        }

        .email-header,
        .email-footer {
            width: 100%;
            max-width: 620px;
            margin: 0 auto;
        }

        .email-logo {
            width: 40%;
        }

        .email-title {
            font-size: 13px;
            color: #6576ff;
            padding-top: 12px;
        }

        .email-heading {
            font-size: 18px;
            color: #6576ff;
            font-weight: 600;
            margin: 0;
            line-height: 1.4;
        }

        .email-heading-sm {
            font-size: 24px;
            line-height: 1.4;
            margin-bottom: .75rem;
        }

        .email-heading-s1 {
            font-size: 20px;
            font-weight: 400;
            color: #526484;
        }

        .email-heading-s2 {
            font-size: 16px;
            color: #526484;
            font-weight: 600;
            margin: 0;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .email-heading-s3 {
            font-size: 18px;
            color: #6576ff;
            font-weight: 400;
            margin-bottom: 8px;
        }

        .email-heading-success {
            color: #1ee0ac;
        }

        .email-heading-warning {
            color: #f4bd0e;
        }

        .email-note {
            margin: 0;
            font-size: 13px;
            line-height: 22px;
            color: #8094ae;
        }

        .email-copyright-text {
            font-size: 13px;
        }

        .email-social li {
            display: inline-block;
            padding: 4px;
        }

        .email-social li a {
            display: inline-block;
            height: 30px;
            width: 30px;
            border-radius: 50%;
            background: #ffffff;
        }

        .email-social li a img {
            width: 30px;
        }

        @media (max-width: 480px) {
            .email-preview-page .card {
                border-radius: 0;
                margin-left: -20px;
                margin-right: -20px;
            }

            .email-ul-col2 li {
                width: 100%;
            }

            .email-logo {
                width: 100%;
                padding: 0 !important;
                margin: 0 !important;
            }

            .p-3 {
                padding: 0.9rem;
            }

            .pt-5 {
                padding: 1.5rem;

            }

            .pb-4 {
                padding: 1.2rem;
            }
        }
    </style>
    <title>Timelog Approval Request</title>
</head>

<body>
    <div class="nk-block">
        <div class="card card-bordered">
            <div class="card-inner">
                <table class="email-wraper">
                    <tr>
                        <td class="pt-5">
                            <table class="email-header">
                                <tbody>
                                    <tr>
                                        <td class="text-center pb-4">
                                            <img src="{{ asset('assets/img/logo-rectangle.png') }}" class="email-logo gl-logo" alt="Global Lancers">
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <table class="email-body">
                                <tbody>
                                    <tr>
                                        <td class="p-3 p-sm-5 pb-0">
                                            <p><strong>Hello {{ $employeeName }},</strong></p>
                                            <p>{{ $mBody }}</p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <table class="email-footer">
                                <tbody>
                                    <tr>
                                        <td class="text-center pt-4">
                                            <p class="email-copyright-text">Copyright © {{ \Carbon\Carbon::today()->year }} Global Lancers. All rights reserved.</p>
                                            <p class="fs-12px pt-4">This email was sent to you as a registered member of
                                                <a href="https://lancersglobal.com">lancersglobal.com</a>
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</body>

</html>