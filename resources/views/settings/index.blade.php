<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Settings | DARIS</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
        <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
        <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
        <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261016d">
        <link rel="stylesheet" href="{{ asset('css/accounts.css') }}?v=restore-20260930f">
        <link rel="stylesheet" href="{{ asset('css/settings.css') }}?v=20261016g">
        <link rel="stylesheet" href="{{ asset('css/searchable-select.css') }}?v=20261016a">
        <script src="{{ asset('js/searchable-select.js') }}?v=20261016a" defer></script>
    </head>

    <body>
        <div class="dashboard-shell">
            @include('layouts.sidebar')

            <div class="app-content">
                @include('layouts.topbar', ['pageTitle' => 'Settings'])

                <section class="panel settings-panel">
                    <div class="panel-heading">
                        <div>
                            <h2 class="panel-heading-title">Account Settings</h2>
                            <p class="panel-heading-description">Manage your personal information</p>
                        </div>
                    </div>

                    <div class="panel-body">
                        @if ($success)
                            <div class="alert alert-success">{{ $success }}</div>
                        @endif

                        @if (!empty($errors))
                            <div class="alert alert-error">
                                @foreach ($errors as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="settings-group">
                            <div class="settings-group-header">
                                <h3 class="settings-group-title"><i class="bi bi-person-circle"></i> Profile Picture</h3>
                                <p class="settings-group-desc">Upload a photo and crop it to frame your profile picture.</p>
                            </div>

                            <div class="settings-avatar-section">
                                <div class="settings-avatar" id="settings-avatar">
                                    @if (!empty($user['profile_pic']))
                                        <img src="{{ profile_pic_url($user) }}" alt="Profile photo">
                                    @else
                                        {{ strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1)) }}
                                    @endif
                                </div>
                                <div class="settings-avatar-info">
                                    <div class="settings-avatar-name">{{ ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '') }}</div>
                                    <div class="settings-avatar-email">{{ $user['email'] ?? '' }}</div>
                                    <div class="settings-avatar-role">{{ ucwords(str_replace(['-', '_'], ' ', $user['role'] ?? '')) }}</div>
                                </div>
                            </div>

                            <label class="btn btn-secondary" style="cursor:pointer;width:fit-content;" for="settings-profile-pic-input">
                                <i class="bi bi-camera"></i> {!! !empty($user['profile_pic']) ? 'Change Photo' : 'Upload Photo' !!}
                            </label>

                            @if (!empty($user['profile_pic']))
                                <form method="POST" action="{{ route('settings.index') }}" data-no-ajax="true" style="display:inline-block;margin-left:8px;">
                                    {!! \App\Helpers\Security::csrfField() !!}
                                    <input type="hidden" name="action" value="remove_profile_pic">
                                    <button class="btn btn-remove" type="submit" style="background:#eef1ee;color:#3f4c3e"><i class="bi bi-trash"></i> Remove Photo</button>
                                </form>
                            @endif

                            <input type="file" id="settings-profile-pic-input" accept="image/jpeg,image/png,image/webp" style="display:none;">

                            <div id="profile-pic-crop-modal" class="crop-modal" style="display:none;">
                                <div class="crop-modal-card">
                                    <div class="crop-modal-header">
                                        <strong>Crop your photo</strong>
                                        <button type="button" class="crop-modal-close" data-crop-cancel aria-label="Close">&times;</button>
                                    </div>
                                    <div class="crop-modal-body">
                                        <img id="profile-pic-crop-image" alt="Photo to crop">
                                    </div>
                                    <div class="crop-modal-actions">
                                        <button type="button" class="btn btn-secondary" data-crop-cancel>Cancel</button>
                                        <button type="button" class="btn btn-primary" id="profile-pic-crop-apply"><i class="bi bi-check-lg"></i> Save Photo</button>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('settings.index') }}" id="profile-pic-upload-form" class="settings-form" style="display:none;">
                                {!! \App\Helpers\Security::csrfField() !!}
                                <input type="hidden" name="action" value="update_profile_pic">
                                <input type="hidden" name="profile_pic_data_url" id="profile-pic-data-url">
                            </form>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-header">
                                <h3 class="settings-group-title"><i class="bi bi-person"></i> Personal Information</h3>
                                <p class="settings-group-desc">Update your personal details and contact information.</p>
                            </div>

                            <form method="POST" action="{{ route('settings.index') }}" class="settings-form settings-profile-form" data-sicms-validate>
                                {!! \App\Helpers\Security::csrfField() !!}

                                <div class="settings-fields settings-personal-fields">
                                    <div class="settings-field-row settings-name-row">
                                        <div class="settings-field">
                                            <label for="first_name">First Name <span class="required">*</span></label>
                                            <input type="text" id="first_name" name="first_name" value="{{ $old['first_name'] ?? '' }}" required maxlength="100">
                                            {!! field_error_html($fieldErrors, 'first_name') !!}
                                        </div>
                                        <div class="settings-field">
                                            <label for="last_name">Last Name <span class="required">*</span></label>
                                            <input type="text" id="last_name" name="last_name" value="{{ $old['last_name'] ?? '' }}" required maxlength="100">
                                            {!! field_error_html($fieldErrors, 'last_name') !!}
                                        </div>
                                    </div>

                                    <div class="settings-field-row settings-contact-row">
                                        <div class="settings-field">
                                            <label for="phone_number">Phone Number</label>
                                            <input type="text" id="phone_number" name="phone_number" value="{{ $old['phone_number'] ?? '' }}" maxlength="20" placeholder="e.g. 09XXXXXXXXX" data-sicms-phone>
                                            {!! field_error_html($fieldErrors, 'phone_number') !!}
                                        </div>
                                        <div class="settings-field">
                                            <label for="{{ $isStaffView ? 'email' : 'email_readonly' }}">Email{!! $isStaffView ? ' <span class="required">*</span>' : '' !!}</label>
                                            @if ($isStaffView)
                                                <input type="email" id="email" name="email" value="{{ $old['email'] ?? $user['email'] ?? '' }}" required maxlength="255">
                                                <span class="settings-field-note">This updates only your own sign-in email.</span>
                                                {!! field_error_html($fieldErrors, 'email') !!}
                                            @else
                                                <input type="email" id="email_readonly" value="{{ $user['email'] ?? '' }}" disabled>
                                                <span class="settings-field-note">Email cannot be changed.</span>
                                            @endif
                                        </div>
                                        <div class="settings-field">
                                            <label for="gender">Sex <span class="required">*</span></label>
                                            <x-forms.sex-select id="gender" name="gender" :value="$old['gender'] ?? ''" :required="true" />
                                            {!! field_error_html($fieldErrors, 'gender') !!}
                                        </div>
                                    </div>

                                    <div class="settings-field-row settings-address-row">
                                        <div class="settings-field settings-address-field">
                                            <label for="address">Address</label>
                                            <textarea id="address" name="address" rows="2" placeholder="Enter your address">{{ $old['address'] ?? '' }}</textarea>
                                        </div>
                                        @if ($isPortalAccount)
                                            <div class="settings-field">
                                                <label for="birthday">Birthday / Date of Birth <span class="required">*</span></label>
                                                <input type="date" id="birthday" name="birthday" value="{{ $old['birthday'] ?? '' }}" max="{{ date('Y-m-d') }}" required>
                                                <span class="settings-field-note">Cannot be a future date. Your age on complaints is calculated from it.</span>
                                                {!! field_error_html($fieldErrors, 'birthday') !!}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @if ($isStudent)
                                    <div class="settings-section-header">
                                        <h3 class="settings-section-title"><i class="bi bi-mortarboard"></i> Student Information</h3>
                                        <p class="settings-section-description">
                                            These details are required so you can submit and track your complaints.
                                        </p>
                                    </div>

                                    <div class="settings-fields settings-student-fields">
                                        <div class="settings-field-row settings-student-row">
                                            <div class="settings-field settings-field-short">
                                                <label for="student_number">Student Number <span class="required">*</span></label>
                                                <input type="text" id="student_number" name="student_number" value="{{ $old['student_number'] ?? '' }}" maxlength="50" placeholder="e.g. 12-3456" required>
                                                {!! field_error_html($fieldErrors, 'student_number') !!}
                                            </div>

                                            <div class="settings-field">
                                                <label for="college">College <span class="required">*</span></label>
                                                <select id="college" name="college" required>
                                                    <option value="">Select College</option>
                                                    @foreach (\App\Helpers\Colleges::all() as $collegeOption)
                                                        <option value="{{ $collegeOption }}" {!! ($old['college'] ?? '') === $collegeOption ? 'selected' : '' !!}>
                                                            {{ $collegeOption }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                {!! field_error_html($fieldErrors, 'college') !!}
                                            </div>

                                            <div class="settings-field">
                                                <label for="course">Course/Program <span class="required">*</span></label>
                                                <select id="course" name="course" required {!! empty($old['college']) ? 'disabled' : '' !!}>
                                                    <option value="">{!! empty($old['college']) ? 'Select a college first' : 'Select Course/Program' !!}</option>
                                                    @foreach (\App\Helpers\Courses::forCollege($old['college'] ?? '') as $courseOption)
                                                        <option value="{{ $courseOption }}" {!! ($old['course'] ?? '') === $courseOption ? 'selected' : '' !!}>
                                                            {{ $courseOption }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                {!! field_error_html($fieldErrors, 'course') !!}
                                            </div>
                                            <div class="settings-field settings-field-short">
                                                <label for="section">Year &amp; Section <span class="required">*</span></label>
                                                <x-forms.year-section-input id="section" name="section" :value="$old['section'] ?? ''" :required="true" placeholder="e.g., 4-2" aria-describedby="sectionHint" />
                                                <small id="sectionHint" class="settings-field-note settings-hint">Enter your year and section (e.g., 4-2).</small>
                                                {!! field_error_html($fieldErrors, 'section') !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($isEmployee)
                                    <div class="settings-section-header">
                                        <h3 class="settings-section-title"><i class="bi bi-briefcase"></i> Employee Information</h3>
                                        <p class="settings-section-description">These details identify your role at CLSU and prefill your complaint submissions.</p>
                                    </div>

                                    <div class="settings-fields">
                                        <div class="settings-field">
                                            <label for="employee_number">Employee Number <span class="required">*</span></label>
                                            <input id="employee_number" name="employee_number" value="{{ $old['employee_number'] ?? '' }}" maxlength="50" required>
                                            {!! field_error_html($fieldErrors, 'employee_number') !!}
                                        </div>
                                        <div class="settings-field">
                                            <label for="department">College/Office/Department <span class="required">*</span></label>
                                            <x-forms.affiliation-select id="department" name="department" :value="$old['department'] ?? ''" :required="true" aria-describedby="departmentHint" />
                                            <small id="departmentHint" class="settings-field-note settings-hint">Type to search. If your unit is not listed, choose the college or office it belongs to.</small>
                                            {!! field_error_html($fieldErrors, 'department') !!}
                                        </div>
                                        <div class="settings-field">
                                            <label for="position">Position <span class="required">*</span></label>
                                            <input id="position" name="position" value="{{ $old['position'] ?? '' }}" maxlength="255" required>
                                            {!! field_error_html($fieldErrors, 'position') !!}
                                        </div>
                                    </div>
                                @elseif ($isPrivateIndividual)
                                    <div class="settings-section-header">
                                        <h3 class="settings-section-title"><i class="bi bi-person-vcard"></i> Individual Information</h3>
                                        <p class="settings-section-description">Tell us how you are connected to CLSU.</p>
                                    </div>

                                    <div class="settings-fields">
                                        <div class="settings-field">
                                            <label for="relationship_to_clsu">Relationship to CLSU <span class="required">*</span></label>
                                            <input id="relationship_to_clsu" name="relationship_to_clsu" value="{{ $old['relationship_to_clsu'] ?? '' }}" maxlength="255" required>
                                            {!! field_error_html($fieldErrors, 'relationship_to_clsu') !!}
                                        </div>
                                    </div>
                                @endif

                                <div class="settings-actions">
                                    <button type="submit" class="btn btn-primary" data-sicms-processing-label="Saving Changes..." data-sicms-processing-modal="true"><i class="bi bi-check2"></i> Save Changes</button>
                                </div>
                            </form>
                        </div>

                        <div class="settings-group">
                            <div class="settings-group-header">
                                <h3 class="settings-group-title"><i class="bi bi-shield-lock"></i> Change Password</h3>
                                <p class="settings-group-desc">
                                    {!! $hasPassword
                                        ? 'Use your current password to set a new one.'
                                        : 'Your account was created with Google. Set a password to also log in with your email.' !!}
                                </p>
                            </div>

                            @if (!$hasPassword && $user['auth_provider'] === 'google')
                                <div class="alert alert-warning">
                                    <i class="bi bi-key"></i>
                                    Set a password below so you can also log in with your email and password. Your Google sign-in will keep working.
                                </div>
                            @endif

                            <form method="POST" action="{{ route('settings.index') }}" class="settings-form settings-password-form" data-sicms-validate>
                                {!! \App\Helpers\Security::csrfField() !!}
                                <input type="hidden" name="action" value="change_password">

                                @if ($pwSuccess)
                                    <div class="alert alert-success">{{ $pwSuccess }}</div>
                                @endif

                                @if (!empty($pwErrors))
                                    <div class="alert alert-error">
                                        @foreach ($pwErrors as $error)
                                            <div>{{ $error }}</div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="settings-fields">
                                    @if ($hasPassword)
                                        <div class="settings-field">
                                            <label for="current_password">Current Password <span class="required">*</span></label>
                                            <div class="password-wrapper">
                                                <input
                                                    type="password"
                                                    id="current_password"
                                                    name="current_password"
                                                    autocomplete="current-password"
                                                    placeholder="Enter your current password"
                                                    required
                                                >
                                                <button type="button" class="password-toggle" aria-label="Show password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            {!! field_error_html($pwFieldErrors, 'current_password') !!}
                                        </div>
                                    @endif

                                    <div class="settings-field-row">
                                        <div class="settings-field">
                                            <label for="new_password">{!! $hasPassword ? 'New Password' : 'Add New Password' !!} <span class="required">*</span></label>
                                            <div class="password-wrapper">
                                                <input
                                                    type="password"
                                                    id="new_password"
                                                    name="new_password"
                                                    autocomplete="new-password"
                                                    placeholder="12+ chars, upper & lowercase, number & symbol"
                                                    required
                                                    minlength="12"
                                                    pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{12,}"
                                                    title="At least 12 characters including uppercase and lowercase letters, a number, and a symbol."
                                                    aria-describedby="newPasswordHint"
                                                >
                                                <button type="button" class="password-toggle" aria-label="Show password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            <small id="newPasswordHint" class="settings-field-note settings-hint"><i class="bi bi-info-circle"></i> Password must be at least 12 characters long and include an uppercase letter, a lowercase letter, a number, and a symbol.</small>
                                            {!! field_error_html($pwFieldErrors, 'new_password') !!}
                                        </div>

                                        <div class="settings-field">
                                            <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
                                            <div class="password-wrapper">
                                                <input
                                                    type="password"
                                                    id="confirm_password"
                                                    name="confirm_password"
                                                    autocomplete="new-password"
                                                    placeholder="Re-enter your new password"
                                                    required
                                                    minlength="12"
                                                    data-sicms-match="#new_password"
                                                >
                                                <button type="button" class="password-toggle" aria-label="Show password">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                            {!! field_error_html($pwFieldErrors, 'confirm_password') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="settings-actions">
                                    <button type="submit" class="btn btn-primary" data-sicms-processing-label="Saving Changes..." data-sicms-processing-modal="true"><i class="bi bi-check2"></i> Confirm</button>
                                </div>
                            </form>
                        </div>

                        @if ($isStaffView)
                            <section class="integrations-data-page">
                                <header class="integrations-page-header">
                                    <h2>Integrations &amp; Data</h2>
                                    <p>Manage your connected Google services and sign-in link.</p>
                                </header>

                                <div class="google-integration-card">
                                    <div class="google-card-header">
                                        <div class="google-brand">
                                            <span class="google-brand-icon" aria-hidden="true"><i class="bi bi-google"></i></span>
                                            <div class="google-brand-copy">
                                                <h3>Google Account</h3>
                                                @if ($calConnected)
                                                    <span class="google-account-email">{{ $calEmail ?: 'Google account' }}</span>
                                                @else
                                                    <span class="google-account-email">Connecting updates your DARIS email to the verified email of the Google account you choose.</span>
                                                @endif
                                            </div>
                                        </div>

                                        <span class="google-status-pill{!! $calConnected ? ' is-connected' : '' !!}">
                                            <span class="cal-status-dot{!! $calConnected ? ' connected' : '' !!}"></span>
                                            {!! $calConnected ? 'Connected' : 'Not connected' !!}
                                        </span>
                                    </div>

                                    <div class="google-service-list" aria-label="Google services">
                                        <span class="google-service-chip{!! $calConnected ? ' is-active' : '' !!}"><i class="bi bi-calendar-check"></i> Calendar</span>
                                        <span class="google-service-chip{!! $calConnected ? ' is-active' : '' !!}"><i class="bi bi-envelope-check"></i> Gmail</span>
                                        <span class="google-service-chip{!! $calConnected ? ' is-active' : '' !!}"><i class="bi bi-cloud-check"></i> Drive</span>
                                    </div>

                                    <form method="POST" action="{{ route('settings.index') }}" class="settings-form google-service-form" data-confirm-title="Disconnect Google account?" data-confirm="{!! $calConnected ? e('Existing calendar events will remain, but future synchronization and connected email features will stop. Your Sign in with Google link is not affected.' . ($driveEvidenceCount > 0 ? ' ' . $driveEvidenceCount . ' evidence file(s) are stored in this Google account\'s Drive and will no longer open in DARIS until the same account is reconnected.' : '')) : '' !!}" data-confirm-button="Yes, disconnect" data-confirm-icon="warning">
                                        {!! \App\Helpers\Security::csrfField() !!}
                                        <input type="hidden" name="action" value="disconnect_calendar">

                                        @if ($calMessage)
                                            <div class="alert alert-success">{{ $calMessage }}</div>
                                        @endif

                                        @if ($calError)
                                            <div class="alert alert-error">
                                                @foreach ((array) $calError as $calErrLine)
                                                    <div>{{ $calErrLine }}</div>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if ($calSuccess)
                                            <div class="alert alert-success">{{ $calSuccess }}</div>
                                        @endif

                                        <div class="settings-fields">
                                            <div class="google-connection-row">
                                                <div class="settings-cal-info">
                                                    <span class="settings-field-note">
                                                        @if ($calConnected)
                                                            Hearings sync to Calendar, case emails can use Gmail, and {{ $isPerUserCalendarRole ? 'evidence you upload (and evidence complainants and respondents add to cases assigned to you)' : 'evidence SDRU Staff upload' }} is saved in a private "DARIS Evidence" folder in this account's Google Drive. DARIS never shares these files.
                                                        @else
                                                            Connect to enable calendar sync and Gmail sending. The system mailbox remains available. Until then, evidence is kept on the DARIS server.
                                                        @endif
                                                    </span>
                                                    @if ($calConnected)
                                                        <span class="settings-field-note">
                                                            <strong>Keep these files in the DARIS Evidence folder.</strong> If this Google account is disconnected, its files are deleted or moved, or access is lost, those attachments can no longer be opened in DARIS.
                                                            @if ($driveEvidenceCount > 0) {{ $driveEvidenceCount }} evidence file(s) are currently stored there. @endif
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="google-actions">
                                                    <a class="google-diagnostics-link" href="{{ route('auth.google_connect_calendar') }}?diag=1" target="_blank" rel="noopener">Connection diagnostics</a>

                                                    @if ($calConnected)
                                                        <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Disconnect Calendar, Gmail &amp; Drive</button>
                                                    @else
                                                        <a class="btn btn-primary" href="{{ route('auth.google_connect_calendar') }}"><i class="bi bi-google"></i> Connect Google</a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </form>

                                    <form method="POST" action="{{ route('settings.index') }}" class="settings-form google-service-form google-signin-form" {!! $googleLinked ? 'data-confirm-title="Unlink Google sign-in?" data-confirm="You will still be able to sign in with your email address and password. Your Google Calendar, Gmail, and Drive connection is not affected." data-confirm-button="Yes, unlink" data-confirm-icon="warning"' : '' !!}>
                                        {!! \App\Helpers\Security::csrfField() !!}
                                        <input type="hidden" name="action" value="{!! $googleLinked ? 'unlink_google_signin' : 'link_google_signin' !!}">

                                        @if ($googleLinkSuccess)
                                            <div class="alert alert-success">{{ $googleLinkSuccess }}</div>
                                        @endif

                                        @if ($googleLinkError)
                                            <div class="alert alert-error">{{ $googleLinkError }}</div>
                                        @endif

                                        <div class="settings-fields">
                                            <div class="google-signin-row">
                                                <div class="settings-cal-info">
                                                    <div class="google-signin-title">
                                                        <strong>Google Sign-in</strong>
                                                        <span class="google-status-pill{!! $googleLinked ? ' is-connected' : '' !!}">
                                                            <span class="cal-status-dot{!! $googleLinked ? ' connected' : '' !!}"></span>
                                                            {!! $googleLinked ? 'Linked' . ($googleLinkedAt !== '' ? ' on ' . date('M d, Y', strtotime($googleLinkedAt)) : '') : 'Not linked' !!}
                                                        </span>
                                                    </div>

                                                    <span class="settings-field-note">
                                                        @if ($googleLinked)
                                                            Google sign-in is enabled. Unlinking keeps your email and password available and leaves the Google services connected.
                                                        @elseif ($calConnected && $isPerUserCalendarRole)
                                                            Link the Google account already connected above. Calendar, Gmail, and Drive will stay connected.
                                                        @elseif ($calConnected)
                                                            This shared office connection cannot be used as an individual Google sign-in.
                                                        @else
                                                            Connect Google above to enable Google sign-in.
                                                        @endif
                                                    </span>
                                                </div>

                                                @if ($googleLinked)
                                                    <button type="submit" class="btn btn-secondary"><i class="bi bi-link-45deg"></i> Unlink Google sign-in</button>
                                                @elseif ($calConnected && $isPerUserCalendarRole)
                                                    <button type="submit" class="btn btn-secondary"><i class="bi bi-link-45deg"></i> Link Google sign-in</button>
                                                @endif
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                @if (in_array($roleKey, ['head-of-sdru', 'sdru-head'], true))
                                    <div class="system-backup-card">
                                        <form method="POST" action="{{ route('settings.index') }}" class="settings-form system-backup-form" data-confirm-title="Create encrypted backup?" data-confirm="The backup includes the database and important case files. It will be saved to the server's backups folder." data-confirm-button="Create Backup" data-confirm-icon="warning">
                                            {!! \App\Helpers\Security::csrfField() !!}
                                            <input type="hidden" name="action" value="create_backup">

                                            <div class="settings-section-header settings-subsection">
                                                <h3 class="settings-section-title"><i class="bi bi-cloud-arrow-up"></i> System Backup</h3>
                                                <p class="settings-section-description">Create an encrypted, compressed backup of the database and important case files. The archive is saved to the server's <code>backups/</code> folder and is never publicly accessible. The password is not stored.</p>
                                            </div>

                                            @if ($backupSuccess)
                                                <div class="alert alert-success">{{ $backupSuccess }}</div>
                                            @endif

                                            @if ($backupError)
                                                <div class="alert alert-error">{{ $backupError }}</div>
                                            @endif

                                            <div class="settings-fields">
                                                <div class="settings-field">
                                                    <label for="backup_password">Backup password</label>
                                                    <div class="password-wrapper">
                                                        <input id="backup_password" type="password" name="backup_password" minlength="12" required autocomplete="new-password" placeholder="At least 12 characters">
                                                        <button type="button" class="password-toggle" aria-label="Show password"><i class="bi bi-eye"></i></button>
                                                    </div>
                                                    <span class="settings-field-note">Keep this password securely. It is required for recovery and cannot be recovered from the system.</span>
                                                </div>
                                            </div>

                                            <div class="settings-actions">
                                                <button type="submit" class="btn btn-primary" data-sicms-processing-label="Creating Backup..." data-sicms-processing-modal="true"><i class="bi bi-cloud-arrow-up"></i> Create Backup</button>
                                            </div>

                                            @if ($localBackups)
                                                <div class="settings-subsection" style="margin-top:1.25rem;">
                                                    <h4 class="settings-section-title" style="font-size:.95rem;"><i class="bi bi-archive"></i> Stored Backups</h4>
                                                    <div style="display:flex;flex-direction:column;gap:.5rem;">
                                                        @foreach ($localBackups as $storedBackup)
                                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                                                                <span style="font-size:.875rem;">
                                                                    <strong>{{ $storedBackup['filename'] }}</strong><br>
                                                                    <span class="settings-field-note">{{ $storedBackup['created_at'] }} &middot; {{ $storedBackup['size_label'] }}</span>
                                                                </span>
                                                                <a class="btn btn-secondary" href="{{ (route('settings.backup_download') . '?file=' . rawurlencode($storedBackup['filename'])) }}"><i class="bi bi-download"></i> Download</a>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </form>
                                    </div>

                                    @php
                                        $restoreIniBytes = static function ($value) {
                                            $value = trim((string)$value);
                                            if ($value === '' || $value === '-1') return 0;
                                            $unit = strtolower(substr($value, -1));
                                            $number = (float)$value;
                                            if ($unit === 'g') return (int)($number * 1024 * 1024 * 1024);
                                            if ($unit === 'm') return (int)($number * 1024 * 1024);
                                            if ($unit === 'k') return (int)($number * 1024);
                                            return (int)$number;
                                        };
                                        $restoreUploadLimit = min(array_filter([
                                            $restoreIniBytes(ini_get('upload_max_filesize')),
                                            $restoreIniBytes(ini_get('post_max_size'))
                                        ], static function ($size) { return $size > 0; }) ?: [0]);
                                        $restoreUploadLimitLabel = $restoreUploadLimit > 0
                                            ? number_format($restoreUploadLimit / (1024 * 1024), $restoreUploadLimit >= 1024 * 1024 ? 0 : 1) . ' MB'
                                            : 'No server limit';
                                    @endphp

                                    <form method="POST" action="{{ route('settings.index') }}" enctype="multipart/form-data" class="settings-form settings-group-form system-restore-card restore-workflow" data-confirm-title="Restore the whole system?" data-confirm="The current database and case files will be REPLACED by the contents of this backup. Everyone should be logged out first. A rollback snapshot of the current state is taken automatically first." data-confirm-button="Restore Now" data-confirm-icon="warning" data-upload-limit="{{ (int)$restoreUploadLimit }}">
                                        {!! \App\Helpers\Security::csrfField() !!}
                                        <input type="hidden" name="action" value="restore_backup">

                                        <header class="restore-workflow__header">
                                            <div class="restore-workflow__eyebrow"></div>
                                            <h2>Restore from Backup</h2>
                                            <p>Restore the system from a saved DARIS backup. Review the information below before proceeding.</p>
                                        </header>

                                        @if ($restoreSuccess)
                                            <div class="alert alert-success" role="status">{!! $restoreSuccess !!}</div>
                                        @endif

                                        @if ($restoreError)
                                            <div class="alert alert-error" role="alert">{{ $restoreError }}</div>
                                        @endif

                                        <div class="restore-workflow__steps">
                                            <section class="restore-step" aria-labelledby="restore-step-select">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">1</span>
                                                    <div><h3 id="restore-step-select">Select backup</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-field">
                                                        <label for="restore_source">Backup source</label>
                                                        <select id="restore_source" name="restore_source">
                                                            @if ($localBackups)
                                                                <option value="stored">A backup stored on this server</option>
                                                            @endif
                                                            <option value="upload" {!! $localBackups ? '' : 'selected' !!}>Upload a .darisbak file from elsewhere</option>
                                                        </select>
                                                    </div>

                                                    @if ($localBackups)
                                                        <div class="restore-field" id="restore_stored_wrap">
                                                            <label for="restore_stored">Stored backup</label>
                                                            <select id="restore_stored" name="restore_stored">
                                                                @foreach ($localBackups as $storedBackup)
                                                                    <option value="{{ $storedBackup['filename'] }}">{{ $storedBackup['filename'] }} &mdash; {{ $storedBackup['created_at'] }} ({{ $storedBackup['size_label'] }})</option>
                                                                @endforeach
                                                            </select>
                                                            <p class="restore-field__hint">Using a stored backup avoids browser upload limits.</p>
                                                        </div>
                                                    @endif

                                                    <div class="restore-field" id="restore_upload_wrap">
                                                        <label for="restore_file">Backup archive</label>
                                                        <input class="restore-file-input" id="restore_file" type="file" name="restore_file" accept=".darisbak,application/octet-stream" aria-describedby="restore_file_hint restore_file_error">
                                                        <label class="restore-dropzone" for="restore_file" id="restore_dropzone">
                                                            <span class="restore-dropzone__icon" aria-hidden="true">&#8593;</span>
                                                            <span class="restore-dropzone__title">Choose a backup file or drop it here</span>
                                                            <span class="restore-dropzone__hint">.darisbak &middot; Maximum {{ $restoreUploadLimitLabel }}</span>
                                                        </label>
                                                        <div class="restore-file-selected" id="restore_file_selected" hidden>
                                                            <span class="restore-file-selected__icon" aria-hidden="true">&#10003;</span>
                                                            <span class="restore-file-selected__details">
                                                                <strong id="restore_file_name"></strong>
                                                                <small id="restore_file_meta"></small>
                                                            </span>
                                                            <button class="restore-file-remove" type="button" id="restore_file_remove" aria-label="Remove selected backup">Remove</button>
                                                        </div>
                                                        <p class="restore-field__hint" id="restore_file_hint">Your server accepts uploads up to {{ $restoreUploadLimitLabel }}. A file larger than this limit cannot be uploaded.</p>
                                                        <p class="restore-field__error" id="restore_file_error" role="alert" hidden></p>
                                                    </div>
                                                </div>
                                            </section>

                                            <section class="restore-step" aria-labelledby="restore-step-verify">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">2</span>
                                                    <div><h3 id="restore-step-verify">Verify backup</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-field">
                                                        <label for="restore_password">Backup password</label>
                                                        <div class="restore-password-wrap">
                                                            <input id="restore_password" type="password" name="restore_password" required autocomplete="off" placeholder="Enter the backup password">
                                                            <button id="restore_password_toggle" class="restore-password-toggle" type="button" aria-label="Show backup password" aria-pressed="false">Show</button>
                                                        </div>
                                                        <p class="restore-field__hint"><span aria-hidden="true">&#10003;</span> The password is checked before any system data is changed.</p>
                                                    </div>
                                                </div>
                                            </section>

                                            <section class="restore-step" aria-labelledby="restore-step-confirm">
                                                <div class="restore-step__heading">
                                                    <span class="restore-step__number">3</span>
                                                    <div><h3 id="restore-step-confirm">Confirm restore</h3></div>
                                                </div>

                                                <div class="restore-step__body">
                                                    <div class="restore-warning" role="note">
                                                        <strong><span aria-hidden="true">&#9888;</span> Current data will be replaced</strong>
                                                        <p>A snapshot of the current system will be created before restoration.</p>
                                                    </div>
                                                    <div class="restore-field">
                                                        <label for="restore_confirm">Type RESTORE to continue</label>
                                                        <input id="restore_confirm" type="text" name="restore_confirm" required autocomplete="off" placeholder="RESTORE" spellcheck="false">
                                                    </div>
                                                </div>
                                            </section>
                                        </div>

                                        <div class="restore-workflow__actions">
                                            <a class="restore-cancel" href="{{ route('settings.index') }}">Cancel</a>
                                            <button id="restore_submit" type="submit" class="btn btn-danger" disabled data-idle-label="Restore from Backup" data-sicms-processing-label="Restoring Backup..." data-sicms-processing-modal="true">
                                                <span class="restore-submit__spinner" aria-hidden="true"></span><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span class="restore-submit__label">Restore from Backup</span>
                                            </button>
                                        </div>
                                    </form>

                                    <script>
                                        (function () {
                                            var form = document.querySelector('.restore-workflow');
                                            if (!form) return;
                                            var source = form.querySelector('#restore_source');
                                            var storedWrap = form.querySelector('#restore_stored_wrap');
                                            var stored = form.querySelector('#restore_stored');
                                            var uploadWrap = form.querySelector('#restore_upload_wrap');
                                            var fileInput = form.querySelector('#restore_file');
                                            var dropzone = form.querySelector('#restore_dropzone');
                                            var selected = form.querySelector('#restore_file_selected');
                                            var fileName = form.querySelector('#restore_file_name');
                                            var fileMeta = form.querySelector('#restore_file_meta');
                                            var fileError = form.querySelector('#restore_file_error');
                                            var password = form.querySelector('#restore_password');
                                            var passwordToggle = form.querySelector('#restore_password_toggle');
                                            var confirmInput = form.querySelector('#restore_confirm');
                                            var submit = form.querySelector('#restore_submit');
                                            var uploadLimit = parseInt(form.getAttribute('data-upload-limit') || '0', 10);
                                            var chosenFile = null;

                                            function formatSize(bytes) {
                                                if (bytes < 1024) return bytes + ' B';
                                                var units = ['KB', 'MB', 'GB'];
                                                var value = bytes / 1024;
                                                var unit = 0;
                                                while (value >= 1024 && unit < units.length - 1) {
                                                    value = value / 1024;
                                                    unit++;
                                                }
                                                return value.toFixed(value >= 10 ? 0 : 1) + ' ' + units[unit];
                                            }

                                            function showFileError(message) {
                                                fileError.textContent = message;
                                                fileError.hidden = !message;
                                                if (message) fileInput.setCustomValidity(message);
                                                else fileInput.setCustomValidity('');
                                            }

                                            function updateFile() {
                                                chosenFile = fileInput.files && fileInput.files.length ? fileInput.files[0] : null;
                                                if (!chosenFile) {
                                                    selected.hidden = true;
                                                    dropzone.hidden = false;
                                                    showFileError('');
                                                    updateState();
                                                    return;
                                                }
                                                var extensionOk = /\.darisbak$/i.test(chosenFile.name);
                                                var sizeOk = !uploadLimit || chosenFile.size <= uploadLimit;
                                                if (!extensionOk) showFileError('Choose a DARIS backup archive with the .darisbak extension.');
                                                else if (!sizeOk) showFileError('This file is larger than the server upload limit of ' + formatSize(uploadLimit) + '.');
                                                else showFileError('');
                                                fileName.textContent = chosenFile.name;
                                                fileMeta.textContent = formatSize(chosenFile.size) + ' / ' + (chosenFile.type || 'DARIS backup archive');
                                                selected.hidden = false;
                                                dropzone.hidden = true;
                                                updateState();
                                            }

                                            function updateSource() {
                                                var uploading = source.value === 'upload';
                                                if (storedWrap) storedWrap.hidden = uploading;
                                                uploadWrap.hidden = !uploading;
                                                fileInput.required = uploading;
                                                if (stored) stored.disabled = uploading;
                                                fileInput.disabled = !uploading;
                                                updateState();
                                            }

                                            function updateState() {
                                                var sourceValid = source.value === 'upload'
                                                    ? !!chosenFile && /\.darisbak$/i.test(chosenFile.name) && (!uploadLimit || chosenFile.size <= uploadLimit)
                                                    : !!stored && !!stored.value;
                                                submit.disabled = !(sourceValid && password.value.length > 0 && confirmInput.value === 'RESTORE');
                                            }

                                            passwordToggle.addEventListener('click', function () {
                                                var show = password.type === 'password';
                                                password.type = show ? 'text' : 'password';
                                                passwordToggle.textContent = show ? 'Hide' : 'Show';
                                                passwordToggle.setAttribute('aria-label', show ? 'Hide backup password' : 'Show backup password');
                                                passwordToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                                            });
                                            source.addEventListener('change', updateSource);
                                            fileInput.addEventListener('change', updateFile);
                                            password.addEventListener('input', updateState);
                                            confirmInput.addEventListener('input', updateState);
                                            form.querySelector('#restore_file_remove').addEventListener('click', function () {
                                                fileInput.value = '';
                                                updateFile();
                                            });
                                            ['dragenter', 'dragover'].forEach(function (eventName) {
                                                dropzone.addEventListener(eventName, function (event) {
                                                    event.preventDefault();
                                                    dropzone.classList.add('is-dragging');
                                                });
                                            });
                                            ['dragleave', 'drop'].forEach(function (eventName) {
                                                dropzone.addEventListener(eventName, function (event) {
                                                    event.preventDefault();
                                                    dropzone.classList.remove('is-dragging');
                                                });
                                            });
                                            dropzone.addEventListener('drop', function (event) {
                                                if (!event.dataTransfer || !event.dataTransfer.files.length) return;
                                                try { fileInput.files = event.dataTransfer.files; } catch (error) { return; }
                                                updateFile();
                                            });
                                            updateSource();
                                        }());
                                    </script>
                                @endif
                            </section>
                        </div>
                        @endif

                        <div class="settings-group">
                            <div class="settings-group-header">
                                <h3 class="settings-group-title"><i class="bi bi-laptop"></i> Logged-in Devices</h3>
                                <p class="settings-group-desc">Review where your account is signed in and end sessions you no longer recognize.</p>
                            </div>

                            <div class="settings-device-list" id="settings-device-list">
                                @php
                                    $deviceIndex = 0;
                                @endphp

                                @foreach ($loginSessions as $loginSession)
                                    <div class="settings-device-row{!! $deviceIndex >= 3 ? ' settings-device-more' : '' !!}"{!! $deviceIndex >= 3 ? ' style="display:none"' : '' !!}>
                                        <div class="settings-device-icon"><i class="bi {!! stripos($loginSession['device_type'], 'mobile') !== false ? 'bi-phone' : 'bi-display' !!}"></i></div>

                                        <div class="settings-device-info">
                                            <strong>{{ $loginSession['device_type'] }}</strong>
                                            @if ((int) $loginSession['is_current'] === 1)
                                                <span class="settings-device-current"><i class="bi bi-check-circle-fill"></i> Currently logged in here</span>
                                            @endif
                                            <span>Location: {{ $loginSession['location'] ?: session_location($loginSession['ip_address']) }}{{ (int) $loginSession['is_current'] === 1 ? ' Ãƒâ€šÃ‚Â· Current connection' : '' }}</span>
                                            <span>Last login: {{ date('M d, Y h:i A', strtotime($loginSession['last_login_at'])) }}</span>
                                        </div>

                                        @if ((int) $loginSession['is_current'] !== 1)
                                            <form method="POST" action="{{ route('settings.index') }}" data-no-ajax="true" data-confirm-title="Log out this device?" data-confirm="This DARIS session will be revoked on the selected device." data-confirm-button="Yes, log out device" data-confirm-icon="warning">
                                                <input type="hidden" name="csrf_token" value="{{ csrf_token() }}">
                                                <input type="hidden" name="action" value="logout_device">
                                                <input type="hidden" name="session_id" value="{{ $loginSession['session_id'] }}">
                                                <button class="btn btn-danger" type="submit" data-sicms-processing-label="Logging out device..."><i class="bi bi-box-arrow-right"></i> Log Out</button>
                                            </form>
                                        @endif
                                    </div>

                                    @php
                                        $deviceIndex++; endforeach;
                                    @endphp

                                @if ($deviceIndex > 5)
                                    <button type="button" id="settings-device-load-more" class="btn btn-secondary" style="margin-top:10px;width:100%;"><i class="bi bi-chevron-down"></i> Load More Devices</button>
                                @endif

                                @if (empty($loginSessions))
                                    <p class="settings-field-note">No active devices were found.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
            (function () {
                var college = document.getElementById('college');
                var course = document.getElementById('course');
                var section = document.getElementById('section');
                var programsByCollege = {!! json_encode(\App\Helpers\Courses::byCollege(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};

                if (!college || !course || !section) return;

                function loadPrograms(preserveSelection) {
                    var previous = preserveSelection ? course.value : '';
                    var programs = programsByCollege[college.value] || [];
                    course.replaceChildren(new Option(programs.length ? 'Select Course/Program' : 'Select a college first', ''));
                    programs.forEach(function (program) {
                        course.add(new Option(program, program));
                    });
                    course.disabled = programs.length === 0;
                    if (previous && programs.includes(previous)) course.value = previous;
                }

                college.addEventListener('change', function () {
                    loadPrograms(false);
                });

                // Year & Section is typed and does not depend on the program, so it is kept.
                section.addEventListener('change', function () {
                    section.value = section.value.toUpperCase().replace(/\s+/g, ' ').trim();
                });

                loadPrograms(true);
            })();

            var loadMoreBtn = document.getElementById('settings-device-load-more');
            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', function () {
                    var rows = document.querySelectorAll('.settings-device-more');
                    var expanded = loadMoreBtn.getAttribute('data-expanded') === '1';
                    rows.forEach(function (row) { row.style.display = expanded ? 'none' : ''; });
                    if (expanded) {
                        loadMoreBtn.setAttribute('data-expanded', '0');
                        loadMoreBtn.innerHTML = '<i class="bi bi-chevron-down"></i> Load More Devices';
                    } else {
                        loadMoreBtn.setAttribute('data-expanded', '1');
                        loadMoreBtn.innerHTML = '<i class="bi bi-chevron-up"></i> Show Less';
                    }
                });
            }

            document.querySelectorAll('.password-toggle').forEach(function (button) {
                button.addEventListener('click', function () {
                    var input = button.parentElement.querySelector('input');
                    var isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    button.innerHTML = isPassword
                        ? '<i class="bi bi-eye-slash"></i>'
                        : '<i class="bi bi-eye"></i>';
                    button.setAttribute(
                        'aria-label',
                        isPassword ? 'Hide password' : 'Show password'
                    );
                });
            });

            (function () {
                var fileInput = document.getElementById('settings-profile-pic-input');
                var cropImage = document.getElementById('profile-pic-crop-image');
                var cropModal = document.getElementById('profile-pic-crop-modal');
                var applyButton = document.getElementById('profile-pic-crop-apply');
                var dataUrlInput = document.getElementById('profile-pic-data-url');
                var uploadForm = document.getElementById('profile-pic-upload-form');
                var cropper = null;

                if (!fileInput || !cropImage || !cropModal || !applyButton || !dataUrlInput || !uploadForm) return;

                function openCrop(file) {
                    var reader = new FileReader();
                    reader.onload = function (event) {
                        cropImage.src = event.target.result;
                        cropModal.style.display = 'flex';
                        document.body.classList.add('crop-modal-open');
                        document.body.style.overflow = 'hidden';
                        if (cropper) cropper.destroy();
                        cropper = new Cropper(cropImage, {
                            aspectRatio: 1,
                            viewMode: 1,
                            autoCropArea: 1,
                            responsive: true,
                            restore: false
                        });
                    };
                    reader.readAsDataURL(file);
                }

                function closeCrop() {
                    cropModal.style.display = 'none';
                    document.body.classList.remove('crop-modal-open');
                    document.body.style.overflow = '';
                    fileInput.value = '';
                    if (cropper) { cropper.destroy(); cropper = null; }
                }

                fileInput.addEventListener('change', function () {
                    if (!fileInput.files || fileInput.files.length === 0) return;
                    var file = fileInput.files[0];
                    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                        window.DARISAlert?.toast('warning', 'Invalid File', 'Please choose a JPG, PNG, or WebP image.');
                        fileInput.value = '';
                        return;
                    }
                    openCrop(file);
                });

                document.querySelectorAll('[data-crop-cancel]').forEach(function (button) {
                    button.addEventListener('click', closeCrop);
                });

                cropModal.addEventListener('click', function (event) {
                    if (event.target === cropModal) {
                        closeCrop();
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && cropModal.style.display === 'flex') {
                        closeCrop();
                    }
                });

                applyButton.addEventListener('click', function () {
                    var canvas = cropper ? cropper.getCroppedCanvas({ width: 400, height: 400, imageSmoothingEnabled: true, imageSmoothingQuality: 'high' }) : null;
                    if (!canvas) return;
                    dataUrlInput.value = canvas.toDataURL('image/jpeg', 0.92);
                    uploadForm.submit();
                });
            })();
        </script>

        <script>
            window.addEventListener('load', () => {
                <?php if ($success): ?>window.DARISAlert?.toast('success', 'Changes Saved', 'Your account settings have been updated successfully.');@endif

                <?php if (!empty($errors)): ?>window.DARISAlert?.toast('error', 'Unable to Save Changes', {!! json_encode(implode(' ', array_map('strval', $errors))) !!}, { timer: 7000 });@endif

                <?php if ($pwSuccess): ?>window.DARISAlert?.toast('success', 'Password Updated', {!! json_encode((string) $pwSuccess) !!});@endif

                <?php if (!empty($pwErrors)): ?>window.DARISAlert?.toast('error', 'Unable to Update Password', {!! json_encode(implode(' ', array_map('strval', $pwErrors))) !!}, { timer: 7000 });@endif

                <?php if ($calMessage || $calSuccess): ?>window.DARISAlert?.toast('success', 'Calendar Settings Updated', {!! json_encode((string) ($calMessage ?: $calSuccess)) !!});@endif

                <?php if ($calError): ?>window.DARISAlert?.toast('error', 'Unable to Update Calendar Settings', {!! json_encode(implode(' ', array_map('strval', (array) $calError))) !!}, { timer: 7000 });@endif
            }, { once: true });

            document.querySelectorAll('form.settings-form[data-sicms-validate]').forEach(form => {
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(button => {
                    button.addEventListener('click', event => {
                        const missing = Array.from(form.querySelectorAll('[required]')).find(control => !control.checkValidity());
                        if (!missing) return;

                        event.preventDefault();
                        const label = form.querySelector(`label[for="${missing.id}"]`)?.textContent?.replace('*', '').trim();
                        window.DARISAlert?.toast('warning', 'Required Information Missing', `Please complete ${label || 'the required account information'} before saving.`);
                        missing.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        window.setTimeout(() => missing.focus(), 180);
                    });
                });
            });
        </script>
    </body>

</html>
