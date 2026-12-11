<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Kudos {{ $data['employee_name'] }} ✌️ You've been Promoted to {{ $data['new_designation'] }} Role 🚀</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            background-color:rgb(241, 241, 241);
            font-family: Arial, Helvetica, sans-serif;
            color:rgb(0, 0, 0);
        }

        .container {
            max-width: 700px;
            margin: 30px auto;
            background: #0f172a;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        }

        .header {
            background: linear-gradient(135deg, #2563eb, #1e40af);
            padding: 24px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 600;
            color: #ffffff;
        }

        .content {
            padding: 28px;
        }

        .content p {
            line-height: 1.7;
            margin: 0 0 16px;
            font-size: 14.5px;
            color: #d1d5db;
        }

        .highlight {
            color: #ffffff;
            font-weight: 600;
        }

        .card {
            background: #020617;
            border-radius: 10px;
            padding: 20px;
            margin: 24px 0;
            border: 1px solid #1e293b;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
        }

        .col {
            width: 50%;
            padding: 10px 0;
            font-size: 14px;
        }

        .label {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .value {
            color: #e5e7eb;
            font-weight: 600;
        }

        .footer {
            background: #020617;
            padding: 22px 28px;
            font-size: 13px;
            color: #9ca3af;
        }

        .footer strong {
            color: #e5e7eb;
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- Header -->
        <div class="header">
            <h1>Career Update Information</h1>
        </div>

        <!-- Content -->
        <div class="content">

            <p>Hi <span class="highlight">{{ $data['employee_name'] }}</span>,</p>

            <p>
                Congratulations! 🎉
                We would like to take this opportunity to appreciate your contribution and commitment to the organization.
            </p>

            <p>
                In recognition of your performance, we are pleased to inform you that you have been promoted to the designation of
                <span class="highlight">{{ $data['new_designation'] }}</span>,
                effective from <span class="highlight">{{ $data['effective_cycle'] }}</span>.
            </p>

            <div class="card">
                <div class="row">
                    <div class="col">
                        <div class="label">Department</div>
                        <div class="value">{{ $data['department'] }}</div>
                    </div>
                    <div class="col">
                        <div class="label">Sub-Department</div>
                        <div class="value">{{ $data['sub_department'] }}</div>
                    </div>

                    <div class="col">
                        <div class="label">Annual CTC</div>
                        <div class="value">₹ {{ $data['ctc'] }}</div>
                    </div>
                    <div class="col">
                        <div class="label">Basic Salary</div>
                        <div class="value">₹ {{ $data['basic_salary'] }}</div>
                    </div>
                </div>
            </div>

            <p>
                {{ $data['additional_details'] }}
            </p>

            <p>
                Your new role brings additional responsibilities, and we are confident that you will continue to perform with the same dedication and professionalism.
                We look forward to seeing you grow further and make an even greater impact.
            </p>

            <p>
                Keep your KPIs in focus and continue delivering excellence.
            </p>

            <p>
                Wishing you continued success and growth ahead!
            </p>

        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0;">
                Warm Regards,<br>
                {{ $data['signatory_name'] }}<br>
                {{ $data['signatory_title'] }}<br>
                Global Lancers
            </p>
        </div>

    </div>

</body>
</html>