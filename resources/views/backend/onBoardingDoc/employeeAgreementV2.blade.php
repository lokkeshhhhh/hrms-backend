@extends('layouts.letterhead')
@section('title')
AGREEMENT
@endsection
@section('content')
<div class="fs-14">
    <h3>
        <u>
            <center>AGREEMENT</center>
        </u>
    </h3>
    <br>
    This AGREEMENT (the "Agreement") is made and executed on <b>{{ $employee->agreement_date }}</b>
    <br>
    <br>
    <b>BY AND BETWEEN</b>
    <br>
    <br>
    <b>INCRETIVE PRIVATE LIMITED</b>, a company registered under the Companies Act, 2013, having its registered office at <b>257 Jagdamba Apartment, KATEWA NAGAR, NEW SANGANER ROAD, JAIPUR, RAJASTHAN, INDIA – 302019</b> (hereinafter referred to as the "Company" which expression shall unless repugnant to the context or meaning thereof be deemed to mean and include its successors in title and assigns) of the FIRST PART;
    <br>
    <br>
    <b>AND</b>
    <br>
    <br>
    <b>{{ strtoupper($employee->fullName) }}</b>, with Permanent Account Number <b>{{ strtoupper($employee->pan) }}</b>, S/O / D/O / SPO/O <b>{{ strtoupper($employee->guardian_name) }}</b> and residential address as <b>{{ strtoupper($employee->address.', '.$employee->city.', '.$employee->state.', '.$employee->country) }} – {{ $employee->zip_code }}</b> (hereinafter referred to as the "Receiving Party" or "You" which expression shall unless repugnant to the context or meaning thereof be deemed to mean and include his heirs, successors of the SECOND PART
    <br>
    <br>
    The Company and the Receiving Party are collectively referred to as "Parties". By signing this document, both the Parties willingly accept and agree to all the terms and conditions written in this Agreement.
    <br>
    <br>
    You agree to work at the Company as a <b>{{ ucfirst($employee->employment_type) }}</b> from <b>{{ date('d F, Y', strtotime($employee->joining_date)) }}</b> at your will and have no objection to working with the Company. Any contrary representations that may have been made to you are superseded by this letter of agreement.
    <br>
    <h3>1. DEFINITIONS</h3>
    <b>1.1 "Business of the Company"</b> refers to all acemployee->es undertaken bthe Company, including but not limited to developing, manufacturing, marketing, distributing, selling and/or anything being innovated or invented as a service or product in the Company.
    <br>
    <br>
    <b>1.2 "Competitive Business(es)"</b> includes any individual, firm, partnership, joint venture, corporation, and/or any other entity, including their licensees, that develops, manufactures, markets, distributes, sells, or provides products or services that are identical, similar to or in competition with those of the Company.
    <br>
    <br>
    <b>1.3 "Job Duties"</b> refers to all duties, tasks, roles, and responsibilities assigned to the Receiving Party by the Company, either at the commencement of employment or at any point of time during the employment period. These duties are subjected to modification or evolution based on the Company's business requirements.
    <br>
    <br>
    <b>1.4 "Customer(s)"</b> refers to any individual, firm, partnership, corporation, or other entity that has purchased, purchases, is purchasing, or is expected to purchase any product or service from the Company.
    <br>
    <br>
    <b>1.5 "Customer Prospect(s)"</b> refers to any individual, firm, partnership, corporation, or other entity that demonstrates interest in purchasing the Company's products or services and is reasonably anticipated to do so in the future.
    <br>
    <br>
    <b>1.6 "Vendor(s)"</b> shall mean any individual, business, or other entity that supplies goods, products, services, or resources to the Company, whether through a formal contract or an informal arrangement.
    <br>
    <br>
    <b>1.7 "Material Contact"</b> refers to direct personal contact or supervision of interactions with Customers, Customer Prospects, or Vendors to establish, to maintain, or to advance a business relationship on behalf of the Company.
    <br>
    <br>
    <b>1.8 "Asset(s) or Company Asset(s)"</b>: For the purposes of this Agreement, "Company Assets" shall refer to all tangible and intangible property owned, leased, or otherwise provided by the Company for the use of the Receiving Party during the course of their employment. This includes, but is not limited to, physical assets such as mobile devices, access cards, office keys, ID cards, tools, equipment, and furniture; digital assets including software licenses, login credentials, access to email accounts, communication platforms, and any other systems; and intellectual property such as documents, reports, manuals, codes, designs, data, and confidential materials, whether in physical or digital form. The Receiving Party acknowledges that all Company Assets remain the exclusive property of the Company and must be returned upon termination of employment, in accordance with the terms of this Agreement.
    <br>
    <br>
    <b>1.9 "Engagement with the Company"</b>: For the purposes of this Agreement, "Engagement with the Company" refers to the formal relationship between the Receiving Party and the Company, including but not limited to employment, consultancy, contractual work, or any other professional association wherein the Receiving Party performs services or duties for the Company. This engagement is characterized by the Receiving Party's involvement in the Company's operations, projects, or activities, and the mutual exchange of compensation or other benefits in return for such services, as specified in the terms of this Agreement. The term shall also encompass any period during which the Receiving Party has access to Company Assets, intellectual property, or confidential information, regardless of the nature or duration of the engagement.
    <br>
    <br>
    <b>1.10 "Confidential Information"</b> refers to any non-public information disclosed by the Company to the Receiving Party, in any form (written, verbal, or electronic), related to the Company's business. This includes, but is not limited to:
    <br>
    <br>
    <div style="margin-left: 1.5rem;">
        <b>1. Technical Information:</b>
        <ul style="list-style-type: circle;">
            <li>Software programs, codes, algorithms, and source code.</li>
            <li>Tools, software, and supplies provided by the Company or created during employment.</li>
        </ul>
        <b>2. Business Information:</b>
        <ul style="list-style-type: circle;">
            <li>Business policies, frameworks, blueprints, models, and plans.</li>
            <li>Financial projections, such as annual sales forecasts, targets, and market share computations for customers and/or customer prospects.</li>
            <li>Marketing strategies, financial data, and sales projections.</li>
        </ul>
        <b>3. Customer and Vendor Information:</b>
        <ul style="list-style-type: circle;">
            <li>Identities and contact details of the Company's customers, prospective customers, and vendors.</li>
            <li>Account terms and pricing for vendor products and services.</li>
            <li>Account terms and pricing of sales contracts with customers and proposed terms with prospective customers.</li>
        </ul>
        <b>4. Employee and Business Contact Information:</b>
        <ul style="list-style-type: circle;">
            <li>Identities and information of the Company's employees and other business contacts.</li>
        </ul>
        <b>5. Operational and Strategic Information:</b>
        <ul style="list-style-type: circle;">
            <li>Processes, work methodologies, SOPs, techniques, methods, and strategies.</li>
        </ul>
        <b>6. Intellectual Property:</b>
        <ul style="list-style-type: circle;">
            <li>Trade secrets, patents, and other proprietary information.</li>
        </ul>
        <b>7. General Confidentiality:</b>
        <ul style="list-style-type: circle;">
            <li>Any other information that a reasonable person would recognize as confidential in nature.</li>
        </ul>
        <br>
    </div>
    <b>1.11 "Proprietary Rights"</b> refers to all inventions, discoveries, developments, methods, processes, compositions, works, supplier and customer lists (including related information for their generation and maintenance), concepts, and ideas (whether or not patentable or copyrightable) that are conceived, created, developed, or reduced to practice by the Receiving Party (whether at the request or suggestion of the Company or otherwise, whether alone or in conjunction with others, and whether during regular hours of work or otherwise) during their employment. This applies regardless of whether these were initiated at the request or suggestion of the Company, independently, collaboratively, or outside regular working hours.
    <br>
    <br>
    <b>1.12 "Permitted Purpose"</b> refers to the exclusive use of Confidential Information by the Receiving Party for performing Job Duties as assigned by the Company.
    <br>
    <br>
    <b>1.13 "Related Parties"</b> refers to all individuals and entities associated with the Company, whether formally or informally. This includes, but is not limited to, Customers, Customer Prospects, Vendors, Employees, Contractors, Consultants, Advisors, Board Members, stakeholders and any other individual or entity engaged with the Company in any capacity.
    <br>
    <br>
    <b>1.14 "Working Days"</b> refers to the officially designated workdays of the Company, excluding weekends, public holidays, and other non-working days as declared by the Company.
    <!-- <div class="page-break"></div> -->
     <br>
    <h3>2. COPYRIGHT</h3>
    This Agreement applies to all copyrightable work, including but not limited to any work, invention, discovery, idea, design, development, concept, innovation, software, code, algorithm, process, technique, formula, trade secret, documentation, databases, diagrams, report, research, creative work, intellectual property or any other material, whether tangible or intangible, created, developed, conceived, or contributed to, individually or jointly, during the term of employment, regardless of its relation to the Company's business, personal nature, or involvement with any other entity (collectively referred to as "Work"), created, developed, or modified by the Receiving Party :
    <ul>
        <li>During employment with the Company.</li>
        <li>Using the Company's resources, including hardware, software, or information systems.</li>
        <li>Within the scope of The Receiving Party's job duties or responsibilities, whether directly or indirectly related to the Company's business.</li>
    </ul>
    It grants and transfers all the commercial and exclusive rights of all the Work created and crafted by the Receiving Party, to use, reproduce, copy, license, and distribute or to carry any other economic, promotional, or legal activities, to the Company. The Receiving Party further agrees that the Work shall be the sole and exclusive property of the Company.
    <br>
    <br>
    In addition, this Agreement refrains the Receiving Party from using, producing, copying, licensing, distributing, or carrying any other economic, promotional, or legal activities for the original work.
    <br>
    <br>
    Whereas the Company owns the copyright to all the Work of the Receiving Party already done, doing or to be done for the Company from the date of Agreement, and refrains the Receiving Party's permission to reproduce and use the Work anytime in the future. In Consideration of the mutual covenants and promises outlined in this Agreement, the Company and the Receiving Party agree as follows:
    <br>
    <br>
    <b>2.1 Assignment of Rights</b>
    <br>
    <br>
    The Receiving Party hereby irrevocably assigns to the Company all present and future rights, title, and interest, including copyrights, in any Work created during employment.
    <br>
    <br>
    This assignment includes but is not limited to:
    <ul>
        <li>The right to reproduce, distribute, and display the Work.</li>
        <li>The right to create derivative works.</li>
        <li>The right to license, transfer, or assign such rights to third parties.</li>
    </ul>
    The Receiving Party agrees to execute any additional documents or perform any acts necessary to ensure the Company's ownership of the Work.
    <br>
    <br>
    <b>2.2 Moral Rights Waiver</b>
    <br>
    <br>
    The Receiving Party waives all moral rights, including the right to be identified as the author of the Work, the right to attribution, or the integrity of the Work, to the extent permitted under applicable law.
    <br>
    <br>
    In addition, the Receiving Party agrees not to use, reproduce, copy, license, distribute, or engage in any economic, promotional, or legal activities involving the Work without the prior written consent of the Company. Furthermore, the Receiving Party acknowledges and agrees that any Work, Invention, or Project created or developed during the term of employment—whether directly related to the Company's business or not, or whether created for personal purposes or for any other organization—shall be considered the sole and exclusive property of the Company.
    <br>
    <br>
    <b>2.3 Confidentiality and Non-Disclosure</b>
    <br>
    <br>
    The Receiving Party agrees to maintain strict confidentiality regarding the Work and the Confidential Information of the Company. The Receiving Party shall not disclose or use such information for any purpose other than as required by the Company in the performance of their duties. This obligation shall survive the termination of employment and remain in effect indefinitely.
    <br>
    <br>
    <b>2.4 Indemnification by Employee</b>
    <br>
    <br>
    The Receiving Party affirms that the Work is original and the Receiving Party is the sole author and owner of the Work. Furthermore, the Receiving Party understands that he or she will be fully liable if the Receiving Party fails to follow this Agreement or goes violent or indulges in practices that affect the reputation and integrity of the Company.
    <br>
    <br>
    The Receiving Party agrees to indemnify and hold harmless the Company and any of its operators from any claims, legal actions, penalties, damages, or liabilities arising from:
    <ul>
        <li>Third-party claims of infringement related to the Work.</li>
        <li>Breach of this Agreement or related agreements.</li>
        <li>Unauthorized use of third-party proprietary information during the creation of the Work.</li>
    </ul>
    If the Work is found to infringe on third-party intellectual property rights or is deemed not original, the Receiving Party agrees to bear all legal and financial consequences, including compensating the Company for any resulting damages.
    <br>
    <br>
    <b>2.5 Handling Copyright Infringement</b>
    <br>
    <br>
    The Receiving Party is expected to adhere to copyright laws and ensure compliance during the creation of any Work. If the Receiving Party becomes aware of potential copyright infringement, they must report it to the Company promptly.
    <div class="page-break"></div>
    <h3>3. NON-COMPETITION & NON-SOLICITATION</h3>
    <b>3.1 Non-Competition Obligation</b>
    <br>
    <br>
    The Receiving Party agrees that, during the term of their engagement, association, or employment with the Company and for a period of five (5) years following the termination or conclusion of such engagement, regardless of the reasons for separation, whether voluntary or involuntary, they shall not, directly or indirectly, anywhere:
    <br>
    <br>
    3.1.1 Own, manage, operate, join, control, be employed by, provide consulting or services, or hold any financial interest in any Competitive Business that conflicts with the Business of the Company, unless expressly authorized in writing by the Company.
    <br>
    <br>
    3.1.2 Engage in any activities that compete with the Business of the Company, whether as an individual, an employee, an entity, a contractor, through a third-party entity, or in any other form, including facilitating competition on behalf of others.
    <br>
    <br>
    3.1.3 Use or disclose any Confidential Information to develop or assist in the development of any competing products, services, or business ventures, either directly or indirectly, regardless of the circumstances or reasons, unless required by law or authorized in writing by the Company.
    <br>
    <br>
    3.1.4 Perform the same or similar Job Duties and will not, directly or indirectly, solicit or attempt to solicit any business from any of the Company's Customers, Customer Prospects, or Vendors with whom you had Material Contact during their engagement with the Company.
    <br>
    <br>
    3.1.5 Infringe, misuse, or otherwise violate any Proprietary Rights of the Company that are directly or indirectly useful in or related to the Business of the Company.
    <br>
    <br>
    3.1.6 Accept any offer of employment or engage in any professional relationship, whether formal or informal, with the Company's Customers, Customer Prospects, or Vendors with whom the Receiving Party had Material Contact during their engagement, unless prior written consent is obtained from the Company.
    <br>
    <br>
    <b>3.2 Non-Solicitation</b>
    <br>
    <br>
    The Receiving Party agrees that during or after the term of their engagement, association or employment with the Company and for up to five (5) years thereafter, irrespective of the circumstances, shall not directly or indirectly, on their behalf or on behalf of or in conjunction with any person or legal entity:
    <br>
    <br>
    3.2.1 Solicit, induce, or attempt to solicit or induce any employee, consultant, or contractor of the Company to terminate their relationship with the Company or accept engagement elsewhere.
    <br>
    <br>
    3.2.2 Solicit or attempt to solicit any Employee, Customer, Customer Prospect, or Vendor of the Company with whom the Receiving Party had direct or indirect contact or knowledge during their engagement with the Company.
    <br>
    <h3>4. NON-DISCLOSURE</h3>
    Non-disclosure has the purpose of preventing the unauthorised disclosure of Confidential Information. Both the Parties agree to enter into a confidential relationship with respect to the disclosure of certain proprietary and Confidential Information. WHEREAS the Company and the Receiving Party have an interest in participating in discussions, wherein, the Company might share information with the other, that the Company considers to be proprietary and confidential to itself.
    <br>
    <br>
    The Company may disclose Confidential Information to the Receiving Party in confidence, provided that the Company identifies such information as proprietary and confidential either by marking it, in the case of written materials, or, in the case of information that is disclosed orally or written materials that are not marked, by notifying the other Party of the proprietary and confidential nature of the information, such notification to be done orally, by e-mail or written correspondence, or via other means of communication as might be appropriate.
    <br>
    <br>
    <b>4.1 Obligations of the Receiving Party</b>
    <br>
    <br>
    The Receiving Party agrees to:
    <br>
    <br>
    4.1.1 Use the Confidential Information solely for the Permitted Purpose.
    <br>
    <br>
    4.1.2 Protect and safeguard the Confidential Information with the same degree of care as is used to protect its own confidential and proprietary information but no less than a reasonable standard of care.
    <br>
    <br>
    4.1.3 Not disclose Confidential Information, directly or indirectly, to any third party without the prior written consent from the Company.
    <br>
    <br>
    4.1.4 Ensure access to Confidential Information is limited to authorized individuals subject to confidentiality obligations.
    <br>
    <br>
    4.1.5 Not reproduce, copy, or store the Confidential Information in any form without the Company's written permission.
    <br>
    <br>
    4.1.6 Notify the Company immediately, and no later than 24 hours after discovering any unauthorized use or disclosure of Confidential Information.
    <br>
    <br>
    4.1.7 Use only Company-approved devices and platforms for handling Confidential Information unless otherwise authorized in writing by the Company. The Receiving Party will ensure that every piece of the Confidential Information is handled only on the official devices, platforms, emails, accounts and any other medium or an interface to receive, conceive, modify, contemplate, produce, use, exchange the information. The Receiving Party will not use personal devices, email accounts, or third-party platforms to handle the Confidential Information.
    <br>
    <br>
    4.1.8 Upon the termination of the Receiving Party's employment or upon the Company's request, the Receiving Party shall return or destroy all materials, documents, and electronic files containing Confidential Information and confirm in writing to the Company that all such Confidential Information has been returned or destroyed.
    <br>
    <br>
    4.1.9 All Confidential Information remains the sole and exclusive property of the Company. The disclosure of Confidential Information does not grant any rights, whether by license or otherwise, to the Receiving Party, except as expressly set forth in this Agreement.
    <br>
    <br>
    4.1.10 This Agreement shall remain in effect for the duration of the Receiving Party's employment and for a period of five (5) years following the termination of employment, irrespective of the reason for termination, except with respect to trade secrets, which shall be protected indefinitely.
    <br>
    <br>
    4.1.11 The obligations regarding trade secrets shall survive indefinitely.
    <br>
    <br>
    <b>4.2 Exclusions from Confidential Information</b>
    <br>
    <br>
    The obligations of confidentiality shall not apply to information that:
    <ul>
        <li>Is publicly available without breach of this Agreement;</li>
        <li>Was lawfully known to the Receiving Party prior to disclosure by the Company; or</li>
        <li>Is required to be disclosed by law, regulatory authority, or court order, provided that the Receiving Party gives prior written notice to the Company and cooperates to limit such disclosure.</li>
    </ul>
    <b>4.3 Breach and Remedies</b>
    <br>
    <br>
    The Receiving Party acknowledges that any breach or threatened breach of this Agreement would cause irreparable harm to the Company for which monetary damages alone may not suffice. Accordingly, the Company shall be entitled to seek equitable relief, including but not limited to injunctions and specific performance, without the necessity of proving actual damages or posting a bond, in addition to other legal remedies.
    <br>
    <br>
    The Receiving Party agrees to indemnify and hold harmless the Company, its officers, directors, employees, and agents from any claims, losses, damages, penalties, legal fees, or liabilities arising from the unauthorized use or disclosure of Confidential Information, including any breach of this Agreement.
    <!-- <div class="page-break"></div> -->
    <h3>5. TERMS OF EMPLOYMENT</h3>
    Both the parties agree to the following terms of employment:
    <br>
    <br>
    <b>5.1 Duties & Responsibilities</b>
    <br>
    <br>
    5.1.1 The Receiving Party shall diligently, efficiently, and to the best of their abilities, perform all job duties and responsibilities assigned to them.
    <br>
    <br>
    5.1.2 The Receiving Party shall be fully responsible for the efficient and timely completion of all assigned job duties and responsibilities.
    <br>
    <br>
    5.1.3 The Receiving Party shall comply with the Company's policies, code of conduct, guidelines, procedures, notices, and any other official communications or updates issued by the Company, as amended from time to time. The Receiving Party shall be responsible for staying informed and up to date with the latest versions of all such documents and communications. It is the responsibility of the Receiving Party to ensure adherence to the most current and applicable updates as communicated or made available by the Company.
    <br>
    <br>
    5.1.4 The Individual agrees that the Company may revise, update, or amend the policies at its discretion, and such revised version shall be automatically binding without requiring additional signatures or amendments to this Agreement.
    <br>
    <br>
    5.1.5 The Receiving Party shall follow all instructions from their Reporting Authority, the Company's Directors, and any other designated supervisors, managers, or team leads to whom they report, concerning projects, processes, and operational requirements necessary for efficient and profitable business operations.
    <br>
    <br>
    5.1.6 The Receiving Party shall undertake additional duties or responsibilities as assigned by the Company and, if required for business purposes, may be transferred temporarily or permanently to any other location, department, function, establishment, or branch of the Company, its subsidiary, associate, or affiliate.
    <br>
    <br>
    5.1.7 The Receiving Party shall provide updates and deliverables when requested by Managers, Directors, or any other designated supervisors or reporting authorities of the Company. They shall always remain accountable to the Company and report at regular intervals, or as required, to ensure the efficient and timely completion of assigned tasks, responsibilities, Job Duties, or any other obligations entrusted to them.
    <br>
    <br>
    5.1.8 The Receiving Party shall submit all files, work, and deliverables associated with their assigned tasks and responsibilities to the Company within seven (7) days of project completion, unless otherwise directed in writing by the Company.
    <br>
    <br>
    5.1.9 The Receiving Party shall not engage, directly or indirectly, by any physical or digital means, with the Company's Customers, Customer Prospects, or Vendors without prior written consent from the Company. Any such engagement shall be governed by the terms and conditions specified by the Company, including but not limited to compensation, working hours, and other applicable policies.
    <br>
    <br>
    5.1.10 The Receiving Party shall work during operational hours, assigned shifts (including night shifts), or as required by the Company to fulfill business needs.
    <br>
    <br>
    5.1.11 The Receiving Party shall provide all personal and other required details accurately and truthfully to the best of their knowledge.
    <br>
    <br>
    5.1.12 During the term of employment with the Company, the Receiving Party agrees to devote their full working time, attention, and efforts to the Job Duties assigned by the Company and shall not engage in any other employment, consulting, or any form of activity generating revenue without the prior written consent of the Company.
    <br>
    <br>
    5.1.13 The Company reserves the right to modify the Reporting Authority or reporting structure as deemed necessary, and the Receiving Party may be required to report to other individuals or teams from time to time.
    <br>
    <br>
    5.1.14 The Receiving Party shall timely and accurately fill out, verify, and submit all timesheets and timelogs, which must reflect actual working hours and tasks performed. It is the Receiving Party's responsibility to ensure completeness and accuracy of these records. Falsification, omission, or inaccuracies in timesheets or timelogs, including failure to submit records on time, shall constitute a material breach of this Agreement and may invoke the immediate termination clause. The Receiving Party must ensure that all timesheets and timelogs are duly approved by the designated authority before the submission deadline.
    <br>
    <br>
    <b>5.2 Probation & Confirmation</b>
    <br>
    <br>
    5.2.1 The Receiving Party shall serve a probationary period as specified in their offer letter, commencing from their date of joining.
    <br>
    <br>
    5.2.2 The Company reserves the right to extend the probationary period for up to six (6) months. During the extended period, the terms and conditions applicable to the original probation shall remain in effect.
    <br>
    <br>
    5.2.3 During the probation period, the Receiving Party or the Company may terminate the employment by providing written notice in advance.
    <br>
    <br>
    5.2.4 In the event of termination during the probationary period, whether initiated by the Company or by the Receiving Party, the Receiving Party shall fully comply with all termination and exit requirements mentioned under Clause 5.3.
    <br>
    <br>
    5.2.5 The Receiving Party may be required to serve a notice period of up to sixty (60) days if termination occurs during the probationary period, as determined and communicated by the Company.
    <br>
    <br>
    5.2.6 Upon termination during the probationary period, by any of the Parties, the Receiving Party will free the Company of any pending dues, payments, or compensation.
    <br>
    <br>
    5.2.7 The probationary period shall conclude upon the issuance of an employment confirmation letter or appointment letter by the Company, subject to the Receiving Party's satisfactory performance, adherence to Company policies, and fulfillment of assigned Job Duties.
    <br>
    <br>
    <b>5.3 Termination and Exit</b>
    <br>
    <br>
    The Receiving Party acknowledges and agrees that any cessation of employment or engagement with the Company, including resignation, non-renewal, contract completion, termination initiated by either party, or termination for cause, shall be governed strictly and exclusively by the Company's Exit Policy, as updated from time to time. The Exit Policy forms an integral and legally binding part of this Agreement and is hereby incorporated by reference, with the same force and effect as if fully set out herein.
    <br>
    <br>
    The Receiving Party expressly agrees to comply with all exit-related obligations, including but not limited to:
    <ul>
        <li>Mandatory notice period requirements,</li>
        <li>the Company's notice period buyout terms, including financial recovery for shortfall of notice where applicable,</li>
        <li>handover, knowledge transfer, and transition responsibilities,</li>
        <li>return of all Company and Client property, credentials, materials, devices, and access rights,</li>
        <li>completion of all exit declarations, confirmations, and clearance procedures,</li>
        <li>perpetual confidentiality obligations, IP ownership assignments, and non-misuse restrictions, and</li>
        <li>any additional operational requirements outlined in the Exit Policy.</li>
    </ul>
    The Receiving Party acknowledges and accepts that the Company may impose immediate termination without notice in events defined under the Exit Policy, including but not limited to: breach of this Agreement or any Company policy, misconduct, harassment, fraud, conflict of interest, data theft, security violations, reputational harm, or any act detrimental to the Company's business interests, clients, employees, or workplace environment. In such cases, the Receiving Party shall remain liable for all recoveries, damages, notice shortfall, or any other dues as permitted by law and policy.
    <br>
    <br>
    The Receiving Party further understands and agrees that compliance with the Exit Policy is a precondition for release of experience letters, relieving documents, and full & final settlement. Any non-compliance, delay, refusal, or misconduct may result in:
    <ul>
        <li>withholding of dues,</li>
        <li>recovery of amounts owed, including buyout recoveries,</li>
        <li>legal action for damages or breach, and/or</li>
        <li>civil or criminal proceedings as permissible under applicable Indian laws.</li>
    </ul>
    <!-- <div class="page-break"></div> -->
    <h3>6. TERMS OF PAYMENT</h3>
    6.1 The Receiving Party's compensation will be disbursed in accordance with the compensation structure specified in their Offer Letter or Agreement, subject to revisions based on the Company's policies, performance evaluations, and applicable legal provisions.
    <br>
    <br>
    6.2 If the Receiving Party incurs penalties or fines due to non-compliance with Company policies or has any other financial obligations to the Company, the Company reserves the right to deduct the applicable amounts from the compensation.
    <br>
    <br>
    6.3 The Receiving Party agrees to comply with all terms and conditions outlined in the Company's Compensation Policy, which may be amended or updated from time to time at the Company's discretion. It is the responsibility of the Receiving Party to regularly check and stay informed about any updates or changes to the policy. By continuing employment with the Company, the Receiving Party acknowledges and accepts any changes made to the Compensation Policy and agrees to abide by its terms.
    <br>
    <br>
    <h3>7. CONSEQUENCES OF BREACH OR NON-COMPLIANCE</h3>
    <br>
    <br>
    In the event of Breach or Non-Compliance of the Agreement or termination of employment or any act that causes material harm to the Company, the following terms shall apply:
    <br>
    <br>
    <b>7.1 Forfeiture of Financial Entitlements:</b>
    <ul>
        <li>The Receiving Party shall forfeit any and all unpaid dues, including but not limited to unpaid salary, bonuses, incentives, or any other benefits that may have accrued as of the termination date.</li>
        <li>Any benefits contingent on future performance or tenure, such as performance-linked bonuses, unclaimed allowances, or deferred payments, shall also be deemed void and shall not be payable to the Receiving Party.</li>
        <li>The Company shall further retain the right to recover any payments already made to the Receiving Party that were conditional on future performance, including but not limited to:
            <ul style="list-style-type: circle;">
                <li>Advances against bonuses or salary.</li>
                <li>Payments for benefits not yet rendered.</li>
            </ul>
        </li>
        <li>The Company shall not be liable for any severance or compensation arising from the termination under this clause.</li>
        <li>The Receiving Party shall remain obligated to return all Company property and settle any outstanding liabilities with the Company immediately upon termination. Failure to do so will entitle the Company to initiate legal proceedings for recovery.</li>
    </ul>
    This clause shall supersede any other provision of this Agreement or any related policy in the event of a conflict arising from an instance of immediate termination.
    <br>
    <br>
    <b>7.2 Recovery of Damages and Liabilities:</b>
    <br>
    If the Receiving Party's actions result in financial loss, reputational harm, or legal liability for the Company, the Company reserves the right to:
    <ul>
        <li>Recover such losses directly from the Receiving Party through salary adjustments, forfeiture of pending payments, or other financial means as permissible under law.</li>
        <li>File civil claims to seek compensation for damages, including but not limited to loss of business, penalties imposed by third parties, or costs incurred in mitigating the harm caused by the Receiving Party's actions.</li>
    </ul>
    <b>7.3 Return of Company Property:</b>
    <ul>
        <li>The Receiving Party shall be obligated to immediately return all Company property, including but not limited to laptops, mobile devices, access cards, confidential documents (in physical or digital form), and any other materials in their possession.</li>
        <li>Failure to return such property may result in the Company initiating legal proceedings to recover the same and/or claim compensation for the value of the unreturned items.</li>
    </ul>
    <b>7.4 Criminal Proceedings for Misconduct:</b>
    <ul>
        <li>In cases where the Receiving Party's actions constitute criminal behavior under applicable laws (such as fraud, theft, defamation, or violation of intellectual property laws), the Company reserves the right to initiate criminal proceedings.</li>
        <li>The Company shall cooperate with law enforcement agencies and regulatory authorities to ensure prosecution of the Receiving Party to the fullest extent of the law.</li>
    </ul>
    <b>7.5 Restrictive Covenants and Injunctions:</b>
    <ul>
        <li>If the Receiving Party's conduct violates restrictive covenants (e.g., non-compete, non-solicitation, confidentiality obligations), the Company may seek injunctive relief from a court of competent jurisdiction to prevent further harm or enforce compliance.</li>
        <li>Such actions shall be in addition to and not in derogation of the Company's right to claim monetary damages.</li>
    </ul>
    <b>7.6 Defamation and Reputation Damage:</b>
    <ul>
        <li>If the Receiving Party's public actions or statements cause reputational damage to the Company, the Company reserves the right to file defamation suits or claims for reputational injury under Indian law.</li>
        <li>The Receiving Party shall bear the costs of litigation and damages awarded by the court, including but not limited to compensatory and punitive damages.</li>
    </ul>
    <b>7.7 Preservation of Evidence and Documentation:</b>
    <ul>
        <li>The Company retains the right to preserve and use all communications, electronic records, or physical documents created, accessed, or handled by the Receiving Party during their tenure to support its claims in any legal or arbitration proceedings.</li>
        <li>Such evidence may include emails, chat records, CCTV footage, access logs, or any other relevant data.</li>
    </ul>
    <b>7.8 No Liability on the Part of the Company:</b>
    <ul>
        <li>The Company shall not be held liable for any financial, emotional, or reputational consequences faced by the Receiving Party due to immediate termination.</li>
        <li>The Receiving Party explicitly waives any right to claim damages, compensation, or reinstatement of employment resulting from the termination.</li>
    </ul>
    This clause ensures the Company's rights are protected and outlines the financial and legal consequences of immediate termination for cause.
    <!-- <div class="page-break"></div> -->
     <br>
    <h3>8. Jurisdiction and Dispute Resolution:</h3>
    In the event the Receiving Party fails to comply with the above terms and conditions, the Receiving Party shall be liable to pay reasonable damages as determined by the Company or a competent authority or court, and expressly consents to the Company initiating appropriate legal actions, including but not limited to seeking injunctive relief, damages, and recovery of costs incurred. The Receiving Party acknowledges that any breach of this Agreement would result in irreparable harm to the Company, the consequences of which cannot be adequately remedied by monetary damages alone. Therefore, the Receiving Party agrees that the Company shall be entitled to enforce this Agreement through equitable remedies, including specific performance or injunctions, in addition to any other legal remedies available under applicable laws. including arbitration, litigation, or alternative dispute resolution mechanisms.
    <br>
    <br>
    <b>8.1. GOVERNING JURISDICTION</b>
    <br>
    This Agreement is being delivered in, and shall be governed, construed, enforced, and interpreted by, though, and under, the laws of the Jaipur Jurisdiction of the State of Rajasthan. Any dispute arising out of this agreement shall be subject to the exclusive jurisdiction of the courts located in Jaipur, and the Company shall have the right to pursue all available remedies under Indian law, including arbitration, litigation, or alternative dispute resolution mechanisms.
    <br>
    <br>
    The Receiving Party understands that he or she will be fully liable, in any case or circumstances, If the Receiving Party fails to follow this Agreement or goes violent or indulges into practices that affect the reputation or integrity of the Company, then the decision of Jaipur jurisdiction will have the final say in the matter if both the Parties can't agree on the mutual consent, irrespective of wherever the Receiving Party is located. The Receiving Party, hereby, agrees to indemnify the Company and any of its operators of any loss, damage, penalties, legal actions, or claims incurred as a result of breaching this Agreement.
    <br>
    <br>
    <b>8.2. BINDING EFFECT</b>
    <br>
    This Agreement is binding upon and shall insure to the benefit of the respective successors, subsidiaries, concerned alliance and/or assigns of the parties hereto. By signing this Agreement, the Receiving Party acknowledges and agrees that the provisions contained herein are legally binding under Indian law, including but not limited to the Indian Contract Act, 1872, and relevant labor and employment statutes.
    <br>
    <br>
    The Receiving Party also agrees that these terms are reasonable and necessary to protect the legitimate interests of the Company and its stakeholders.
    <br>
    <br>
    <b>8.3. AMENDMENT</b>
    <br>
    Only the Company reserves the right to make any amendments to this Agreement and the Receiving Party will be notified for the same.
    <br>
    <br>
    <b>8.4. TERMINATION</b>
    <br>
    Upon the termination or expiration of this Agreement, as the case may be, the Company will forever reserve the copyrights of the work completed or to be completed from the date of the Agreement. Termination or expiration of this Agreement shall not extinguish obligations herein which, by their nature, are intended to survive this Agreement. This includes but is not limited to, the payment of royalties.
    <br>
    <br>
    <b>8.5. SEVERABILITY AND SURVIVABILITY</b>
    <br>
    If any provisions of this Agreement shall be held to be invalid or unenforceable for any reason, the remaining provisions shall continue to be valid and enforceable. If a court finds that any provision of this Agreement is invalid or unenforceable, but that by limiting such provision it would become valid or enforceable, then such provision will be deemed to be written, construed, and enforced as so limited.
    <br>
    <br>
    The terms of this Agreement apply to those obligations that survive any cancellation, termination, or rescission, namely – warranty, indemnification, liability and limits thereon, rights and obligations upon and following termination and assignment.
    <br>
    <br>
    <b>8.6 REASONABLENESS AND ENFORCEABILITY</b>
    <br>
    The Receiving Party acknowledges that the restrictions in this Agreement are reasonable and necessary to protect the legitimate business interests of the Company and shall be enforceable to the maximum extent permitted by applicable law. If any provision of this Agreement is found to be unenforceable or overly broad by a court of competent jurisdiction, such provision shall be modified to the extent necessary to render it enforceable while preserving the intent of the parties.
    <br>
    <br>
    <b>8.7. MISCELLANEOUS</b>
    <br>
    <br>
    8.7.1 This Agreement constitutes the entire agreement between the parties concerning its subject matter and supersedes all prior discussions or agreements.
    <br>
    <br>
    8.7.2 Nothing in this Agreement shall be construed to constitute a legal entity, agency, partnership, joint venture, or other similar relationship between the Receiving Party and the Company. The Receiving Party, without prior approval of the Company, cannot make any public announcement of or otherwise disclose the existence or the terms of this Agreement.
    <br>
    <br>
    8.7.3. In any case or circumstances, if the Receiving Party fails to follow this Agreement or goes violent or indulges in practices that affect the reputation and integrity of the Company, then the decision of Jaipur jurisdiction will have the final say in the matter if both the Parties can't agree on the mutual consent, irrespective of wherever the Receiving Party is located.
    <br>
    <br>
    8.7.4. This Agreement shall remain in effect till the existence of the Company from the Effective Date unless otherwise terminated by the Company by giving the notice to the other of its desire to terminate this Agreement.
    <ul>
        <li>Any amendments or modifications to this Agreement must be made in writing and signed by both parties. Whenever the terms and conditions of this Agreement changes or get amends according to the Company Norms, it gets automatically added as an annexure to the agreement made herewith.</li>
        <li>The failure of either party to enforce any provision of this Agreement shall not constitute a waiver of their rights under that provision or any other provision.</li>
    </ul>
    <br><br>
    IN WITNESS WHEREOF THE PARTIES HAVE UNDERSTOOD, AGREED AND ARE AUTHORISED TO SIGN THE AFORESAID AGREEMENT ON THE ABOVE MENTIONED DATE.
    <br>
    <br>
    <br>
    <div class="sign-div">
        <div class="hr-div">
            <b>FOR INCRETIVE PRIVATE LIMITED</b>
            <br>
            <br>
            <br>
            <br>
            <b>ABHIJEET VIJAIVARGIA</b><br>
            <b>DIRECTOR</b>
            <br>
            <br>
            <br>
            Witness 1:
            <br>
            <br>
            (Name & Signature)
        </div>
        <div class="candidate-div">
            <b>FOR</b>
            <br>
            <br>
            <br>
            <br>
            <b>{{ strtoupper($employee->fullName) }}</b><br>
            <b>DATE</b>
            <br>
            <br>
            <br>
            Witness 2:
            <br>
            <br>
            (Name & Signature)
        </div>
    </div>
</div>
@endsection