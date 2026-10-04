<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Service | DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261006a">
</head>

<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    @include('auth.partials.brand')

    <a class="legal-back" href="{{ route('auth.login') }}" onclick="if (window.history.length > 1) { window.history.back(); return false; }">&#8592; Back</a>

    <div class="legal-page">
        <h1>Terms of Service</h1>
        <p class="legal-updated">Last updated: October 4, 2026</p>

        <h2>1. Acceptance of Terms</h2>
        <p>By accessing or using the Discipline and Reformation Information System (DARIS), you agree to be bound by these Terms of Service. If you do not agree to these terms, you may not use the system.</p>

        <h2>2. Purpose of the System</h2>
        <p>DARIS is an online platform operated by the Office of Student Affairs - Student Discipline and Reformation Unit (SDRU) of CLSU. It is designed to facilitate the filing, tracking, and resolution of student complaints and disciplinary matters.</p>

        <h2>3. Eligibility</h2>
        <p>The system is available exclusively to currently enrolled CLSU students, authorized SDRU personnel, and designated administrators. Creating an account requires a valid CLSU email address.</p>

        <h2>4. User Responsibilities</h2>
        <ul>
            <li>You must provide accurate and truthful information when filing complaints or creating an account.</li>
            <li>You are responsible for maintaining the confidentiality of your account credentials.</li>
            <li>You must not use the system to file false, malicious, or frivolous complaints.</li>
            <li>You must not attempt to access, modify, or disrupt other users' accounts or system data.</li>
            <li>You must comply with all applicable CLSU policies and regulations while using the system.</li>
        </ul>

        <h2>5. Account Registration</h2>
        <p>When creating an account, you agree to:</p>
        <ul>
            <li>Provide truthful registration information.</li>
            <li>Maintain the security of your password and account.</li>
            <li>Promptly notify SDRU of any unauthorized use of your account.</li>
        </ul>
        <p>SDRU reserves the right to suspend or terminate accounts that violate these terms.</p>

        <h2>6. Complaint Filing and Processing</h2>
        <ul>
            <li>All complaints filed through DARIS are subject to review and evaluation by authorized SDRU personnel.</li>
            <li>Filing a complaint does not guarantee that action will be taken or that a hearing will be scheduled.</li>
            <li>Users will be notified of case updates through the system's notification features.</li>
            <li>Users must attend scheduled hearings and respond to requests for information in a timely manner.</li>
        </ul>

        <h2>7. Confidentiality</h2>
        <p>All complaint information is treated with strict confidentiality. Case details are accessible only to the complainant, respondent, and authorized SDRU personnel involved in the case. Unauthorized disclosure of case information is prohibited.</p>

        <h2>8. Prohibited Conduct</h2>
        <p>Users shall not:</p>
        <ul>
            <li>Use the system for any unlawful purpose.</li>
            <li>Impersonate another person or misrepresent their identity.</li>
            <li>Submit complaints that are knowingly false or misleading.</li>
            <li>Interfere with the proper operation of the system.</li>
            <li>Attempt to circumvent system security measures.</li>
        </ul>

        <h2>9. Intellectual Property</h2>
        <p>All content, design, and functionality of DARIS are the property of CLSU and are protected by applicable intellectual property laws. You may not reproduce, distribute, or create derivative works from any part of the system without prior written consent.</p>

        <h2>10. Limitation of Liability</h2>
        <p>CLSU and SDRU shall not be held liable for any indirect, incidental, or consequential damages arising from the use of or inability to use DARIS. The system is provided "as is" without warranties of any kind.</p>

        <h2>11. Modifications to Terms</h2>
        <p>SDRU reserves the right to modify these Terms of Service at any time. Users will be notified of significant changes through the system. Continued use of DARIS after changes constitutes acceptance of the modified terms.</p>

        <h2>12. Data Privacy</h2>
        <p>DARIS handles personal information in accordance with applicable privacy laws, including Republic Act No. 10173, the <a href="https://officialgazette.gov.ph/2012/08/15/republic-act-no-10173/" target="_blank" rel="noopener noreferrer">Data Privacy Act of 2012</a>. Please review the <a href="{{ route('auth.privacy') }}">Privacy Policy</a> for details about information DARIS collects, how it is used and retained, and how to submit a privacy request.</p>

        <h2>13. Contact Information</h2>
        <p>For questions or concerns about these Terms of Service, please contact the Student Discipline and Reformation Unit through the messaging feature in DARIS or visit the SDRU office during business hours.</p>
    </div>

    <div class="legal-footer">
        <a href="{{ route('auth.privacy') }}">Privacy Policy</a>
    </div>
</body>

</html>
