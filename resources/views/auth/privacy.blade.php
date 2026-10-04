<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | DARIS</title>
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
        <h1>Privacy Policy</h1>
        <p class="legal-updated">Last updated: October 4, 2026</p>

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

        <h2>4. Data Privacy Act of 2012</h2>
        <p>DARIS processes personal information in accordance with Republic Act No. 10173, the <a href="https://officialgazette.gov.ph/2012/08/15/republic-act-no-10173/" target="_blank" rel="noopener noreferrer">Data Privacy Act of 2012</a>, its implementing rules, and other applicable requirements. Personal information is processed for declared and legitimate university and student-discipline purposes, in a way that is relevant and proportionate to those purposes. Depending on the processing, the lawful basis may include consent, fulfillment of a legal obligation, or another basis permitted by the Act; use of DARIS does not mean that consent is the basis for every processing activity.</p>
        <p>We aim to provide clear information about how personal data is used, restrict access to authorized personnel, and retain information according to applicable institutional records requirements. Complaint and disciplinary records may need to be retained even after an account is closed.</p>

        <h2>5. Information Sharing</h2>
        <p>Your personal information is shared only with:</p>
        <ul>
            <li><strong>Authorized SDRU Personnel:</strong> Staff directly involved in processing your complaint or case.</li>
            <li><strong>System Administrators:</strong> Personnel responsible for maintaining and securing the system.</li>
            <li><strong>Institutional Authorities:</strong> When required by CLSU policy, legal obligation, or for the protection of rights and safety.</li>
        </ul>
        <p>We do not sell, rent, or share your personal information with third parties for commercial purposes.</p>

        <h2>6. Data Security</h2>
        <p>We implement industry-standard security measures to protect your data, including:</p>
        <ul>
            <li>Encrypted password storage using bcrypt hashing.</li>
            <li>CSRF protection on all form submissions.</li>
            <li>Role-based access control limiting data visibility to authorized personnel.</li>
            <li>Secure session management with automatic timeout.</li>
            <li>Audit logging of all system activities.</li>
        </ul>

        <h2>7. Data Retention</h2>
        <p>Account and complaint data are retained for the duration of the user's association with CLSU and for a period required by institutional records retention policies. Audit logs are maintained for security and compliance purposes.</p>

        <h2>8. Your Rights</h2>
        <p>Subject to the conditions and exceptions in applicable law, data subjects may have the right to be informed about processing; access and request correction of personal data; object to or request the blocking, removal, or destruction of data in qualifying circumstances; request data portability where applicable; and seek redress or file a complaint with the National Privacy Commission. Requests may be submitted to the SDRU through DARIS messaging or by visiting the SDRU office. We may need to verify your identity and may retain or continue processing records where the law or institutional retention requirements permit or require it.</p>
        <p>The rights and remedies available under the Act depend on the circumstances. See the <a href="https://privacy.gov.ph/the-data-privacy-act-and-its-irr/" target="_blank" rel="noopener noreferrer">National Privacy Commission's Data Privacy Act and implementing rules</a> for more information.</p>

        <h2>9. Cookies and Session Data</h2>
        <p>DARIS uses strictly necessary cookies to maintain your logged-in state and protect against cross-site request forgery. A cookie consent banner is displayed on your first visit to inform you of cookie usage and to record your preference. Your consent choice is stored in a cookie that expires after 12 months.</p>

        <h2>10. Children's Privacy</h2>
        <p>DARIS is designed for use by college students who are 18 years of age or older. We do not knowingly collect personal information from individuals under the age of 18.</p>

        <h2>11. Changes to This Policy</h2>
        <p>We may update this Privacy Policy from time to time. Significant changes will be communicated through the system. Your continued use of DARIS after changes are posted constitutes acceptance of the updated policy.</p>

        <h2>12. Contact Information</h2>
        <p>For questions, concerns, or requests regarding your personal data or this Privacy Policy, please contact the Student Discipline and Reformation Unit through the messaging feature in DARIS or visit the SDRU office during business hours.</p>
    </div>

    <div class="legal-footer">
        <a href="{{ route('auth.terms') }}">Terms of Service</a>
    </div>
</body>

</html>
