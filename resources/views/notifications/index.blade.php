<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; background: var(--bg-page, #f4f7f2); color: var(--text-primary, #172017); display: block; justify-content: flex-start; padding: 0; }
        .notification-wrap { margin: 0 auto; max-width: 100%; padding: 24px; width: 100%; }
        .notification-heading { align-items: center; display: flex; gap: 16px; justify-content: space-between; margin-bottom: 18px; }
        .notification-heading h1 { color: var(--text-primary, #172017); font-size: 24px; margin: 0 0 4px; }
        .notification-heading p { color: var(--text-muted, #62705f); font-size: 13px; margin: 0; }
        .notification-summary { align-items: center; background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce7d9); border-radius: 8px; display: flex; gap: 12px; padding: 12px 14px; }
        .summary-icon { align-items: center; background: var(--surface-accent, #eaf7e8); border-radius: 8px; color: var(--accent, #177124); display: flex; font-size: 18px; height: 40px; justify-content: center; width: 40px; }
        .summary-count { color: var(--text-primary, #172017); font-size: 19px; font-weight: 400; line-height: 1; }
        .summary-label { color: var(--text-muted, #687565); font-size: 11px; margin-top: 4px; }
        .notification-panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce7d9); border-radius: 8px; box-shadow: var(--sicms-shadow, 0 8px 26px rgba(18,60,27,.07)); overflow: hidden; }
        .notification-toolbar { align-items: center; border-bottom: 1px solid var(--divider, #e5ece3); display: flex; justify-content: space-between; gap: 12px; min-height: 58px; padding: 12px 16px; }
        .notification-toolbar strong { color: var(--text-primary, #263225); font-size: 14px; }
        .notification-toolbar .btn { align-items: center; display: inline-flex; gap: 7px; }
        .notification-filters { align-items: end; border-bottom: 1px solid var(--divider, #e5ece3); display: grid; gap: 12px; grid-template-columns: minmax(220px,1fr) 180px auto; padding: 14px 16px; }
        .notification-filters .field { margin: 0; }
        .notification-pagination { align-items: center; display: flex; gap: 7px; justify-content: center; padding: 14px; }
        .notification-pagination button { background: var(--surface-primary, #fff); border:1px solid var(--border-primary, #cfdbcc); border-radius:6px; color: var(--text-primary, #294729); cursor:pointer; min-height:34px; padding:6px 10px; }
        .notification-pagination button.active { background: var(--accent, #177124); color: #fff; }
        .notification-pagination button:disabled { cursor:not-allowed;opacity:.45; }
        .notification-group-title { background: var(--surface-secondary, #f7faf6); border-bottom: 1px solid var(--divider, #e7ede5); color: var(--text-muted, #657363); font-size: 11px; font-weight: 400; padding: 9px 18px; text-transform: uppercase; }
        .notification-item-row { align-items: flex-start; border-bottom: 1px solid var(--divider, #e9eee7); cursor: pointer; display: grid; gap: 13px; grid-template-columns: 44px minmax(0,1fr) auto; padding: 16px 18px; position: relative; transition: background .16s ease; }
        .notification-item-row:last-child { border-bottom: 0; }
        .notification-item-row:hover { background: var(--hover-bg, #fafcf9); }
        .notification-item-row.unread { background: rgba(26, 157, 0, 0.04); }
        .notification-item-row.unread:hover { background: rgba(26, 157, 0, 0.06); }
        .notification-item-row.unread::before { background: var(--accent, #1a8f2c); bottom: 0; content: ''; left: 0; position: absolute; top: 0; width: 4px; }
        .item-icon { align-items: center; background: var(--surface-secondary, #edf3eb); border-radius: 8px; color: var(--text-secondary, #426344); display: flex; font-size: 18px; height: 42px; justify-content: center; width: 42px; }
        .unread .item-icon { background: rgba(26, 157, 0, 0.1); color: var(--accent, #167224); }
        .item-content { min-width: 0; }
        .item-title-line { align-items: center; display: flex; gap: 8px; }
        .item-title { color: var(--text-primary, #1d2a1d); font-size: 14px; font-weight: 400; margin: 0; }
        .unread-dot { background: var(--accent, #1a8f2c); border-radius: 50%; display: inline-block; height: 7px; width: 7px; }
        .item-message { color: var(--text-muted, #586655); font-size: 13px; line-height: 1.55; margin: 5px 0 7px; overflow-wrap: anywhere; }
        .item-meta { align-items: center; color: var(--text-muted, #748071); display: flex; flex-wrap: wrap; font-size: 11px; gap: 10px; }
        .related-link { align-items: center; color: var(--accent, #176f22); display: inline-flex; font-weight: 300; gap: 5px; text-decoration: none; }
        .related-link:hover { text-decoration: underline; }
        .item-actions { align-items: flex-end; display: flex; flex-direction: column; gap: 8px; }
        .mark-read { background: transparent; border: 1px solid var(--border-primary, #cad7c7); color: var(--text-primary, #365136); font-size: 12px; padding: 7px 10px; }
        .read-label { color: var(--text-muted, #859083); font-size: 11px; white-space: nowrap; }
        .empty-state { align-items: center; display: flex; flex-direction: column; padding: 64px 24px; text-align: center; }
        .empty-state i { align-items: center; background: var(--surface-accent, #eaf4e8); border-radius: 50%; color: var(--accent, #428247); display: flex; font-size: 28px; height: 64px; justify-content: center; width: 64px; }
        .empty-state h2 { color: var(--text-primary, #263225); font-size: 17px; margin: 14px 0 5px; }
        .empty-state p { color: var(--text-muted, #687565); font-size: 13px; margin: 0; }
        @media (max-width: 700px) { .notification-heading { align-items: flex-start; flex-direction: column; } .notification-summary { width: 100%; } .notification-item-row { grid-template-columns: 42px minmax(0,1fr); padding: 14px; } .item-actions { flex-direction: row; grid-column: 2; justify-content: flex-start; } }
        @media (max-width: 480px) { .notification-wrap { padding: 14px; } .notification-toolbar { align-items: flex-start; flex-direction: column; } .notification-toolbar form,.notification-toolbar button { width: 100%; } }
    </style>
</head>
<body>
<div class="dashboard-shell">
    @include('layouts.sidebar')
    <div class="app-content">
        @include('layouts.topbar', ['pageTitle' => 'Notifications'])
        <main class="notification-wrap">
            <header class="notification-heading">
                <div><h1>Notification Center</h1><p>Updates about your cases, hearings, messages, and account activity.</p></div>
                <div class="notification-summary"><span class="summary-icon"><i class="bi bi-bell"></i></span><div><div class="summary-count">{{ (int) $unreadCount }}</div><div class="summary-label">Unread notification{!! $unreadCount === 1 ? '' : 's' !!}</div></div></div>
            </header>

            <section class="notification-panel" aria-label="Notifications">
                <div class="notification-toolbar">
                    <strong id="notificationResultCount">{{ count($notifications) }} notification{{ count($notifications) === 1 ? '' : 's' }}</strong>
                    <form method="POST" action="{{ route('notifications.index') }}">
                        {!! \App\Helpers\Security::csrfField() !!}
                        <button class="btn btn-primary" type="submit" name="notification_action" value="mark_all" {!! $unreadCount === 0 ? 'disabled' : '' !!}><i class="bi bi-check2-all"></i> Mark All as Read</button>
                    </form>
                </div>
                <form class="notification-filters" id="notificationFilters" method="GET" action="{{ route('notifications.index') }}">
                    <div class="field"><label for="notification_search">Search</label><div class="sicms-search"><i class="bi bi-search sicms-search-icon" aria-hidden="true"></i><input id="notification_search" name="search" type="search" placeholder="Search title or message"></div></div>
                    <div class="field"><label for="notification_read">Status</label><select id="notification_read" name="read"><option value="">All Notifications</option><option value="unread">Unread</option><option value="read">Read</option></select></div>
                    <button class="btn btn-secondary" id="resetNotificationFilters" type="button"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                </form>

                <div id="notificationList" data-notification-open>
                @if (empty($notifications))
                    <div class="empty-state"><i class="bi bi-bell-slash"></i><h2>No notifications yet</h2><p>Updates about your cases and activity in DARIS will appear here.</p></div>
                @endif

                @foreach ($notifications as $notification)
                    @php
$group = notification_group($notification['created_at']);
@endphp
                    @php
if ($group !== $currentGroup): $currentGroup = $group;
@endphp<div class="notification-group-title">{{ $group }}</div>@endif
                    @php
$isUnread = (int) $notification['is_read'] === 0;
@endphp
                    <article class="notification-item-row {!! $isUnread ? 'unread' : '' !!}"
                        data-notification-id="{{ (int) $notification['notification_id'] }}"
                        data-unread="{!! $isUnread ? '1' : '0' !!}"
                        data-destination="{{ !empty($notification['link']) ? url($notification['link']) : '' }}">
                        <span class="item-icon"><i class="bi {{ notification_icon($notification['type']) }}"></i></span>
                        <div class="item-content">
                            <div class="item-title-line"><h2 class="item-title">{{ $notification['title'] }}</h2>@if ($isUnread)<span class="unread-dot" title="Unread"></span>@endif</div>
                            <p class="item-message">{{ $notification['message'] }}</p>
                            <div class="item-meta"><span><i class="bi bi-clock"></i> {{ time_ago($notification['created_at']) }}</span>@if (!empty($notification['link']))<a class="related-link" href="{{ url($notification['link']) }}">Open related page <i class="bi bi-arrow-right"></i></a>@endif</div>
                        </div>
                        <div class="item-actions">
                            @if ($isUnread)<form method="POST" action="{{ route('notifications.index') }}">{!! \App\Helpers\Security::csrfField() !!}<input type="hidden" name="notification_id" value="{{ (int) $notification['notification_id'] }}"><button class="btn mark-read" type="submit" name="notification_action" value="mark_one"><i class="bi bi-check2"></i> Mark read</button></form>@else<span class="read-label"><i class="bi bi-check2"></i> Read</span>@endif
                        </div>
                    </article>
                @endforeach
                </div>
                <nav class="notification-pagination" id="notificationPagination" aria-label="Notification pages"></nav>
            </section>
        </main>
    </div>
</div>
<script>
(()=>{const form=document.getElementById('notificationFilters'),list=document.getElementById('notificationList'),pager=document.getElementById('notificationPagination'),count=document.getElementById('notificationResultCount');if(!form||!list)return;const size=10,esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));const appBaseUrl={!! json_encode(url('/'), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!};const notificationUrl=link=>link?appBaseUrl+'/'+String(link).replace(/^\/+/, ''):'';let items={!! json_encode(array_values($notifications), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!},page=1,timer,request;const icon=t=>{t=String(t).toLowerCase();return t.includes('message')?'bi-chat-dots':t.includes('hearing')?'bi-calendar-event':t.includes('revision')?'bi-pencil-square':t.includes('case')||t.includes('complaint')?'bi-folder2-open':'bi-bell'};function render(){const pages=Math.max(1,Math.ceil(items.length/size));page=Math.min(page,pages);const slice=items.slice((page-1)*size,page*size);list.innerHTML=slice.length?slice.map(n=>`<article class="notification-item-row ${+n.is_read===0?'unread':''}" data-notification-id="${+n.notification_id}" data-unread="${+n.is_read===0?1:0}" data-destination="${esc(notificationUrl(n.link))}"><span class="item-icon"><i class="bi ${icon(n.type)}"></i></span><div class="item-content"><div class="item-title-line"><h2 class="item-title">${esc(n.title)}</h2></div><p class="item-message">${esc(n.message)}</p><div class="item-meta"><span><i class="bi bi-clock"></i> ${esc(new Date(n.created_at.replace(' ','T')).toLocaleString())}</span>${n.link?`<a class="related-link" href="${esc(notificationUrl(n.link))}">Open related page <i class="bi bi-arrow-right"></i></a>`:''}</div></div><div class="item-actions">${+n.is_read===0?`<form method="POST" action="{{ route('notifications.index') }}"><input type="hidden" name="csrf_token" value="{{ csrf_token() }}"><input type="hidden" name="notification_id" value="${+n.notification_id}"><button class="btn mark-read" name="notification_action" value="mark_one">Mark read</button></form>`:'<span class="read-label"><i class="bi bi-check2"></i> Read</span>'}</div></article>`).join(''):'<div class="empty-state"><i class="bi bi-bell-slash"></i><h2>No notifications found</h2><p>Try changing the current search or status filter.</p></div>';pager.innerHTML=pages<=1?'':`<button data-page="1" ${page===1?'disabled':''}>First</button><button data-page="${page-1}" ${page===1?'disabled':''}>Previous</button><button class="active" disabled>Page ${page} of ${pages}</button><button data-page="${page+1}" ${page===pages?'disabled':''}>Next</button><button data-page="${pages}" ${page===pages?'disabled':''}>Last</button>`;count.textContent=`${items.length} notification${items.length===1?'':'s'}`}async function load(){if(request)request.abort();request=new AbortController();const p=new URLSearchParams(new FormData(form));p.set('ajax','1');const r=await fetch(`{{ route('notifications.index') }}?${p}`,{headers:{'X-Requested-With':'XMLHttpRequest'},signal:request.signal});const d=await r.json();if(!d.success)throw Error(d.message);items=d.notifications;page=1;render();p.delete('ajax');history.replaceState(null,'',p.toString()?`{{ route('notifications.index') }}?${p}`:'{{ route('notifications.index') }}')}pager.addEventListener('click',e=>{const b=e.target.closest('[data-page]');if(b){page=+b.dataset.page;render()}});form.addEventListener('submit',e=>{e.preventDefault();load().catch(()=>{})});form.elements.read.addEventListener('change',load);form.elements.search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(load,400)});document.getElementById('resetNotificationFilters').addEventListener('click',()=>{form.reset();load()});render()})();
</script>
<script>
(() => {
    const form = document.getElementById('notificationFilters');
    const list = document.getElementById('notificationList');
    const cleanUrl = () => history.replaceState(null, '', '{{ route('notifications.index') }}');
    if (!form || !list) return;
    form.reset();
    cleanUrl();
    new MutationObserver(cleanUrl).observe(list, { childList: true, subtree: true });
    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
})();
</script>
<script>
(() => {
    const list = document.getElementById('notificationList');
    const updateSummary = unread => {
        const count = document.querySelector('.notification-summary .summary-count');
        const label = document.querySelector('.notification-summary .summary-label');
        if (count) count.textContent = String(unread);
        if (label) label.textContent = `Unread notification${unread === 1 ? '' : 's'}`;
        document.querySelectorAll('.notification-badge').forEach(badge => {
            badge.textContent = unread > 0 ? String(unread) : '';
            badge.hidden = unread === 0;
        });
    };

    list?.addEventListener('submit', async event => {
        const form = event.target;
        const button = event.submitter;
        if (!(form instanceof HTMLFormElement) || button?.value !== 'mark_one') return;
        event.preventDefault();
        button.disabled = true;
        const original = button.innerHTML;
        button.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Markingâ€¦';
        try {
            const data = new FormData(form);
            data.set('notification_action', 'mark_one');
            const response = await fetch(form.action, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload?.success) throw new Error(payload?.message || 'Unable to mark this notification as read.');
            const item = form.closest('[data-notification-id]');
            item?.classList.remove('unread');
            if (item) item.dataset.unread = '0';
            form.outerHTML = '<span class="read-label"><i class="bi bi-check2"></i> Read</span>';
            updateSummary(Number(payload.unread || 0));
            window.DARISAlert?.toast('success', 'Notification Updated', payload.message);
        } catch (error) {
            button.disabled = false;
            button.innerHTML = original;
            window.DARISAlert?.toast('error', 'Unable to Update Notification', error.message || 'Please try again.');
        }
    });

    document.addEventListener('daris:notifications-read', event => {
        const unread = Number(event.detail?.unread || 0);
        updateSummary(unread);
        if (!event.detail?.all) return;
        list?.querySelectorAll('[data-notification-id]').forEach(item => {
            item.classList.remove('unread');
            item.dataset.unread = '0';
            const actions = item.querySelector('.item-actions');
            if (actions) actions.innerHTML = '<span class="read-label"><i class="bi bi-check2"></i> Read</span>';
        });
    });
})();
</script>
</body>
</html>
