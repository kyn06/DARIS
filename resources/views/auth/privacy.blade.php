<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - DARIS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    @include('layouts.theme-init')
    <script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20260928a">
</head>

<body>
    <button type="button" class="theme-toggle auth-theme-toggle" aria-label="Toggle dark mode"></button>
    <img class="seal" src="{{ asset('assets/clsulogo.png') }}" alt="CLSU logo">
    <p class="org-name">Office of Student Affairs - Student<br>Discipline and Reformation Unit</p>

    <a class="legal-back" href="{{ route('auth.create_acc') }}">&#8592; Back</a>

    <div class="legal-page">
        <h1>Privacy Policy</h1>
        <p class="legal-updated">Last updated: August 19, 2026</p>

        <h2>1. Introduction</h2>
        <p>The Student Discipline and Reformation Unit (SDRU) of CLSU is committed to protecting the privacy of users of the Discipline and Reformation Information System (DARIS). This Privacy Policy explains how we collect, use, store, and protect your personal information.</p>

        <h2>2. Information We Collect</h2>
        <p>When you use DARIS, we collect the following information:</p>
        <ul>
            <li><strong>Account Information:</strong> Full name, email address, role, and account creation date.</li>
            <li><strong>Complaint Data:</strong> Details submitted in complaint forms, including descriptions, evidence, and related communications.</li>
            <li><strong>System Activity:</strong> Login timestamps, actions performed within the system, and audit log entries.</li>
            <li><strong>Device Information:</strong> IP address and browser user-agent string for security and audit purposes.</li>
        </ul>

        <h2>3. How We Use Your Information</h2>
        <p>We use the collected information for the following purposes:</p>
        <ul>
            <li>To process and manage student complaints and disciplinary cases.</li>
            <li>To authenticate users and manage account access.</li>
            <li>To send notifications related to case updates and system activity.</li>
            <li>To maintain audit logs for security and accountability.</li>
            <li>To generate anonymized reports for institutional planning.</li>
            <li>To comply with institutional policies and regulatory requirements.</li>
        </ul>

        <h2>4. Information Sharing</h2>
        <p>Your personal information is shared only with:</p>
        <ul>
            <li><strong>Authorized SDRU Personnel:</strong> Staff directly involved in processing your complaint or case.</li>
            <li><strong>System Administrators:</strong> Personnel responsible for maintaining and securing the system.</li>
            <li><strong>Institutional Authorities:</strong> When required by CLSU policy, legal obligation, or for the protection of rights and safety.</li>
        </ul>
        <p>We do not sell, rent, or share your personal information with third parties for commercial purposes.</p>

        <h2>5. Data Security</h2>
        <p>We implement industry-standard security measures to protect your data, including:</p>
        <ul>
            <li>Encrypted password storage using bcrypt hashing.</li>
            <li>CSRF protection on all form submissions.</li>
            <li>Role-based access control limiting data visibility to authorized personnel.</li>
            <li>Secure session management with automatic timeout.</li>
            <li>Audit logging of all system activities.</li>
        </ul>

        <h2>6. Data Retention</h2>
        <p>Account and complaint data are retained for the duration of the user's association with CLSU and for a period required by institutional records retention policies. Audit logs are maintained for security and compliance purposes.</p>

        <h2>7. Your Rights</h2>
        <p>As a user of DARIS, you have the right to:</p>
        <ul>
            <li>Access the personal information associated with your account.</li>
            <li>Request corrections to inaccurate information.</li>
            <li>Request deletion of your account, subject to institutional retention requirements.</li>
            <li>Receive notifications about your case status and system updates.</li>
        </ul>

        <h2>8. Cookies and Session Data</h2>
        <p>DARIS uses strictly necessary cookies to maintain your logged-in state and protect against cross-site request forgery. A cookie consent banner is displayed on your first visit to inform you of cookie usage and to record your preference. Your consent choice is stored in a cookie that expires after 12 months.</p>

        <h2>9. Children's Privacy</h2>
        <p>DARIS is designed for use by college students who are 18 years of age or older. We do not knowingly collect personal information from individuals under the age of 18.</p>

        <h2>10. Changes to This Policy</h2>
        <p>We may update this Privacy Policy from time to time. Significant changes will be communicated through the system. Your continued use of DARIS after changes are posted constitutes acceptance of the updated policy.</p>

        <h2>11. Contact Information</h2>
        <p>For questions, concerns, or requests regarding your personal data or this Privacy Policy, please contact the Student Discipline and Reformation Unit through the messaging feature in DARIS or visit the SDRU office during business hours.</p>
    </div>

    <div class="legal-footer">
        <a href="{{ route('auth.terms') }}">Terms of Service</a>
    </div>
</body>

</html>
