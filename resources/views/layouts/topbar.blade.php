@include('layouts.protection')
@php
    $pageTitle = $pageTitle ?? 'Dashboard';
    $hidePageTitle = $hidePageTitle ?? false;
    $pageBreadcrumb = $pageBreadcrumb ?? null;
    $pageDescription = $pageDescription ?? null;
@endphp
@include('layouts.theme-init')
{{-- Success banners are shown as SweetAlert toasts by system.js. --}}
<style>.alert.alert-success:not([data-inline-alert]) { display: none !important; }</style>
<div class="app-topbar-container">
    <header class="app-topbar{{ $hidePageTitle ? ' app-topbar-titleless' : '' }}">
        <button class="sidebar-toggle" type="button" aria-label="Toggle navigation" aria-controls="app-sidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        @if (!$hidePageTitle)
            <div class="app-topbar-title">
                @if ($pageBreadcrumb)
                    <div class="app-topbar-breadcrumb">{{ $pageBreadcrumb }}</div>
                @endif
                <h1>{{ $pageTitle }}</h1>
                <p class="{{ $pageDescription ? 'app-topbar-page-description' : '' }}">{{ $pageDescription ?? $roleLabel }}</p>
            </div>
        @endif
        <div class="app-topbar-actions">
            @include('layouts.profile-dropdown')
            <details class="profile-dropdown notification-dropdown">
                <summary class="topbar-icon" title="Notifications" aria-label="Notifications">
                    <i class="bi bi-bell" aria-hidden="true" style="font-size:17px;"></i>
                    @if ($unreadNotificationCount > 0)
                        <span class="notification-badge">{{ (int) $unreadNotificationCount }}</span>
                    @endif
                </summary>
                <div class="dropdown-menu" data-notification-open>
                    @if (empty($recentNotifications))
                        <div class="notification-item">
                            <span class="notification-icon"><i class="bi bi-bell-slash"></i></span>
                            <div>
                                <div class="notification-title">No notifications yet</div>
                                <div class="notification-message">Unread notices will appear here.</div>
                            </div>
                        </div>
                    @endif

                    @foreach ($recentNotifications as $notification)
                        <a class="notification-item{{ (int) $notification['is_read'] === 0 ? ' unread' : '' }}"
                            href="{{ $notification['destination'] }}"
                            data-notification-id="{{ (int) $notification['notification_id'] }}"
                            data-unread="{{ (int) $notification['is_read'] === 0 ? '1' : '0' }}"
                            data-destination="{{ $notification['destination'] }}">
                            <span class="notification-icon"><i class="bi bi-info-circle"></i></span>
                            <span>
                                <span class="notification-title">{{ $notification['title'] }}</span>
                                <span class="notification-message">{{ $notification['message'] }}</span>
                                <span class="notification-time">{{ format_time_ago($notification['created_at']) }}</span>
                            </span>
                        </a>
                    @endforeach

                    <div class="dropdown-footer">
                        <form method="POST" action="{{ route('notifications.index') }}" data-mark-all-url="{{ route('api.notifications') }}">
                            @darisCsrf
                            <button class="text-button" type="submit" name="notification_action" value="mark_all">Mark all as read</button>
                        </form>
                        <a class="text-button" href="{{ route('notifications.index') }}">View all</a>
                    </div>
                </div>
            </details>
            <button class="theme-toggle topbar-icon" type="button" aria-label="Enable dark mode" title="Enable dark mode">
                <i class="bi bi-moon-stars" aria-hidden="true"></i>
            </button>
        </div>
    </header>
</div>
<script>
document.querySelector('.sidebar-toggle')?.addEventListener('click', function () {
    const open = document.body.classList.toggle('sidebar-open');
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
});
</script>
<script>
window.SICMS_NOTIFY = {
    csrf: @json(csrf_token()),
    api: @json(route('api.notifications'))
};
</script>
<script src="{{ asset('js/system.js') }}?v=20261020d" defer></script>
<script src="{{ asset('js/other-specify.js') }}?v=2" defer></script>
<script src="{{ asset('js/evidence-field.js') }}?v=3" defer></script>
<script src="{{ asset('js/year-section.js') }}?v=1" defer></script>
