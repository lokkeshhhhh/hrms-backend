<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate</title>
</head>
<style>
    @font-face {
        font-family: 'Kaushan Script';
        src: url('././assets/fonts/KaushanScript-Regular.woff2') format('woff2'),
            url('././assets/fonts/KaushanScript-Regular.woff') format('woff');
        font-weight: normal;
        font-style: normal;
        font-display: swap;
    }

    body {
        background-image: url('././assets/img/Certificate-expanded.jpg');
        background-size: cover;
        background-repeat: no-repeat;
        background-position: center center;
        text-align: center;
        padding: 300px 0px 0px 0px;
    }

    h1 {
        color: #F3B94E;
        font-size: 48px;
        margin: 10px;
        font-weight: 800;
    }

    p {
        font-size: 18px;
        font-weight: 400;

    }

    .date {
        padding: 110px 400px 0px 0px;
    }
</style>

<body>
    <h1 style="font-family: 'Courier New', monospace !important;">{{ $employee->fullName }}</h1>
    <p style="font-family: 'Montserrat', sans-serif !important">for outstanding performance as</p>
    <h2>{{$employee->designation->name}}</h2>
    <p class="date">{{date('d F, Y',strtotime($employee->last_working_date))}}</p>
</body>

</html>