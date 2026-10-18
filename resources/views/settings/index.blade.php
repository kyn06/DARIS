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
                                            <span>Location: {{ $loginSession['location'] ?: session_location($loginSession['ip_address']) }}{{ (int) $loginSession['is_current'] === 1 ? ' · Current connection' : '' }}</span>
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
