@include('layouts.theme-init')
<script src="{{ asset('js/theme.js') }}?v=20260926a" defer></script>
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=20261013a">
<script src="{{ asset('js/responsive.js') }}?v=20260928a" defer></script>
<script src="{{ asset('js/action-menu.js') }}?v=5" defer></script>
<aside class="sidebar{{ $roleKey === 'sysad' ? ' sidebar-sysad' : '' }}" id="app-sidebar">
    <div class="brand">
        <img src="{{ asset('assets/clsulogo.png') }}" alt="CLSU logo">
        <div>
            <div class="brand-title">DARIS</div>
            <div class="brand-subtitle">Discipline and Reformation Information System</div>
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
                        @if (!empty($item['children']))
                        @php $submenuId = 'submenu-' . \Illuminate\Support\Str::slug($item['label']); @endphp
                        <div class="nav-submenu-group{{ !empty($item['open']) ? ' open' : '' }}">
                            <button type="button" class="nav-link nav-toggle{{ !empty($item['open']) ? ' active' : '' }}" data-nav-toggle aria-expanded="{{ !empty($item['open']) ? 'true' : 'false' }}" aria-controls="{{ $submenuId }}">
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span class="nav-link-copy"><span>{{ $item['label'] }}</span></span>
                                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
                            </button>
                            <div class="nav-submenu" id="{{ $submenuId }}" @if (empty($item['open'])) hidden @endif>
                                @foreach ($item['children'] as $child)
                                    <a class="nav-sublink {{ $child['active'] ? 'active' : '' }}" @if ($child['active']) aria-current="page" @endif href="{{ $child['href'] }}">
                                        <i class="bi {{ $child['icon'] }}" aria-hidden="true"></i>
                                        <span>{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        @elseif ($item['href'])
                        <a class="nav-link {{ $isActive ? 'active' : '' }}" @if ($isActive) aria-current="page" @endif href="{{ $item['href'] }}">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="nav-link-copy">
                                <span>{{ $item['label'] }}</span>
                            </span>
                            @if ($item['route'] === 'messages.index')
                                <span class="nav-unread-badge" data-unread-message-count data-count-url="{{ $unreadMessageCountUrl }}" role="status" aria-live="polite" aria-label="{{ $unreadMessageCount }} unread messages" @if ($unreadMessageCount === 0) hidden @endif>
                                    {{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}
                                </span>
                            @endif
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
    document.querySelectorAll('[data-nav-toggle]').forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            var menu = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!menu) return;
            var open = toggle.getAttribute('aria-expanded') !== 'true';
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            menu.hidden = !open;
            toggle.parentElement.classList.toggle('open', open);
        });
    });
})();
</script>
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
<script>
(function() {
    var badges = document.querySelectorAll('[data-unread-message-count]');
    if (!badges.length) return;
    var url = badges[0].dataset.countUrl;
    var inFlight = false;

    function render(count) {
        var unread = Math.max(0, Number(count) || 0);
        badges.forEach(function(badge) {
            badge.textContent = unread > 99 ? '99+' : String(unread);
            badge.hidden = unread === 0;
            badge.setAttribute('aria-label', unread + ' unread messages');
        });
    }

    async function refresh() {
        if (inFlight || document.hidden) return;
        inFlight = true;
        try {
            var response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Unread message count request failed: ' + response.status);
            var data = await response.json();
            if (!data.success || !Number.isFinite(Number(data.unread_count))) {
                throw new Error('Unread message count response was invalid.');
            }
            render(data.unread_count);
        } catch (error) {
            console.error(error);
        } finally {
            inFlight = false;
        }
    }

    window.setInterval(refresh, 5000);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) refresh();
    });
})();
</script>
