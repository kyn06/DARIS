@php
    $profileDropdownUser = $authUser ?? $user ?? auth()->user();
    $profileDropdownAvatarUrl = profile_pic_url($profileDropdownUser);
    $profileDropdownEmail = $userEmail ?? data_get($profileDropdownUser, 'email', '');
@endphp
<details class="profile-dropdown user-profile-dropdown">
    <summary class="user-profile-trigger" aria-label="Open profile menu">
        <span class="avatar user-profile-avatar">
            @if ($profileDropdownAvatarUrl)
                <img src="{{ $profileDropdownAvatarUrl }}" alt="{{ $displayName }} profile photo">
            @else
                <span aria-hidden="true">{{ $initials }}</span>
            @endif
        </span>
        <span class="user-profile-copy">
            <span class="profile-dropdown-name">{{ $displayName }}</span>
            <span class="user-profile-role">{{ $roleLabel }}</span>
        </span>
        <i class="bi bi-chevron-down user-profile-chevron" aria-hidden="true"></i>
    </summary>
    <div class="profile-dropdown-menu">
        <div class="user-profile-email" title="{{ $profileDropdownEmail }}">
            <i class="bi bi-envelope" aria-hidden="true"></i>
            <span>{{ $profileDropdownEmail }}</span>
        </div>
        <div class="user-profile-menu-divider" aria-hidden="true"></div>
        <a href="{{ route('settings.index') }}">
            <i class="bi bi-person-gear" aria-hidden="true"></i>
            <span>Profile Settings</span>
        </a>
        <a class="user-profile-logout" href="{{ route('auth.logout') }}">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span>Logout</span>
        </a>
    </div>
</details>
