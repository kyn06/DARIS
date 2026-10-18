<?php

namespace App\View\Composers;

use App\Models\Notification;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Supplies the shared sidebar / topbar data: the signed-in account, its role
 * label and initials, the role-filtered navigation, the active sidebar entry
 * and the notification dropdown.
 */
class LayoutComposer
{
    /** Child pages highlight their parent's sidebar entry. */
    private const PARENT_ROUTES = [
        'archived_cases.index' => 'archived_cases.index',
        'legacy_cases.index' => 'cases.index',
        'legacy_cases.create' => 'cases.index',
        'legacy_cases.edit' => 'cases.index',
        'legacy_cases.show' => 'cases.index',
        'complaints.revise' => 'complaints.my_cases',
        'complaints.case_details' => 'complaints.my_cases',
        'complaints.attachment' => 'complaints.my_cases',
        'respondent.case_show' => 'respondent.cases',
        'cases.reformation_record' => 'cases.show',
        'cases.reformation_report' => 'cases.show',
        'cases.reformation_pdf' => 'cases.show',
        'settings.backup_recovery.submit' => 'settings.backup_recovery',
        // Notifications are a global dashboard utility and have no sidebar entry.
        'notifications.index' => 'dashboard',
    ];

    public function compose(View $view): void
    {
        $view->with($this->data());
    }

    private function data(): array
    {
        $attributes = request()->attributes;
        if ($attributes->has('daris.layout')) {
            return $attributes->get('daris.layout');
        }

        $model = Auth::user();
        $user = $model ? $model->getAttributes() : [];
        $role = (string) ($user['role'] ?? '');
        $roleKey = layout_role_key($role);
        $displayName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'User');
        $initials = trim(strtoupper(substr($user['first_name'] ?? ($user['email'] ?? 'U'), 0, 1) . substr($user['last_name'] ?? '', 0, 1))) ?: 'U';

        $current = Route::currentRouteName();
        $currentRoute = self::PARENT_ROUTES[$current] ?? $current;

        $staff = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
        $navGroups = [
            'MAIN' => [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'roles' => ['*']],
                ['route' => 'cases.index', 'label' => 'Case Management', 'icon' => 'bi-folder2-open', 'roles' => $staff],
                ['route' => 'archived_cases.index', 'label' => 'Archived Cases', 'icon' => 'bi-archive', 'roles' => $staff],
                ['route' => 'reports.index', 'label' => 'Reports', 'icon' => 'bi-bar-chart-line', 'roles' => $staff],
                ['route' => 'complaints.create', 'label' => 'Submit Complaint', 'icon' => 'bi-send-plus', 'roles' => ['student', 'employee', 'private-individual']],
                ['route' => 'complaints.my_cases', 'label' => 'Track My Cases', 'icon' => 'bi-folder-check', 'roles' => ['student', 'employee', 'private-individual']],
                ['route' => 'student.involving_me', 'label' => 'Cases Involving Me', 'icon' => 'bi-shield-shaded', 'roles' => ['student', 'employee', 'private-individual']],
            ],
            'MANAGEMENT' => [
                ['route' => 'messages.index', 'label' => 'Chat & Messaging', 'icon' => 'bi-chat-dots', 'roles' => array_merge(['student', 'employee', 'private-individual'], $staff)],
                ['route' => 'accounts.index', 'label' => 'Users', 'icon' => 'bi-people', 'roles' => ['sysad']],
                ['route' => 'audit_logs.index', 'label' => 'Audit Logs', 'icon' => 'bi-shield-check', 'roles' => ['head-of-sdru', 'sdru-head']],
                ['route' => 'hearings.index', 'label' => 'Hearings', 'icon' => 'bi-calendar-event', 'roles' => ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head']],
            ],
            'SYSTEM' => [
                ['route' => 'settings.index', 'label' => 'Settings', 'icon' => 'bi-gear', 'roles' => ['*']],
            ],
        ];

        if ($roleKey === 'sysad') {
            $navGroups = [
                'MAIN' => [
                    ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'roles' => ['sysad']],
                ],
                'MANAGEMENT' => [
                    ['route' => 'accounts.index', 'label' => 'Users', 'icon' => 'bi-people', 'roles' => ['sysad']],
                    ['route' => 'logs.index', 'label' => 'Logs', 'icon' => 'bi-journal-text', 'roles' => ['sysad']],
                ],
                'SYSTEM' => [
                    ['route' => 'security.index', 'label' => 'Security', 'icon' => 'bi-shield-lock', 'roles' => ['sysad']],
                    ['route' => 'settings.backup_recovery', 'label' => 'Backup & Recovery', 'icon' => 'bi-database-lock', 'roles' => ['sysad']],
                    ['route' => 'settings.index', 'label' => 'Settings', 'icon' => 'bi-gear', 'roles' => ['sysad']],
                ],
            ];
        }

        foreach ($navGroups as &$items) {
            foreach ($items as &$item) {
                $item['href'] = $item['href'] ?? ($item['route'] !== null ? route($item['route']) : null);
            }
        }
        unset($items, $item);

        $accountId = (int) ($user['account_id'] ?? 0);
        $canUseMessaging = in_array($roleKey, array_merge(['student', 'employee', 'private-individual'], $staff), true);
        $recentNotifications = $accountId ? Notification::recentForUser($accountId, 5) : [];
        foreach ($recentNotifications as &$notification) {
            $notification['destination'] = Notification::destinationUrl($notification, $user);
        }
        unset($notification);

        $data = [
            'authUser' => $user,
            'roleKey' => $roleKey,
            'roleLabel' => layout_role_label($role),
            'displayName' => $displayName,
            'initials' => $initials,
            'userEmail' => $user['email'] ?? '',
            'currentRoute' => $currentRoute,
            'navGroups' => $navGroups,
            'unreadNotificationCount' => $accountId ? Notification::unreadCount($accountId) : 0,
            'unreadMessageCount' => $accountId && $canUseMessaging ? Message::unreadCountForUser($user) : 0,
            'unreadMessageCountUrl' => route('messages.index', ['ajax' => 'unread']),
            'recentNotifications' => $recentNotifications,
        ];
        $attributes->set('daris.layout', $data);

        return $data;
    }
}
