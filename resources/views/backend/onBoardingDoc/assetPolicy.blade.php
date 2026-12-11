<!-- <!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ASSET MANAGEMENT POLICY</title>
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
        257 Jagdamba Apartment, Katewa Nagar, New Sanganer Road, Jaipur, India - 302019</span>
    </div>
    <div id="content">
    <div class="body-div">
        <h3><u>
                <center>ASSET MANAGEMENT POLICY</center>
            </u></h3>

        <b>PURPOSE</b>
        <br>
        Asset Management Policy seeks to outline the guidelines and practices that govern decisions on asset management at Incretive Private Limited (The Company) to ensure that the Company accomplishes its mission of providing high-quality products and resources to flourish. This policy is designed to protect the Company’s resources and assets by establishing a procedure for asset control. The Company is handing over the following sets of devices to <b>{{ $employee->fullName }}</b> having Lancers ID as <b>{{strtoupper($employee->employee_id)}}</b> on <b>{{$issueDate}}</b>.
        <br />
        <br />
        <table style="width: 100%">
            <tr>
                <th>TYPE</th>
                <th>SERIAL NUMBER</th>
                <th> MODEL NUMBER</th>
                <th> GL CODE</th>
                <th>BRAND NAME</th>
            </tr>
            {{-- @foreach($assets as $asset)
            <tr>
                <td>@if($asset->type) {{ucwords($asset->type->name)}} @endif</td>
                <td>{{$asset->serial_number}}</td>
                <td>{{$asset->model_number}}</td>
                <td>{{strtoupper($asset->gl_code)}}</td>
                <td>{{ucwords($asset->brand)}}</td>
            </tr>
            @endforeach --}}
        </table>


        <br />
        <b>DEFINITIONS</b>
        <br />
        “Information Technology (IT) Asset” or “Asset” refers to any hardware, software, electronic devices, Information Technology-based documentation, licenses, and contracts. It includes everything but is not limited to the items mentioned herein below:
        <ul>
            <li>Computer systems - Laptops and desktops</li>
            <li>Mouse, Keyboards, Chargers, Earphones, Headphones, Speakers, Pen-drives</li>
            <li>Printers, Copiers, Multifunction Machines</li>
            <li>Handheld devices</li>
            <li>Networking Equipment: Switches, Routers, Firewalls, Servers</li>
            <li>Cell Phones, Desk Phones & Cordless</li>
            <li>Misc. Hardware, Hard Disk</li>
            <li>Any other machine</li>
        </ul>
        <b>SCOPE</b>
        <br />
        This asset management policy applies to all the assets owned by the Company and it is applicable for all Employees, Interns, and Consultants at the Company.
        <br />
        <br />
        <b>POLICY STATEMENT</b>
        <ul>
            <li>This policy holds valid during the entire employment period with the company.</li>
            <li>The Company reserves the right and ownership of all the assets possessed or procured by the Company.</li>
            <li>When need be, The Company can give the assets to the Employees or Interns to fulfil certain roles and responsibilities and can ask them back at its discretion.</li>
            <li>The Employees or Interns must use the assets of the Company only for the official purpose in the course of their rightful discharge of their duties. The assets of the Company should not be used for the personal use and application.</li>
            <li>The Company’s assets are not supposed to be used for generating, transmitting, corresponding anything that is unlawful or abusive. This may lead to being subject to disciplinary action or may lead to suspension from work or even strict actions as per company policy and Government Laws.</li>
            <li>The responsibility to take proper measures to prevent damage or loss/theft and safeguarding the assets of the Company lies solely on the shoulder of the person who is handling the asset on behalf of the Company.</li>
            <li>In case, if any Asset Casualty occurs, that is if it gets damaged or is lost due to any reason in or outside the premises, the cost of the asset will be recovered from the Employee or Interns.
                <ul>
                    <li>If the asset is new, that is if the issue date of the asset is a year old than the day of casualty, then the Employee or Intern is liable to pay the amount equivalent to the MRP of the Asset.</li>
                    <li>If the Asset is comparatively older than above mentioned point, then the Employee or Intern is liable to pay the amount equivalent to the Evaluated Market Cost of the Asset, evaluated by the Company.</li>
                    <li>While working or handling the asset, if the Asset is damaged then the employee is supposed to bear 50% repairing cost for the same except for the battery of the device.</li>
                    <li>If due to any reason, the asset handled by the employee is not working then he or she is responsible for not being operational for those days and the Company has all rights to mark those days as leaves.</li>
                </ul>
            </li>
            <li>If the device is lost or damaged by the employee, he is entirely responsible for all the ongoing and past projects’ assets, database, files and other important things that were in his or her device. The employee will be solely responsible to compensate for the same as per the terms and policies made by the client.</li>
            <li>The company reserves the sole right to cancel the eligibility to have a company asset at any time without giving any prior notice.</li>
            <li>Upon termination or resignation, the Employees or Interns are supposed to hand over the Company’s assets back to the IT Team or the HR Department.</li>
        </ul>

        <br />
        </b>
        <b> In signing below, I understand and agree to the terms and conditions mentioned in the above Policy. I acknowledge that while I am working for Incretive Private Limited, I will take proper care of all the company’s equipment that I am entrusted with. I further understand that upon separation or long leaves, I will return all the company’s assets in proper working order and also will be held financially responsible for lost or damaged assets. The failure to return assets will be considered theft and the Company have all the rights to take the legal move. I will be responsible for handling the asset that has been handover to me by the Company.</b>

        <br />
        <br />
        <br />
        <br />
        <br />
        <br />
        {{strtoupper($employee->fname)}} {{strtoupper($employee->lname)}}
    </div>
</div>
</body>

</html> -->
@extends('layouts.letterhead')
@section('title')
ASSET MANAGEMENT POLICY
@endsection
@section('content')
<div class="fs-12">
    <h3>
        <u>
            <center>ASSET MANAGEMENT POLICY</center>
        </u>
    </h3>
    The Asset Management Policy ("Policy") governs the acquisition, utilisation, maintenance, and disposal of assets owned or procured by Incretive Private Limited ("Company"). It outlines the guidelines and procedures to ensure the effective management and protection of company resources in accordance with legal and regulatory requirements.
    <br>
    <br>

    <b>1. PURPOSE</b>
    <br>
    The purpose of this Policy is to establish clear procedures for asset control to safeguard company resources, promote accountability, and support the achievement of the Company's mission. By adhering to this Policy, the team is expected to uphold the highest standards of asset management practices.
    <br>
    <br>
    This Policy is applicable to all devices that are currently assigned or will be assigned to <b>{{strtoupper($employee->fullName)}}</b> (The "Receiving Party"), having Lancers ID as <b>{{strtoupper($employee->employee_id)}}</b>, during the entire tenure of their employment. The details of these devices can be accessed on the Company's official dashboard. As on from <b>{{$issueDate}}</b>, The Receiving Party legally agrees and gives {{ $employee->gender == 'female' ? 'her' : 'his' }} consent to abide by each pointer of this policy.
    <br>
    <br>

    <b>2. DEFINITIONS</b>
    <br>
    - "Information Technology (IT) Asset" or "Asset" refers to any hardware, software, electronic devices, documentation, licenses, and contracts owned or procured by the Company.<br>
    - Assets include but are not limited to, computer systems (laptops, desktops), peripherals (mouse, keyboard, chargers), networking equipment (switches, routers, servers), handheld devices, and miscellaneous hardware or machinery.
    <br>
    <br>
    <b>3. SCOPE</b>
    <br>
    This Policy applies to all assets owned by the Company and is binding on all employees, interns, contract hires, freelancers, consultants, and all those who are associated with the Company. It encompasses the entire lifecycle of assets, from acquisition to disposal, and applies to all activities related to asset management within the Company.
    <br>
    <br>

    <b>4. POLICY STATEMENT</b>
    <br>
    The Company asserts its ownership and control over all assets possessed or procured by it. Employees, interns, contract hires, freelancers, consultants may be entrusted with company assets to fulfill their roles and responsibilities, subject to the Company's discretion. The following principles govern asset usage:
    <br>
    <br>
    - The Company reserves the right and ownership of all the assets possessed or procured by the Company.<br>
    - Assets shall be used exclusively for official purposes in the course of the rightful discharge of job duties. Personal use of company assets is strictly prohibited.<br>
    - Assets shall not be used for any unlawful or abusive activities. Any such misuse may result in disciplinary action, suspension, or termination in accordance with company policy and relevant laws.<br>
    - Individuals entrusted with company assets are responsible for the proper care, maintenance, and safekeeping of the assets. Measures shall be taken to prevent damage, loss, or theft of assets.<br>
    - In case of asset casualty, including damage or loss, the responsible individual shall be liable for compensation as outlined in this Policy.<br>
    <br>

    <b>5. CONSEQUENCES OF NON-COMPLIANCE AND DAMAGE</b>
    <br>
    In case, any Asset Casualty occurs, that is if it gets damaged or is lost due to any reason in or outside the premises, the cost of the asset will be recovered from The Receiving Party.
    <br>
    <br>
    <b>5.1 Value of Asset:</b>
    <br>
    - If the issue date of the asset is less than a year older than the day of casualty, then The Receiving Party is liable to pay the amount equivalent to the value of the Asset as defined at the time of issue.
    <br>
    - If the Asset is comparatively older than above mentioned point, then The Receiving Party is liable to pay the amount equivalent to the Evaluated Market Cost of the Asset, evaluated by the Company at a depreciated amount of 7.5% per year.
    <br>
    <br>
    <b>5.2 Damage to Assets:</b>
    <br>
    - In the event of operational damage, defined as any impairment affecting the functional integrity or performance of the asset during its intended use, the responsible employee shall bear 50% of the repair costs.
    <br>
    - Liquid damage, resulting from exposure to moisture or fluids or spillage of liquid on the asset, shall render the employee liable for 100% of the repair costs.
    <br>
    - Screen damage, encompassing any impairment or malfunction of the visual display component of the asset, shall necessitate the employee covering 100% of the repair costs.
    <br>
    - Body Damage or Accidental damage or short-circuiting, resulting from unforeseen events or electrical malfunctions, shall require the employee to bear 100% of the repair costs.
    <br>
    - Loss or theft of assets shall result in the employee being accountable for 100% of the
    asset's value, alongside an additional amount for data and client compensation.
    <br>
    - Unauthorized sale of assets shall impose 200% financial responsibility on the employee,
    coupled with data and client compensation.
    <br>
    - Failure to return assets post-resignation or termination shall necessitate the employee to
    compensate 200% of the asset's value, along with data and client compensation,
    potentially leading to legal action for theft.
    <br>
    - Delays in asset return shall incur a penalty of INR 500 per day from the last working day.
    <br>
    <br>
    <b>5.3 Accidental Damage:</b>
    <br>
    - Repair costs for accidental damage, including body/screen damage, unauthorized
    opening, or missing parts, shall be deducted from the employee's salary or at the time of
    Full and Final settlement (FnF).
    <br>
    - Liquid spillage repair costs shall also be deducted from the employee's salary or at the
    time of FnF.
    <br>
    - Employee responsibility for non-operational assets leading to loss of productivity, such
    as prolonged downtime or inability to perform job duties, shall result in the Company
    marking those days as leave.
    <br>
    <br>
    <b>5.4 Liability and Indemnification:</b>
    <br>
    - The Receiving Party shall be solely responsible for any damage, loss, or impairment
    incurred by the asset during their possession, regardless of whether such damage or
    loss is caused by the actions of other employees or others.<br>
    - The Receiving Party hereby agrees to indemnify and hold the Company harmless
    against any claims, liabilities, damages, or expenses arising out of or related to the
    misuse, damage, or loss of company assets.
    <br>
    <br>

    <b>6. REMOTE ASSET HANDLING CLAUSE</b>
    <br>
    <br>
    <b>6.1 Acquisition of Assets for Remote Employees:</b>
    <br>
    - Employees working from home shall be required to either come to the office to
    collect the assigned assets or bear the logistics costs for the delivery of such
    assets to their home location.
    <br>
    - The Receiving Party shall be held responsible for any damage incurred to the
    assets during the transit process and must report any such damage immediately
    upon receipt.
    <br>
    <br>
    <b>6.2 Return of Assets Upon Employment Completion or Termination:</b>
    <br>
    - In the event of employment completion or termination, the employee is obligated
    to return all company assets in working condition to the designated company
    office by visiting and completing their last formalities with the Company.
    <br>
    - Failure to return the assets in proper working condition shall result in the repair or replacement costs being deducted from the employee's salary or at the time of Full and Final settlement (FnF).
    <br>
    - If the return of the assets is delayed beyond the stipulated period, the Company
    reserves the right to initiate legal action against the employee.
    <br>
    <br>
    <b>6.3 Financial Liability for Damage:</b>
    <br>
    -
    The employee shall be solely responsible for any damage or loss of company
    assets while they are in their possession, including those caused by transit,
    misuse, or negligence.
    <br>
    -
    Any costs associated with the repair or replacement of damaged assets shall be
    deducted from the employee's salary or other dues during the Full and Final
    settlement process.
    <br>
    <br>
    <b>6.4 Legal Implications for Non-Compliance:</b>
    <br>
    -
    Employees who fail to comply with the asset return procedures or who delay the
    return of company assets beyond the stipulated period shall be subject to legal
    action, which may include claims for compensation and other legal remedies
    available to the Company
    <br>
    <br>
    Employees working remotely are expected to adhere strictly to this clause to ensure the proper management and protection of company assets. Non-compliance may result in financial liabilities, disciplinary actions, and legal consequences
    <br>
    <br>

    <b>7. RETURN PROCEDURE</b>
    <br>
    Upon resignation or termination, The Receiving Party is mandated to visit the office and return all company assets to the designated department or personnel. Failure to comply with return procedures may result in loss of security deposit and salaries, hefty penalties and/or may lead to disciplinary action.
    <br>
    <br>
    <b>8. REVIEW AND AMENDMENT</b>
    <br>
    This Policy shall be periodically reviewed to ensure its effectiveness and compliance with legal and regulatory requirements. Amendments or revisions may be made as necessary, with due consideration to industry standards and best practices.
    <br>
    <br>
    <b>9. GOVERNING LAW</b>
    <br>
    This Policy shall be governed by and construed in accordance with the laws of Jaipur Jurisdiction. Any disputes arising out of or in connection with this Policy shall be subject to the exclusive jurisdiction of the courts of Jaipur Jurisdiction.
    <br>
    <br>
    <b>10. ACKNOWLEDGEMENT</b>
    <br>
    The Receiving Party hereby confirms and agrees to abide by all current and future amendments to this Asset Management Policy. The Receiving Party acknowledges that any such amendments will be accessible through the Company's official channels, and it is The Receiving Party's responsibility to review and comply with the most current version of the Policy.
    <br>
    <br>
    By signing below, I acknowledge that I have read, understood, and agree to comply with the Asset Management Policy of Incretive Private Limited. I understand the consequences of non-compliance and the obligations regarding the proper handling and return of company assets.
    <br>
    <br>
    <br>
    <div class="sign-div">
        <div class="hr-div">
            <br>
            <br>
            <br>
            <b>{{ strtoupper($employee->fullName) }}</b>
            <br>
            <b>{{ $issueDate }}</b>
        </div>
    </div>
</div>
@endsection