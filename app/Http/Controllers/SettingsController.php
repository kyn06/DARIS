<?php

namespace App\Http\Controllers;

use App\Helpers\Affiliations;
use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\ProfileCompletion;
use App\Helpers\Security;
use App\Helpers\Sex;
use App\Models\LoginSession;
use App\Models\User;
use App\Services\BackupService;
use App\Services\FileUploadService;
use App\Services\GoogleCalendarService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Account settings (every role): profile, profile picture, password, Google
 * connection & sign-in link, signed-in devices; for the System Administrator
 * also encrypted system backups and restore. Each form posts back to this page and
 * the result is rendered in the same response, as before.
 */
class SettingsController extends Controller
{
    private const STAFF_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const BACKUP_ROLES = ['sysad'];
    private const PERSONAL_GOOGLE_ROLES = GoogleCalendarService::PERSONAL_CONNECTION_ROLES;

    public function index(Request $request): View
    {
        return $this->render($request, []);
    }

    public function backupRecovery(Request $request): View
    {
        $roleKey = Security::normalizeRole($this->currentUser($request)['role'] ?? '');
        abort_unless(in_array($roleKey, self::BACKUP_ROLES, true), 403);

        return $this->renderBackupRecovery($request, []);
    }

    public function update(Request $request): View
    {
        $user = $this->currentUser($request);
        $roleKey = Security::normalizeRole($user['role'] ?? '');
        $isStudent = ProfileCompletion::isStudentAccount($user);
        $isStaffView = in_array($roleKey, self::STAFF_ROLES, true);
        $state = [];

        switch ((string) $request->input('action', 'profile')) {
            case 'create_backup':
                if (!in_array($roleKey, self::BACKUP_ROLES, true)) {
                    $state['backupError'] = 'You do not have permission to create system backups.';
                    break;
                }
                try {
                    $backup = BackupService::createEncryptedBackup((string) $request->input('backup_password', ''), BackupService::databaseConfig());
                    $state['backupSuccess'] = 'Encrypted backup saved on the server: ' . $backup['filename'] . ' (' . $backup['local_size_label'] . ')';
                } catch (Throwable $exception) {
                    $state['backupError'] = $exception->getMessage();
                }
                break;

            case 'restore_backup':
                $state += $this->restoreBackup($request, $roleKey);
                break;

            case 'unlink_google_signin':
                // Removes only the sign-in identity; email, password and the
                // Calendar / Gmail / Drive connection are left alone.
                $unlink = User::unlinkGoogleSub((int) ($user['account_id'] ?? 0));
                $state[!empty($unlink['success']) ? 'googleLinkSuccess' : 'googleLinkError'] = $unlink['message'];
                break;

            case 'link_google_signin':
                if (!$isStaffView || !in_array($roleKey, self::PERSONAL_GOOGLE_ROLES, true)) {
                    $state['googleLinkError'] = 'Google sign-in can only be linked from a personal Google connection.';
                    break;
                }
                $connection = GoogleCalendarService::instance()->userConnectionRow((int) $user['account_id']);
                if (!$connection || trim((string) ($connection['refresh_token'] ?? '')) === ''
                    || trim((string) ($connection['sub'] ?? '')) === '' || trim((string) ($connection['email'] ?? '')) === '') {
                    $state['googleLinkError'] = 'Your personal Google connection has no verified identity saved. Reconnect Google, then try again.';
                    break;
                }
                $link = User::bindGoogleSub((int) $user['account_id'], (string) $connection['sub'], (string) $connection['email']);
                $state[!empty($link['success']) ? 'googleLinkSuccess' : 'googleLinkError'] = $link['message'];
                break;

            case 'disconnect_calendar':
                if (!$isStaffView) {
                    $state['errors'][] = 'You do not have access to Google connections.';
                    break;
                }
                $service = GoogleCalendarService::instance();
                if (in_array($roleKey, self::PERSONAL_GOOGLE_ROLES, true) && (int) ($user['account_id'] ?? 0) > 0) {
                    $service->userDisconnect((int) $user['account_id']);
                    $state['calSuccess'] = 'Your Google connection was disconnected.';
                } else {
                    $service->disconnect();
                    $state['calSuccess'] = 'Your Google account was disconnected. Case emails will use the system mailbox; hearings will no longer be synced.';
                }
                break;

            case 'update_profile_pic':
                $error = $this->saveProfilePicture($request, $user);
                if ($error) {
                    $state['errors'][] = $error;
                } else {
                    $state['success'] = 'Profile picture updated successfully.';
                }
                break;

            case 'remove_profile_pic':
                if (!empty($user['profile_pic']) && str_starts_with(str_replace('\\', '/', (string) $user['profile_pic']), 'storage/profile_pics/')) {
                    FileUploadService::deleteStoredFile((string) $user['profile_pic']);
                }
                $request->user()->updateAccount(['profile_pic' => null, 'updated_at' => now()->format('Y-m-d H:i:s')]);
                $state['success'] = 'Profile picture removed.';
                break;

            case 'logout_device':
                $targetSession = trim((string) $request->input('session_id', ''));
                if ($targetSession === $request->session()->getId()) {
                    $state['errors'][] = 'Use the main Log Out link to end your current session.';
                } elseif (LoginSession::revoke($targetSession, (int) $user['account_id'])) {
                    LoginSession::destroyPhpSession($targetSession);
                    $state['success'] = 'The selected device was logged out.';
                } else {
                    $state['errors'][] = 'That device session is no longer active.';
                }
                break;

            case 'change_password':
                $state += $this->changePassword($request, $user);
                break;

            default:
                $state += $this->updateProfile($request, $user, $isStudent, $isStaffView);
        }

        if (in_array((string) $request->input('action', ''), ['create_backup', 'restore_backup'], true)) {
            return $this->renderBackupRecovery($request, $state);
        }

        return $this->render($request, $state);
    }

    /** Serves a profile picture (any signed-in account). */
    public function profilePicture(Request $request): BinaryFileResponse
    {
        $accountId = (int) $request->query('id', 0);
        abort_if($accountId <= 0, 404);

        $relative = str_replace('\\', '/', (string) (User::findRow($accountId)['profile_pic'] ?? ''));
        abort_unless($relative !== '' && str_starts_with($relative, 'storage/profile_pics/'), 404);

        $fullPath = FileUploadService::storagePath('storage/profile_pics/' . basename($relative));
        abort_unless(is_file($fullPath), 404);

        $contentTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        abort_unless(isset($contentTypes[$extension]), 415);

        return response()->file($fullPath, [
            'Content-Type' => $contentTypes[$extension],
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Downloads a stored encrypted backup (SysAd only). */
    public function downloadBackup(Request $request): BinaryFileResponse
    {
        $roleKey = Security::normalizeRole($this->currentUser($request)['role'] ?? '');
        abort_unless(in_array($roleKey, self::BACKUP_ROLES, true), 403);

        $path = BackupService::resolveLocalBackup((string) $request->query('file', ''));
        abort_if($path === null, 404, 'Backup not found.');

        return response()->download($path, basename($path), [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function render(Request $request, array $state): View
    {
        $user = $this->currentUser($request);
        $roleKey = Security::normalizeRole($user['role'] ?? '');
        $isStudent = ProfileCompletion::isStudentAccount($user);
        $isPortalAccount = ProfileCompletion::isPortalAccount($user);
        $isEmployee = ProfileCompletion::isEmployeeAccount($user);
        $isPrivateIndividual = ProfileCompletion::isPrivateIndividualAccount($user);
        $isStaffView = in_array($roleKey, self::STAFF_ROLES, true);

        $old = ($state['old'] ?? []) ?: $user;
        $old['course'] = Courses::canonical($old['course'] ?? '');

        $calendarService = GoogleCalendarService::instance();
        $isPerUserCalendarRole = in_array($roleKey, self::PERSONAL_GOOGLE_ROLES, true) && (int) ($user['account_id'] ?? 0) > 0;

        $sessionId = $request->session()->getId();
        LoginSession::ensureCurrent((int) $user['account_id'], $sessionId, (string) $request->userAgent(), $request->ip() ?? 'unknown');
        LoginSession::touchSession($sessionId);

        return view('settings.index', [
            'user' => $user,
            'isStudent' => $isStudent,
            'isPortalAccount' => $isPortalAccount,
            'isEmployee' => $isEmployee,
            'isPrivateIndividual' => $isPrivateIndividual,
            'roleKey' => $roleKey,
            'staffRoles' => self::STAFF_ROLES,
            'isStaffView' => $isStaffView,
            'success' => $state['success'] ?? null,
            'errors' => $state['errors'] ?? [],
            'fieldErrors' => $state['fieldErrors'] ?? [],
            'pwErrors' => $state['pwErrors'] ?? [],
            'pwFieldErrors' => $state['pwFieldErrors'] ?? [],
            'old' => $old,
            'pwSuccess' => $state['pwSuccess'] ?? null,
            'hasPassword' => !empty($user['password_hash']),
            'calSuccess' => $state['calSuccess'] ?? null,
            'calendarService' => $calendarService,
            'isPerUserCalendarRole' => $isPerUserCalendarRole,
            'calConnected' => $isPerUserCalendarRole ? $calendarService->userConnected((int) $user['account_id']) : $calendarService->isConnected(),
            'calEmail' => $isPerUserCalendarRole ? $calendarService->userConnectedEmail((int) $user['account_id']) : $calendarService->connectedEmail(),
            'calMessage' => session('cal_message'),
            'calError' => session('cal_error'),
            // Evidence kept in the Drive this page's Google connection controls (personal, or the shared office one).
            'driveEvidenceCount' => $this->driveEvidenceCount($isPerUserCalendarRole, (int) ($user['account_id'] ?? 0)),
            // Calendar/Gmail/Drive connection and Google sign-in are separate questions.
            'googleLinked' => trim((string) ($user['google_sub'] ?? '')) !== '',
            'googleLinkedAt' => trim((string) ($user['google_linked_at'] ?? '')),
            'googleLinkSuccess' => $state['googleLinkSuccess'] ?? null,
            'googleLinkError' => $state['googleLinkError'] ?? null,
            'loginSessions' => LoginSession::forAccount((int) $user['account_id'], $sessionId),
        ]);
    }

    private function renderBackupRecovery(Request $request, array $state): View
    {
        $roleKey = Security::normalizeRole($this->currentUser($request)['role'] ?? '');
        abort_unless(in_array($roleKey, self::BACKUP_ROLES, true), 403);

        $localBackups = BackupService::listLocalBackups(0);
        $storageUsedBytes = array_sum(array_column($localBackups, 'size'));
        $backupDirectory = BackupService::backupDirectory();
        $backupStorageReady = is_dir($backupDirectory)
            ? is_writable($backupDirectory)
            : (is_dir(dirname($backupDirectory)) && is_writable(dirname($backupDirectory)));
        try {
            DB::connection()->getPdo();
            $databaseConnected = true;
        } catch (Throwable) {
            $databaseConnected = false;
        }

        return view('settings.backup-recovery', [
            'backupSuccess' => $state['backupSuccess'] ?? null,
            'backupError' => $state['backupError'] ?? null,
            'restoreSuccess' => $state['restoreSuccess'] ?? null,
            'restoreError' => $state['restoreError'] ?? null,
            'localBackups' => $localBackups,
            'latestBackup' => $localBackups[0] ?? null,
            'totalBackups' => count($localBackups),
            'storageUsedBytes' => $storageUsedBytes,
            'storageUsedLabel' => $this->formatBackupSize($storageUsedBytes),
            'databaseConnected' => $databaseConnected,
            'backupStorageReady' => $backupStorageReady,
            'systemHealthy' => $databaseConnected && $backupStorageReady,
        ]);
    }

    private function formatBackupSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) return number_format($bytes / (1024 * 1024 * 1024), 1) . ' GB';
        if ($bytes >= 1024 * 1024) return number_format($bytes / (1024 * 1024), 1) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }

    private function currentUser(Request $request): array
    {
        return User::findRow((int) $request->user()->account_id) ?? $request->user()->getAttributes();
    }

    private function restoreBackup(Request $request, string $roleKey): array
    {
        if (!in_array($roleKey, self::BACKUP_ROLES, true)) {
            return ['restoreError' => 'You do not have permission to restore system backups.'];
        }
        if (trim((string) $request->input('restore_confirm', '')) !== 'RESTORE') {
            return ['restoreError' => 'Type RESTORE in the confirmation box to restore the database.'];
        }
        $restorePassword = (string) $request->input('restore_password', '');
        if ($restorePassword === '') {
            return ['restoreError' => 'Enter the password that was used when this backup was created.'];
        }

        if ($request->hasFile('restore_file') || (string) $request->input('restore_source', '') === 'upload') {
            return ['restoreError' => 'Only backups already stored on this server can be restored.'];
        }

        try {
            $restorePath = BackupService::resolveLocalBackup((string) $request->input('restore_stored', ''));
            if ($restorePath === null) {
                return ['restoreError' => 'Choose one of the backups stored on this server.'];
            }
            $restoreLabel = basename($restorePath);

            $restore = BackupService::restoreEncryptedBackup($restorePath, $restorePassword, BackupService::databaseConfig());

            return ['restoreSuccess' => 'System restored successfully from ' . e($restoreLabel) . '. A rollback snapshot was saved.'];
        } catch (Throwable $exception) {
            return ['restoreError' => $exception->getMessage()];
        }
    }

    /** Saves the cropped avatar (data URL); returns an error message or null. */
    private function saveProfilePicture(Request $request, array $user): ?string
    {
        $dataUrl = (string) $request->input('profile_pic_data_url', '');
        if ($dataUrl === '') {
            return 'No cropped image was received.';
        }
        if (!preg_match('/^data:image\/(jpeg|png|webp);base64,(.*)$/s', $dataUrl, $matches)) {
            return 'Please upload a JPG, PNG, or WebP image.';
        }

        $imageType = $matches[1];
        $imageBytes = base64_decode($matches[2], true);
        if ($imageBytes === false || $imageBytes === '') {
            return 'The cropped image could not be read.';
        }
        if (strlen($imageBytes) > 5 * 1024 * 1024) {
            return 'The image exceeds the 5MB limit.';
        }
        $info = @getimagesizefromstring($imageBytes);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return 'Please upload a valid JPG, PNG, or WebP image.';
        }

        $uploadDir = FileUploadService::storagePath('storage/profile_pics');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $storedFilename = 'pic_' . (int) $user['account_id'] . '_' . now()->format('YmdHis') . '.' . ($imageType === 'png' ? 'png' : ($imageType === 'webp' ? 'webp' : 'jpg'));
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;
        if (file_put_contents($destination, $imageBytes) === false) {
            return 'Unable to save the profile picture. Please try again.';
        }

        if (!$request->user()->updateAccount(['profile_pic' => 'storage/profile_pics/' . $storedFilename, 'updated_at' => now()->format('Y-m-d H:i:s')])) {
            @unlink($destination);
            return 'Unable to save the profile picture. Please try again.';
        }

        if (!empty($user['profile_pic']) && str_starts_with(str_replace('\\', '/', (string) $user['profile_pic']), 'storage/profile_pics/')) {
            FileUploadService::deleteStoredFile((string) $user['profile_pic']);
        }

        return null;
    }

    private function changePassword(Request $request, array $user): array
    {
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');
        $hasPassword = !empty($user['password_hash']);
        $pwErrors = [];
        $pwFieldErrors = [];

        if ($hasPassword && $currentPassword === '') {
            $pwErrors[] = 'Please enter your current password.';
            $pwFieldErrors['current_password'][] = 'Please enter your current password.';
        }
        if ($newPassword === '') {
            $pwErrors[] = 'Please enter a new password.';
            $pwFieldErrors['new_password'][] = 'Please enter a new password.';
        } else {
            foreach (Security::strongPasswordErrors($newPassword) as $passwordError) {
                $message = 'New ' . lcfirst($passwordError);
                $pwErrors[] = $message;
                $pwFieldErrors['new_password'][] = $message;
            }
        }
        if ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $pwErrors[] = 'New password and confirmation do not match.';
            $pwFieldErrors['confirm_password'][] = 'New password and confirmation do not match.';
        }
        if (empty($pwErrors) && $hasPassword && !password_verify($currentPassword, $user['password_hash'])) {
            $pwErrors[] = 'Your current password is incorrect.';
            $pwFieldErrors['current_password'][] = 'Your current password is incorrect.';
        }
        if (empty($pwErrors) && $hasPassword && password_verify($newPassword, $user['password_hash'])) {
            $pwErrors[] = 'New password must be different from your current password.';
            $pwFieldErrors['new_password'][] = 'New password must be different from your current password.';
        }

        if (empty($pwErrors)) {
            if ($request->user()->updateAccount(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'updated_at' => now()->format('Y-m-d H:i:s')])) {
                $request->session()->migrate(true);
                return ['pwSuccess' => 'Password changed successfully.'];
            }
            $pwErrors[] = 'Unable to change password. Please try again.';
            $pwFieldErrors['current_password'][] = 'Unable to change password. Please try again.';
        }

        return ['pwErrors' => $pwErrors, 'pwFieldErrors' => $pwFieldErrors];
    }

    private function updateProfile(Request $request, array $user, bool $isStudent, bool $isStaffView): array
    {
        $firstName = PersonName::normalize($request->input('first_name', ''));
        $lastName = PersonName::normalize($request->input('last_name', ''));
        $email = strtolower(trim((string) $request->input('email', $user['email'] ?? '')));
        $phoneInput = trim((string) $request->input('phone_number', ''));
        $phone = PhoneNumber::normalize($phoneInput);
        $gender = trim((string) $request->input('gender', ''));
        $address = trim((string) $request->input('address', ''));
        $birthday = trim((string) $request->input('birthday', ''));
        $studentNumber = trim((string) $request->input('student_number', ''));
        $college = trim((string) $request->input('college', ''));
        $course = Courses::canonical($request->input('course', ''));
        $section = trim((string) $request->input('section', ''));
        $employeeNumber = trim((string) $request->input('employee_number', ''));
        $department = trim((string) $request->input('department', ''));
        $position = trim((string) $request->input('position', ''));
        $relationship = trim((string) $request->input('relationship_to_clsu', ''));
        $isEmployee = ProfileCompletion::isEmployeeAccount($user);
        $isPrivateIndividual = ProfileCompletion::isPrivateIndividualAccount($user);
        $fieldErrors = [];

        if ($firstName === '') $fieldErrors['first_name'][] = 'First name is required.';
        elseif (strlen($firstName) > 100) $fieldErrors['first_name'][] = 'First name must be 100 characters or fewer.';
        if ($lastName === '') $fieldErrors['last_name'][] = 'Last name is required.';
        elseif (strlen($lastName) > 100) $fieldErrors['last_name'][] = 'Last name must be 100 characters or fewer.';

        if ($isStaffView) {
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fieldErrors['email'][] = 'Please enter a valid email address.';
            } elseif (strlen($email) > 255) {
                $fieldErrors['email'][] = 'Email must be 255 characters or fewer.';
            } else {
                $existingEmail = User::findByEmailInexact($email);
                if ($existingEmail && (int) $existingEmail['account_id'] !== (int) $user['account_id']) {
                    $fieldErrors['email'][] = 'That email address is already in use.';
                }
            }
        }

        if ($phone === null) {
            $fieldErrors['phone_number'][] = PhoneNumber::ERROR_MESSAGE;
            $phone = $phoneInput;
        }
        // New selections are Male/Female; a previously recorded value (e.g. "Prefer not to say") may be kept unchanged.
        if (!Sex::isAcceptable($gender, $user['gender'] ?? null)) {
            $fieldErrors['gender'][] = 'Please select Male or Female.';
        }

        if ($isStudent) {
            if ($studentNumber === '') $fieldErrors['student_number'][] = 'Student number is required.';
            // A number saved before the format rule existed is accepted only while it is left unchanged.
            elseif (!\App\Helpers\StudentNumber::isAcceptable($studentNumber, $user['student_number'] ?? null)) $fieldErrors['student_number'][] = \App\Helpers\StudentNumber::ERROR_MESSAGE;

            if ($college === '') $fieldErrors['college'][] = 'College is required.';
            elseif (!Colleges::contains($college)) $fieldErrors['college'][] = 'Please select a valid college.';

            if ($course === '') $fieldErrors['course'][] = 'Course is required.';
            elseif (!Courses::belongsToCollege($course, $college)) $fieldErrors['course'][] = 'Please select a course offered by the selected college.';

            if ($section === '') $fieldErrors['section'][] = 'Year & Section is required.';
            elseif (!Courses::isValidSection($section)) $fieldErrors['section'][] = Courses::SECTION_ERROR;
            else $section = Courses::normalizeSection($section);
        }
        if (ProfileCompletion::isPortalAccount($user)) {
            if ($birthday === '') $fieldErrors['birthday'][] = 'Birthday is required.';
            elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday)) $fieldErrors['birthday'][] = 'Please select a valid birthday (YYYY-MM-DD).';
            elseif ($birthday > now()->format('Y-m-d')) $fieldErrors['birthday'][] = 'Birthday cannot be in the future.';
        }
        if ($isEmployee) {
            if ($employeeNumber === '') $fieldErrors['employee_number'][] = 'Employee number is required.';
            // A number saved before the format rule existed is accepted only while it is left unchanged.
            elseif (!\App\Helpers\EmployeeNumber::isAcceptable($employeeNumber, $user['employee_number'] ?? null)) $fieldErrors['employee_number'][] = \App\Helpers\EmployeeNumber::ERROR_MESSAGE;
            // A value saved before the standard list existed is accepted only while it is left unchanged.
            if ($department === '') $fieldErrors['department'][] = 'College/Office/Department is required.';
            elseif (!Affiliations::isAcceptable($department, $user['department'] ?? null)) $fieldErrors['department'][] = Affiliations::ERROR;
            if ($position === '') $fieldErrors['position'][] = 'Position is required.';
            elseif (strlen($position) > 255) $fieldErrors['position'][] = 'Position must be 255 characters or fewer.';
        }
        if ($isPrivateIndividual) {
            if ($relationship === '') $fieldErrors['relationship_to_clsu'][] = 'Relationship to CLSU is required.';
            elseif (strlen($relationship) > 255) $fieldErrors['relationship_to_clsu'][] = 'Relationship to CLSU must be 255 characters or fewer.';
        }

        $errors = [];
        foreach ($fieldErrors as $fieldMessages) {
            foreach ($fieldMessages as $fieldMessage) $errors[] = $fieldMessage;
        }
        if ($errors) {
            return ['errors' => $errors, 'fieldErrors' => $fieldErrors, 'old' => $request->except(['csrf_token', '_token'])];
        }

        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone_number' => $phone,
            'gender' => $gender,
            'address' => $address,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ];
        if ($isStaffView) {
            $updateData['email'] = $email;
        }
        if ($isStudent) {
            $updateData['student_number'] = $studentNumber;
            $updateData['college'] = $college;
            $updateData['course'] = $course;
            $updateData['section'] = $section;
            $updateData['birthday'] = $birthday !== '' ? $birthday : null;
        }
        if (ProfileCompletion::isPortalAccount($user) && !$isStudent) $updateData['birthday'] = $birthday !== '' ? $birthday : null;
        if ($isEmployee) {
            $updateData['employee_number'] = $employeeNumber;
            $updateData['department'] = $department;
            $updateData['position'] = $position;
        }
        if ($isPrivateIndividual) $updateData['relationship_to_clsu'] = $relationship;

        // Nothing was edited: skip the write and stay quiet instead of reporting
        // a save that never happened.
        $changed = false;
        foreach ($updateData as $field => $value) {
            if ($field === 'updated_at') continue;
            if ((string) ($user[$field] ?? '') !== (string) ($value ?? '')) {
                $changed = true;
                break;
            }
        }
        if (!$changed) {
            return [];
        }

        if (!$request->user()->updateAccount($updateData)) {
            return ['errors' => ['Unable to update profile. Please try again.'], 'fieldErrors' => $fieldErrors, 'old' => $request->except(['csrf_token', '_token'])];
        }
        if ($isStaffView) {
            $request->session()->put('email', $email);
        }

        return ['success' => 'Profile updated successfully.'];
    }
    /** Evidence files (not removed) kept in the Drive of this page's Google connection; 0 if unknown. */
    private function driveEvidenceCount(bool $personal, int $accountId): int
    {
        try {
            if (!Schema::hasColumn('complaint_evidence', 'drive_owner_connection')) return 0;
            $query = DB::table('complaint_evidence')->where('storage_provider', 'google_drive')->whereNull('removed_at');

            return (int) ($personal
                ? $query->where('drive_owner_connection', GoogleDriveService::CONNECTION_PERSONAL)->where('drive_owner_account_id', $accountId)
                : $query->where('drive_owner_connection', GoogleDriveService::CONNECTION_OFFICE))->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
