@php
    $currentRoute = request()->route()?->getName();
    $isSdruHead = in_array($roleKey, ['head-of-sdru', 'sdru-head'], true);
    $navigationGroups = [
        'MAIN' => array_filter([
            ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'show' => true],
            ['route' => 'cases.index', 'label' => 'Case Management', 'icon' => 'bi-folder2-open', 'show' => in_array($roleKey, ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'], true)],
            ['route' => 'reports.index', 'label' => 'Reports', 'icon' => 'bi-bar-chart-line', 'show' => $canViewAnalytics],
        ], fn ($item) => $item['show']),
        'MANAGEMENT' => array_filter([
            ['route' => 'messages.index', 'label' => 'Chat & Messaging', 'icon' => 'bi-chat-dots', 'show' => true],
            ['route' => 'notifications.index', 'label' => 'Notifications', 'icon' => 'bi-bell', 'show' => true],
            ['route' => 'audit-logs.index', 'label' => 'Audit Logs', 'icon' => 'bi-shield-check', 'show' => $isSdruHead],
        ], fn ($item) => $item['show']),
    ];
@endphp

@foreach ($navigationGroups as $groupLabel => $items)
    @if (count($items))
        <div class="nav-group">
            <div class="nav-heading">{{ $groupLabel }}</div>
            <nav class="nav-list" aria-label="{{ ucfirst(strtolower($groupLabel)) }} navigation">
                @foreach ($items as $item)
                    @php($isActive = $currentRoute === $item['route'] || ($item['route'] === 'messages.index' && request()->routeIs('messages.conversation')) || ($item['route'] === 'cases.index' && request()->routeIs('cases.show', 'cases.reformation-record')))
                    <a class="nav-link{{ $isActive ? ' active' : '' }}" href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}@if ($item['route'] === 'notifications.index' && $unreadCount) <span class="badge">{{ $unreadCount }}</span>@endif</span>
                    </a>
                @endforeach
            </nav>
        </div>
    @endif
@endforeach
