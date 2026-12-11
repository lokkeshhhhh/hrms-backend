<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AGREEMENT</title>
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
            <a href="www.lancersglobal.com"><img src="file://{{ public_path('assets/img/globe.png') }}" width="7%"><span>
                    lancersglobal.com</span></a>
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
            <h3><u>
                    <center>AGREEMENT</center>
                </u></h3>
                <br />
            This Agreement (the "Agreement") is entered into by and between <b>INCRETIVE PRIVATE LIMITED</b> (the "Company")
            having its principal office at <b>257 Jagdamba Apartment, KATEWA NAGAR, NEW SANGANER ROAD, JAIPUR, RAJASTHAN, INDIA – 302019</b>
            and <b>{{ strtoupper($employee->fullName) }} {{ strtoupper($employee->lname) }}</b> (“Receiving Party”), having its
            permanent residential address at <b>{{ strtoupper($employee->address) }}, {{ strtoupper($employee->city) }},
                {{ strtoupper($employee->state) }}, {{ strtoupper($employee->country) }},{{ $employee->zip_code }} </b> Both
            the Company and the Receiving Party are collectively called as “Parties”. By signing, the Receiving Party
            willingly accepts each and every term and condition written in this Agreement and agrees for the same.
            <br />
            <br />
            You agree to work at Incretive Private Limited as an <b>{{ ucfirst($employee->Designation->name) }}</b> from
            <b>{{ date('d-m-Y', strtotime($employee->joining_date)) }}</b>. This is the full and complete agreement between
            you and Incretive Private Limited on the terms that you are taking this employment offer at your will and you
            have no objection to work with the Company. Any contrary representations that may have been made to you are
            superseded by this letter agreement.
            <br />
            <br />
            <b>1. COPYRIGHT</b>
            <br />
            <br />
            This Copyright has the purpose to grant and transfer all the commercial and exclusive rights of an original work
            by the Receiving Party, to use, reproduce, copy, licence and distribute or to carry any other economic,
            promotional or legal activities, to Incretive Private Limited. In addition, <b>this Agreement refrains the
                Receiving Party to use, produce, copy, licence and distribute or to carry any other economic, promotional or
                legal activities to the original work.</b> Whereas the Company owns the copyright to all “the work of the
            Receiving Party already done, doing or to be done for the Company” (the 'Work') from the date of Agreement, and
            refrain the Receiving Party permission to reproduce and use the Work. In Consideration of the mutual covenants
            and promises set forth in this Agreement, the Company and the Receiving Party agree as follows:
            <br />
            <br />
            <b>A.1 Nature of Rights</b>
            <br />
            The Receiving Party grants the Company the exclusive right to publish, republish, use, reuse, and reproduce,
            copy, licence and distribute or to carry any other economic, promotional or legal activities on the Work in the
            formats agreed upon herein. This right includes the power to incorporate the Work into other pre-existing
            compositions, present compilations or Company’s portfolio, and to use the Work in future compilations.
            <br />
            <br />
            <b>A.2 Use of Work Information</b>
            <br />
            The Receiving Party agrees not to voluntarily disclose any private, confidential or personal information of the
            work, to anyone without the Company’s prior consent.
            <br />
            <br />
            <b>A.3 Permitted Format</b>
            <br />
            This Agreement shall extend to all the present and future media formats. The above rights include the right to
            make technical modifications to the Work in order to display it in the agreed upon media and formats to the
            Company.
            <br />
            <br />
            <b>A.4 Modifications to The Work</b>
            <br />
            The Receiving Party agrees to allow the Company to modify or edit the Work solely at its own discretion. It
            includes all kinds of changes to the work, without any limitation.
            <br />
            <br />
            <b>A.5 Warranty and Indemnification</b>
            <br />
            The Receiving Party affirms that the Work is original and the Receiving Party is the sole author and owner of
            the copyright. The Receiving Party agrees to transfer all the rights to the Company and also agree to the fact
            that the Receiving Party will not publish, present, use or modify the Work for any purpose without the
            permission of the Company. Furthermore, the Receiving Party understands that he or she will be fully liable if
            the Receiving Party fails to follow this Agreement or goes violent or indulges into the practices that affect
            the reputation and integrity of the Company. <b>The Receiving Party, hereby, agrees to indemnify the Company and
                any of its operators of any loss, damage, penalties, legal actions, or claims incurred as a result of
                breaching this Agreement.</b> In case, the work given by the Receiving party is not original and is claimed
            by some other individuals then The Company shall take the legal actions.
            <br />
            <br />
            <b>A.6 Handling Copyright Infringement</b>
            The Company expects its employees to be responsible consumers of copyrighted materials and encourage employees
            to educate their peers on copyright compliance. If Receiving Party witnesses a potential copyright infringement,
            must bring the matter to the attention of the individual as well as to the Company.
            <br />
            <br />
            <b>2. NON-COMPETITION & NON-SOLICITATION</b>
            <br />
            <br />
            In consideration, both the Parties agree as follows:
            <br />
            <br />
            <b>B.1 RESTRICTIVE COVENANTS:</b>
            <br />
            <br />
            <b>1. Definitions:</b>
            <br />
            <br />
            1. “Business of the Company” means the highly competitive business of developing, manufacturing, marketing,
            distributing, and/or selling or anything being innovated or invented as service or product in Incretive Private
            Limited.
            <br />
            <br />
            2. “Competitive Business(es)” include any firm, partnership, joint venture, corporation and/ or any other entity
            and/or person, and/or any licensee of such entity, that develops, manufactures, markets, distributes, and/or
            sells any of the products or services.
            <br />
            <br />
            3. Your “Job Duties” are those duties which are prescribed by the company from time-to time reasonably during
            the period of your employment with the Company.
            <br />
            <br />
            4. “Customers” means any firm, partnership, corporation and/or any other entity and/or person that purchased or
            purchases or will purchase any of the products or services from the Company.
            <br />
            <br />
            5. “Customer Prospects” means any firm, partnership, corporation and/or any other entity and/or person shows
            interests by any means and is reasonably expected by the Company to purchase any of the products or services
            from the Company.
            <br />
            <br />
            6. “Vendors” means any individual and/or entity that provides goods and/or services to the Company.
            <br />
            <br />
            7. “Material Contact” means personal contact or the supervision of the efforts of those who have direct personal
            contact with Customers, Customer Prospects, or Vendors in an effort to initiate or further a business
            relationship between the Company and such Customers, Customer Prospects, or Vendors.
            <br />
            <br />
            8. “Confidential Information” means information about the Company and its Customers, Customer Prospects, and/or
            Vendors that is not generally known outside of the Company, about which you will learn of in connection during
            your employment in the Company.
            <br />
            <br />
            Confidential Information may include, without limitation:
            <br />
            <ul>
                <li>The terms of this agreement, except as necessary to inform a subsequent receiving party of the
                    restrictive covenants contained herein and/or your attorney, spouse, or professional tax advisor only on
                    the condition that any subsequent disclosure by any such person shall be considered a disclosure by you
                    and a violation of this agreement.</li>
                <li>The company’s business policies, finances, framework, blueprints and business plans.</li>
                <li>The company’s financial projections, including but not limited to, annual sales forecasts and targets
                    and any computation(s) of the market share of customers and/or customer prospects.</li>
                <li>Sales information relating to the company’s products and services roll-out.</li>
                <li>Customised software, marketing tools, and/or supplies that you will be provided access to by the company
                    and/or will create.</li>
                <li>The identity or information or data of the company’s customers, customer prospects, and/or vendors
                    (including names, addresses, electronic mail addresses, and telephone numbers of customers, customer
                    prospects, and/or vendors).</li>
                <li>Any list(s) of the company’s customers, customer prospects, and/or vendors.</li>
                <li>The account terms and pricing upon which the company obtains products and services from its vendors.
                </li>
                <li>The account terms and pricing of sales contracts between the company and its customers.</li>
                <li>The proposed account terms and pricing of sales contracts between the company and its customer
                    prospects.</li>
                <li>The identity or information of the company’s employees and other business contacts of the company.</li>
                <li>The processes, work methodologies, SOPs, techniques, methods, and strategies by which the company
                    develops, manufactures, markets, distributes, and/or sells any of the products or services.</li>
            </ul>
            <br />
            9. “Proprietary Rights” means any and all inventions, discoveries, developments, methods, processes,
            compositions, works, supplier and customer lists (including information related to the generation and updating
            thereof), concepts, and ideas (whether or not patentable or copyrightable) conceived, made, developed, created,
            or reduced to practice by the Receiving Party (whether at the request or suggestion of the Company or otherwise,
            whether alone or in conjunction with others, and whether during regular hours of work or otherwise) during your
            employment, which may be directly or indirectly useful in, or related to, the Business of the Company or any
            business or products contemplated by the Company while you are an intern, employee, officer, partner or director
            of the Company.
            <br />
            <br />
            <b>
                Declarations and Commitments:
            </b>
            <br />
            <br />
            1. <b>The Receiving Party also agrees to return all property in your possession at the time of the termination
                of the employment with the Company, including but not limited to all the documents, deliverable files,
                project outcomes and results, data and inferences, records, tapes, and other media of every kind and
                description relating to the Business of the Company and its Customers, Customer Prospects, and/or Vendors,
                and any copies, in whole or in part, whether or not prepared by you, all of which shall remain the sole and
                exclusive property of the Company.</b> To the extent the Receiving Party maintains Confidential Information
            and/or Trade Secrets in electronic form on any computers or other electronic devices owned by you, <b>you agree
                to irretrievably delete all such information and to confirm the fact of deletion of the above mentioned list
                in writing within three (3) calendar days following termination of employment with the Company for any
                reason.</b>
            <br />
            <br />
            2. The Receiving Party covenant and agrees that, during the term of his or her employment with the Company and
            after the termination, regardless of the reason, he or she will not, directly or indirectly, anywhere, on behalf
            of any Competitive Business perform the same or substantially the same Job Duties and will not, directly or
            indirectly, solicit or attempt to solicit any business from any of the Company’s Customers, Customer Prospects,
            or Vendors with whom you had Material Contact during your employment with the Company.
            <br />
            <br />
            3. The Receiving Party assures to agree that all the Proprietary Rights that may be directly or indirectly
            useful in or related to the Business of the Company will not be violated in any manner at your end.
            <br />
            <br />
            4. The Receiving Party commits and declares that he or she will safeguard and will not disclose or reveal the
            Company’s Confidential Information, during and after the employment term, irrespective of any situation and
            circumstances to ensure the integrity of the Company. In case the Receiving Party fails to do so, then he or she
            agrees to pay heavy penalty charges and the Receiving Party allows the Company to take legal actions against
            him/ her.
            <br />
            <br />
            <br />
            <b>B.2 NON-SOLICITATION:</b>
            <br />
            The Receiving Party also covenant and agree that during and after the term of your employment with the Company
            and after the termination thereof, regardless of the reason, you will not, directly or indirectly, on your own
            behalf or on behalf of or in conjunction with any person or legal entity, recruit, solicit, or induce, or
            attempt to recruit, solicit, or induce, any clerical or non-clerical employee of the Company with whom you had
            personal contact or supervised while performing your Job Duties, to terminate the employment with the Company.
            You understand and agree that the Company may terminate your employment at any time for any or no reason.
            <br />
            <br />
            <b> B.3 NON-COMPETITION</b>
            <br />
            In the course of your employment with the Company, you will be providing services to customers or clients of
            Incretive Private Limited during which process you would be handling sensitive information including but not
            limited to key customers of the Company, competitor information, customer sensitive information (‘Confidential
            Information’). The Receiving Party acknowledges and recognizes that Confidential Information available to him/
            her, if leaked, would cause irreparable harm to the Company and its protection is of utmost importance to the
            Company. The Receiving Party confirms that for a period of Ten (10) years after separation of your employment
            from the Company (irrespective of the circumstances of or the reason for the separation), you will not accept
            any offer of employment from a customer or client or vendor with whom you have interacted or worked in a
            professional capacity representing the Company during your employment.
            <br />
            <br />
            <b>3. INTERNSHIP TERMS</b>
            <br />
            <br />
            Parties agree on the following terms:
            <br />
            <br />
            <b>1. GENERAL TERMS</b>
            <br />
            <ul>
                <li>The Receiving Party agrees to undertake the complete responsibility of the efficient completion of the
                    projects assigned to him/ her. The Receiving Party is supposed to strictly follow the instructions and
                    guidelines of the Managers and the Director of the Company regarding the Projects and its processes.
                </li>
                <li>Once the project is assigned to the Receiving Party, he or she cannot step back from completing the
                    project and cannot deny the updates and delivery of the same when asked by the Manager or Director of
                    the Company.</li>
                <li>The Receiving Party agrees to the fact that the methodology, facts, stats or any other information
                    provided or discussed by the Company is highly confidential and they are not supposed to leak it to
                    anyone in any form.</li>
                <li>The Receiving Party will always be answerable to the Company and is supposed to report in regular
                    intervals of time, when asked by the Managers in order to complete the projects efficiently.</li>
                <li>Only the Company reserves all the rights to sell and hold the copyrights of the work which has been done
                    during the projects or delivered by the Receiving Party at the end of the projects and the Receiving
                    Party is required to submit all the files and work associated with the projects to the Company within a
                    7 day period of the completion.</li>
                <li>The Receiving Party agrees that they will not make an attempt to connect, directly or indirectly or via
                    any physical or digital means, with the client and in no case will divert the client of the Company by
                    any kind of tactics or malpractices.</li>
                <li>The Receiving Party agrees to be transferred in such capacity as the Company may from time to time
                    determine to any other location, department, function, establishment, or branch of the Company or
                    subsidiary, associate or affiliate of the same. In such a case the Receiving Party will be governed by
                    the terms and conditions of service applicable to the new assignment including compensation, working
                    hours, holidays, leave, people policies, etc.</li>
                <li>We provide support to our global customers through various means to suit customer time including on a
                    24x7 basis. The Receiving Party agrees to work in any of the shifts, including night shift, as may be
                    decided by the Company keeping in mind business needs and deliverables to customers.</li>
                <li>All these clauses are subjected to the discretion of the Company. The Company holds the right to
                    dissolve or disagree to any of the requests made by the Receiving Party in accordance with the situation
                    prevalent then.</li>
                <li>The Receiving Party will always be answerable to the Company and is supposed to report in regular
                    intervals of time, when asked by the Manager or the Director of the Company, in order to complete the
                    project efficiently.</li>
                <li>The Receiving Party agrees to submit their original mark sheet of Xth standard during the time of
                    joining. The original mark sheet or other identity cards will be handed over only to the employee after
                    FnF Settlement. Under no circumstances, the original documents could be handed over to anyone other than
                    the employee himself/herself.</li>
            </ul>
            <br />
            <b>ii. Payment Abstraction Conditions</b>
            <ul>
                <li>The Receiving Party undergoing 3 months of internship will have their stipends credited altogether at
                    the completion of their internship.</li>
                <li>The Receiving Party undergoing a 3-6-months-long internship will have their stipends credited every
                    month.</li>
                <li>The agreed stipend for the month will be released between the 10th and 15th of the month. In case of
                    Sunday, public holidays, or unavoidable circumstances it will be processed on the next working day.</li>
                <li>The probation period in the company is of minimum 15 working days which can be extended upto 60 working
                    days.</li>
                <li>During the probation period, if the candidate is found to be underskilled or fails to meet the required
                    performance and job responsibilities standards, the Company reserves the right to terminate the
                    candidate's employment without any entitlement to compensation or severance pay.</li>
                <li>After the probation period, the Receiving Party will be employed and will be provided a Job Appointment
                    Letter, thereafter the employment will start.</li>
                <li>The projects assigned to the Receiving Party must be completed and delivered within the agreed duration.
                    In case the projects are not completed within the agreed duration, the Company reserves the right to
                    deduct the salary amount, depending upon the complexity of the project and the circumstances.</li>
                <li>If there will exist any case, which is a fault or negligence or technical glitch that will cause any
                    kind of loss to the Company from the end of the Receiving Party, the Company is eligible to ask for the
                    compensatory charges or deduct from the salary or allowances and the Receiving Party is liable to pay
                    the same.</li>
            </ul>
            <br />
            <b>iii. Internship Relationship</b>
            <br />
            <br />
            The Receiving Party agrees to work at Incretive Private Limited for a minimum duration of
            {{ $employee->duration }} months as a @if ($employee->designation)
                <b>{{ ucwords($employee->designation->name) }}</b>
            @endif from the <b>{{ date('d F Y', strtotime($employee->joining_date)) }}</b>. This is the
            full and complete agreement between you and Incretive Private Limited on the terms that you are taking this
            employment offer at your will and you have no objection to work with Incretive Private Limited for the above
            stated tenure. Any contrary representations that may have been made to you are superseded by this letter
            agreement.
            <br />
            <br />
            <b>iv. Full and Final Settlement (FnF)</b>
            <br />
            <ul>
                <li>The FnF settlement is subjected to the process wherein the Receiving Party has submitted all the
                    documents, files, creations, project outputs, company handles, company assets, company’s accesses to the
                    Company in an orchestrated manner stated by the Department Head. Failing to which, the Company holds the
                    right to delay the FnF till everything is recovered by the Company from the Receiving Party.</li>
                <li>If the above stated point of this clause is realised, then only the FnF settlement will be cleared
                    within 45 days after your last working day in the company and you will be issued an internship
                    certificate.</li>
                <li>FnF comprises all the project outcomes, resources and stipend.</li>
                <li>The Receiving Party agrees to submit their original mark sheet of Xth standard during the time of
                    joining. The original mark sheet or other identity cards will be handed over only to the Receiving Party
                    at the time of FnF Settlement. Under no circumstances, the original documents could be handed over to
                    anyone other than the employee himself/herself.</li>
            </ul>
            <br />
            <b>v. Internship Responsibilities</b>
            <ul>
                <li>
                    In view of your position and office, you would be expected to perform all responsibilities effectively,
                    diligently and to the best of your ability and ensure results. There may be times when you will be
                    expected to work extra hours to achieve the above. At all times, you are required not to engage in
                    activities that have or will have an adverse impact on the reputation/image and business of the Company,
                    whether directly or indirectly.
                </li>
                <li>The Receiving Party may be required to undertake travel for the Company’s work anytime and you are
                    expected to go for the same.</li>
                <li>You are required to engage yourself exclusively in the work assigned by the Company and shall not take
                    up any independent or individual assignments (whether part time or full time, in an advisory capacity or
                    otherwise) directly or indirectly without the express written consent of the Directors of the Company.
                </li>
                <li>The Receiving Party ensures that he or she does not, directly or indirectly, engage in any activity or
                    have any interest in, or perform any services for any person who is involved in activities, which are or
                    shall be in conflict with the interests of the Company.</li>
                <li>In case of any conflict or doubt, please discuss the matter with the Directors of the Company, to
                    understand and resolve the same.</li>
            </ul>
            <b>vi. INFRINGEMENT TERMS</b>
            <br />
            <ul>
                <li>The Company is committed to a high level of legal and ethical standards in the conduct of our business.
                    It is the policy of the Company to compete fairly in the marketplace. In case any violation, breach or
                    unethical changes are observed by the Company, then the Receiving Party is liable to pay the
                    compensatory charges to the Company as per the Company’s discretion.</li>
                <li>In the cases mentioned above, the Company has the right to hold the annual bonus and monthly salary. The
                    Company can terminate the employment and will boycott the business relation with the Receiving Party in
                    the future.</li>
            </ul>
            <br />
            <b>4. NON-DISCLOSURE</b>
            <br />
            <br />
            Non-Disclosure has the purpose of preventing the unauthorised disclosure of Confidential Information as defined
            below. Both the Parties agree to enter into a confidential relationship with respect to the disclosure of
            certain proprietary and confidential information ("Confidential Information"). WHEREAS the Company and the
            Receiving Party have an interest in participating in discussions, wherein, The Company might share information
            with the other, that the Company considers to be proprietary and confidential to itself (“Confidential
            Information”); and WHEREAS the Parties agree that Confidential Information of a Party might include, but not be
            limited to that Party’s:
            <br />
            (1) business plans, methods, and practises;
            <br />
            (2) personnel, customers, clients and suppliers;
            <br />
            (3) inventions, processes, methods, products, patent applications, and other Proprietary Rights; or
            <br />
            (4) specifications, drawings, sketches, models, samples, tools, computer programs, technical information, login
            IDs, passwords, account information, payment information or any other related information;
            <br />
            NOW, THEREFORE, the Receiving Party agrees to as follows:
            <br />
            <br />
            1. The Company may disclose Confidential Information to the Receiving Party in confidence, provided that the
            Company identifies such information as proprietary and confidential either by marking it, in the case of written
            materials, or, in the case of information that is disclosed orally or written materials that are not marked, by
            notifying the other Party of the proprietary and confidential nature of the information, such notification to be
            done orally, by e-mail or written correspondence, or via other means of communication as might be appropriate.
            <br />
            <br />
            2. When informed of the proprietary and confidential nature of Confidential Information that has been disclosed,
            the Receiving Party shall refrain from disclosing such Confidential Information to any contractor or other third
            party without prior, written approval from the Company and shall protect such Confidential Information from
            inadvertent disclosure to a third party using the same care and diligence that the Receiving Party uses to
            protect its own proprietary and confidential information, but in no case less than reasonable care. The
            Receiving Party shall ensure that each of its employees, officers, directors, or agents who has access to
            Confidential Information disclosed under this Agreement is informed of its proprietary and confidential nature
            and is required to abide by the terms of this Agreement. If any Confidential Information is disclosed under this
            Agreement, the Receiving Party shall promptly notify the Company of any disclosure of such Confidential
            Information in violation of this Agreement or of any subpoena or other legal process requiring production or
            disclosure of the said Confidential Information.
            <br />
            <br />
            3. The Receiving Party, hereby, agrees to the process that every piece of the work stated under the
            Confidentiality Clause of this agreement needs to be handled only on the official devices, platforms, emails,
            accounts and any other thing which can be a medium or an interface to receive, conceive, modify, contemplate,
            produce, use, exchange the information. The Receiving Party shall not use any personal devices, email accounts,
            or third party platforms for the same.
            <br />
            <br />
            4. The Receiving Party understands that he or she will be fully liable if the Receiving Party fails to follow
            this Agreement or goes violent or indulges into practices that harm the reputation and integrity of the Company.
            The Receiving Party hereby agrees to indemnify the Company and any of its operators of any loss, damage,
            penalties, legal actions, or claims incurred as a result of breaching this Agreement.
            <br />
            <br />
            5. All Confidential Information disclosed under this Agreement shall be and remain the property of the Company
            and nothing contained in this Agreement shall be construed as granting or conferring any rights to such
            Confidential Information on the other Party. The Receiving Party shall honour any request from the Company to
            promptly return or destroy all the copies of Confidential Information disclosed under this Agreement and all
            notes related to such Confidential Information. The Parties agree that the Company will suffer irreparable
            injury if its Confidential Information is made public, released to a third party, or otherwise disclosed in
            breach of this Agreement and that the Company shall be entitled to obtain injunctive relief against a threatened
            breach or continuation of any such breach and, in the event of such breach, an award of actual and exemplary
            damages from any court of competent jurisdiction.
            <br />
            <br />
            5.Notwithstanding the above, the Parties agree that information shall not be deemed Confidential Information and
            the Receiving Party shall have no obligation to hold in confidence such information, where such information:
            1. Is already known to the Receiving Party, having been disclosed to the Receiving Party by a third party
            without such third party having an obligation of confidentiality to the Company; or
            2. Is independently developed by the Receiving Party without reference to any Confidential Information disclosed
            hereunder; or
            3. Is approved for release (and only to the extent so approved) by the Company; or
            4. Is disclosed pursuant to the lawful requirement of a court or governmental agency or where required by
            operation of law. </b>
            <br />
            <br />
            <b>The below stated points are applicable and valid for the entire Agreement</b>
            <br />
            <br />
            <b>1. GOVERNING JURISDICTION</b>
            <br />
            This Agreement is being delivered in, and shall be governed, construed, enforced, and interpreted by, though,
            and under, the laws of the Jaipur Jurisdiction of the State of Rajasthan, excluding conflict of law principles
            that would cause the application of laws of another jurisdiction.The Receiving Party understands that he or she
            will be fully liable, in any case or circumstances, the Receiving Party fails to follow this Agreement or goes
            violent or indulges into practises that affect the reputation or integrity of the Company, then the decision of
            Jaipur jurisdiction will have the final say in the matter if both the Parties can’t agree on the mutual consent,
            irrespective of wherever the Receiving Party is located. The Receiving Party hereby agrees to indemnify the
            Company and any of its operators of any loss, damage, penalties, legal actions, or claims incurred as a result
            of breaching this Agreement.
            <br />
            <br />
            <b>2. BINDING EFFECT</b>
            <br />
            This Agreement is binding upon and shall insure to the benefit of the respective successors, subsidiaries,
            concerned alliance and/or assigns of the parties hereto.
            <br />
            <br />
            <b>3. AMENDMENT</b>
            <br />
            Only the Company reserves the right to make any amendments to this Agreement and the Receiving Party will be
            notified for the same.
            <br />
            <br />
            <b>4. TERMINATION</b>
            <br />
            Upon the termination or expiration of this Agreement, as the case may be, the Company will forever reserve the
            copyrights of the work completed or to be completed from the date of Agreement. Termination or expiration of
            this Agreement shall not extinguish obligations herein which, by their nature, are intended to survive this
            Agreement. This includes, but is not limited to, the payment of royalties.
            <br />
            <br />
            <b>5. SEVERABILITY AND SURVIVABILITY</b>
            <br />
            <ul>
                <li>
                    <b>Severability.</b> If any provisions of this Agreement shall be held to be invalid or unenforceable
                    for any reason, the remaining provisions shall continue to be valid and enforceable. If a court finds
                    that any provision of this Agreement is invalid or unenforceable, but that by limiting such provision it
                    would become valid or enforceable, then such provision will be deemed to be written, construed, and
                    enforced as so limited.
                </li>
                <li><b>Survivability.</b> The terms of this Agreement apply to those obligations that survive any
                    cancellation, termination, or rescission, namely – warranty, indemnification, liability and limits
                    thereon, rights and obligations upon and following termination and assignment.</li>
            </ul>
            <br />
            <br />
            <b>6. MISCELLANEOUS</b>
            <ul>
                <li>Nothing in this Agreement shall be construed to constitute an legal entity, agency, partnership, joint
                    venture, or other similar relationship between the Receiving Party and the Company.</li>
                <li>The Receiving Party, without prior approval of the Company, cannot make any public announcement of or
                    otherwise disclose the existence or the terms of this Agreement.</li>
                <li>In any case or circumstances, if the Receiving Party fails to follow this Agreement or goes violent or
                    indulges into practises that affect the reputation and integrity of the Company, then the decision of
                    Jaipur jurisdiction will have the final say in the matter if both the Parties can’t agree on the mutual
                    consent, irrespective of wherever the Receiving Party is located.</li>
                <li>This Agreement shall remain in effect till the existence of the Company from the Effective Date unless
                    otherwise terminated by the Company by giving the notice to the other of its desire to terminate this
                    Agreement.</li>
                <li>Whenever the terms and conditions of this Agreement changes or get amends according to the Company
                    Norms, it gets automatically added as an annexure to the agreement made herewith.</li>
            </ul>
            <br />
            <br />
            <br />
            <div>
                <b>IN WITNESS WHEREOF THE PARTIES HAVE UNDERSTOOD, AGREED AND ARE AUTHORISED TO SIGN THE AFORESAID AGREEMENT
                    ON THE ABOVE MENTIONED DATE. </b>
                <br />
                <br />
                <div class="sign-div">
                    <div class="hr-div">
                        <br />
                        <b>INCRETIVE PRIVATE LIMITED</b>
                        <br />
                        <br />
                        <br />
                        <br />
                        <b>ARUSHI JAIN</b>
                        <br />
                        DIRECTOR
                        <br />
                    </div>
                    <div class="candidate-div">
                        <br />
                        <b>INTERN</b><br />
                        <br />
                        <br />
                        <br />
                        <br />
                        <b>{{ strtoupper($employee->fullName) }}</b>
                    </div>
                </div>
            </div>
        </div>

    </div>
    </body>

</html>
