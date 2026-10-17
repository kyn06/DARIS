@include('layouts.theme-init')
<script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261013a">
<script src="{{ asset('js/responsive.js') }}?v=20260928a" defer></script>
<script src="{{ asset('js/action-menu.js') }}?v=4" defer></script>
<aside class="sidebar{{ $roleKey === 'sysad' ? ' sidebar-sysad' : '' }}" id="app-sidebar">
    <div class="brand">
        <img src="{{ asset('assets/clsulogo.png') }}" alt="CLSU logo">
        <div>
            <div class="brand-title">DARIS</div>
            <div class="brand-subtitle">Discipline and Reformation Information System</div>
        </div>
    </div>

    <div class="sidebar-profile">
        @php $avatarUrl = profile_pic_url($authUser); @endphp
        <div class="avatar" aria-hidden="true">@if ($avatarUrl)<img src="{{ $avatarUrl }}" alt="">@else{{ $initials }}@endif</div>
        <div>
            <div class="profile-name">{{ $displayName }}</div>
            <div class="profile-role">{{ $roleLabel }}</div>
            <div class="profile-email">{{ $userEmail }}</div>
        </div>
    </div>

    @foreach ($navGroups as $groupLabel => $items)
        @php $visibleItems = array_filter($items, fn ($item) => allowed_for_role($item, $roleKey)); @endphp
        @if (!empty($visibleItems))
            <div class="nav-group">
                <div class="nav-heading">{{ $groupLabel }}</div>
                <nav class="nav-list" aria-label="{{ $groupLabel }} navigation">
                    @foreach ($visibleItems as $item)
                        @php $isActive = $item['route'] !== null && $item['route'] === $currentRoute; @endphp
                        @if ($item['href'])
                        <a class="nav-link {{ $isActive ? 'active' : '' }}" @if ($isActive) aria-current="page" @endif href="{{ $item['href'] }}">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="nav-link-copy">
                                <span>{{ $item['label'] }}</span>
                            </span>
                        </a>
                        @else
                        <span class="nav-link nav-link-disabled" aria-disabled="true" title="This section is not available yet">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="nav-link-copy">
                                <span>{{ $item['label'] }}</span>
                            </span>
                        </span>
                        @endif
                    @endforeach
                </nav>
            </div>
        @endif
    @endforeach

    <div class="sidebar-spacer"></div>

    <a class="logout-fixed" href="{{ route('auth.logout') }}">
        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
        Logout
    </a>

    <div class="sidebar-footer">
        <a href="{{ route('auth.terms') }}">Terms of Service</a> &middot;
        <a href="{{ route('auth.privacy') }}">Privacy Policy</a>
    </div>
</aside>

<!-- Cookie Consent Banner -->
<div id="cookieConsent" class="cookie-banner" style="display:none;">
    <div class="cookie-banner-inner">
        <div class="cookie-banner-text">
            <div class="cookie-banner-title"><i class="bi bi-cookie"></i> Cookie Consent</div>
            <p>DARIS uses cookies to ensure the system works properly. These include:</p>
            <ul>
                <li><strong>Session cookies</strong> &mdash; Keep you logged in and maintain your session state.</li>
                <li><strong>CSRF tokens</strong> &mdash; Protect forms from cross-site request forgery attacks.</li>
            </ul>
            <p>These are strictly necessary for the system to function and are always active. No tracking or analytics cookies are currently used.</p>
            <p class="cookie-banner-note">Your preference is saved for 12 months. You can change it anytime by clearing your browser cookies.</p>
        </div>
        <div class="cookie-banner-actions">
            <button type="button" class="cookie-btn cookie-deny" onclick="setCookieConsent('denied')">Deny</button>
            <button type="button" class="cookie-btn cookie-accept" onclick="setCookieConsent('accepted')">Accept All</button>
        </div>
    </div>
</div>

<script>
(function() {
    var banner = document.getElementById('cookieConsent');
    if (!banner) return;

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? match[2] : null;
    }

    if (!getCookie('sicms_cookie_consent')) {
        banner.style.display = 'block';
    }

    window.setCookieConsent = function(choice) {
        var date = new Date();
        date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
        document.cookie = 'sicms_cookie_consent=' + choice + ';expires=' + date.toUTCString() + ';path=/;SameSite=Lax';
        banner.style.display = 'none';
    };
})();
</script>
