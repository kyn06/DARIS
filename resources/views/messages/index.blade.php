<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Messages | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body { align-items: stretch; background: #eef2ec; display: block; justify-content: flex-start; min-height: 100vh; padding: 0; }
        .messenger-shell { display: grid; grid-template-columns: 300px minmax(0, 1fr); height: calc(100vh - 76px); }
        .conversation-sidebar { background: #fff; border-right: 1px solid #dce5da; display: flex; flex-direction: column; min-width: 0; }
        .sidebar-top { border-bottom: 1px solid #edf4eb; padding: 18px 16px 14px; position: relative; }
        .new-conversation-btn { align-items: center; background: transparent; border: 0; border-radius: 8px; color: #123c1b; cursor: pointer; display: inline-flex; font-size: 22px; height: 34px; justify-content: center; position: absolute; right: 12px; top: 14px; width: 34px; }
        .new-conversation-btn:hover, .new-conversation-btn.open { background: #dfe8dc; color: #1A9D00; }
        .candidate-popover-overlay { align-items: center; background: rgba(10, 28, 14, 0.55); display: flex; inset: 0; justify-content: center; position: fixed; z-index: 90; }
        .candidate-popover { background: #fff; border: 1px solid #dce5da; border-radius: 12px; box-shadow: 0 18px 48px rgba(0, 0, 0, 0.25); display: flex; flex-direction: column; max-height: min(75vh, 480px); max-width: calc(100vw - 32px); overflow: hidden; width: 380px; z-index: 95; }
        .conversation-filter-group { display: grid; gap: 6px; grid-template-columns: repeat(4, 1fr); margin-top: 10px; }
        .conversation-filter-btn { background: #eef2ec; border: 1px solid #dce5da; border-radius: 8px; color: #123c1b; cursor: pointer; font: inherit; font-size: 11px; font-weight: 700; padding: 8px 0; text-align: center; transition: background 0.15s ease, color 0.15s ease; }
        .conversation-filter-btn:hover { background: #dfe8dc; }
        .conversation-filter-btn.active { background: #123c1b; border-color: #123c1b; color: #fff; }
        .popover-header { align-items: center; border-bottom: 1px solid #edf4eb; color: #123c1b; display: flex; font-size: 13px; justify-content: space-between; padding: 13px 14px; }
        .popover-close { background: transparent; border: 0; color: #687365; cursor: pointer; font-size: 13px; padding: 2px 4px; }
        .popover-close:hover { color: #b3261e; }
        .popover-hint { color: #687365; font-size: 11.5px; line-height: 1.4; margin: 0; padding: 10px 14px 4px; }
        .popover-search { padding: 8px 14px 6px; }
        .candidate-list { border-top: 1px solid #f0f5ee; margin-top: 6px; overflow-y: auto; padding: 6px; }
        .candidate-item { align-items: center; background: transparent; border: 0; border-bottom: 1px solid #f0f5ee; cursor: pointer; display: grid; gap: 10px; grid-template-columns: 36px minmax(0, 1fr); padding: 8px 9px; text-align: left; width: 100%; }
        .candidate-item:last-child { border-bottom: 0; }
        .candidate-item:hover { background: #eef8ec; }
        .candidate-item .avatar { font-size: 12px; height: 36px; width: 36px; }
        .candidate-name { color: #172017; display: block; font-size: 13px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .candidate-meta { color: #687365; display: block; font-size: 11.5px; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .candidate-empty { color: #667162; font-size: 12px; padding: 16px 10px; text-align: center; }
        .sidebar-top h1 { color: #123c1b; font-size: 20px; margin: 0 0 12px; }
        .search { background: #f1f4f0; border: 1px solid #dce5da; border-radius: 999px; color: #172017; font: inherit; padding: 10px 14px; width: 100%; }
        .conversation-list { overflow-y: auto; padding: 8px; }
        .conversation-item { position: relative; }
        .conversation-card { align-items: center; border: 0; border-radius: 8px; background: transparent; cursor: pointer; display: grid; grid-template-columns: 44px minmax(0, 1fr) auto; gap: 10px; padding: 10px; text-align: left; width: 100%; }
        .conversation-card:hover, .conversation-card.active { background: #eef8ec; }
        .conversation-menu-btn { align-items: center; background: transparent; border: 0; border-radius: 50%; color: #687365; cursor: pointer; display: inline-flex; font-size: 16px; height: 26px; justify-content: center; position: absolute; right: 4px; top: 4px; width: 26px; z-index: 2; }
        .conversation-menu-btn:hover, .conversation-menu-btn.open { background: #dfe8dc; color: #123c1b; }
        .conversation-menu { background: #fff; border: 1px solid #dce5da; border-radius: 8px; box-shadow: 0 10px 24px rgba(18, 60, 27, 0.14); min-width: 190px; padding: 6px; position: absolute; right: 8px; top: 32px; z-index: 40; }
        .conversation-menu-delete { align-items: center; background: transparent; border: 0; border-radius: 6px; color: #b3261e; cursor: pointer; display: flex; font: inherit; font-size: 13px; font-weight: 600; gap: 8px; padding: 8px 10px; text-align: left; white-space: nowrap; width: 100%; }
        .conversation-menu-delete:hover { background: #fdecea; }
        .avatar { align-items: center; background: #dfe8dc; border-radius: 50%; color: #123c1b; display: inline-flex; font-size: 14px; font-weight: 700; height: 42px; justify-content: center; width: 42px; }
        .avatar.large { font-size: 16px; height: 48px; width: 48px; }
        .conversation-main { min-width: 0; }
        .name { color: #172017; display: block; font-size: 14px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .role { color: #687365; display: block; font-size: 12px; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .preview { color: #536052; display: block; font-size: 12px; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .conversation-meta { align-items: flex-end; display: flex; flex-direction: column; gap: 6px; min-width: 52px; padding-right: 18px; }
        .time { color: #6f7a6c; font-size: 11px; white-space: nowrap; }
        .badge { background: #1A9D00; border-radius: 999px; color: #fff; font-size: 11px; font-weight: 700; min-width: 20px; padding: 3px 6px; text-align: center; }
        .conversation-meta .badge { background: #c62828; }
        .chat { background: #f7faf6; display: grid; grid-template-rows: auto 1fr auto; min-width: 0; }
        .chat-header { align-items: center; background: #fff; border-bottom: 1px solid #dce5da; display: flex; gap: 12px; justify-content: space-between; padding: 14px 20px; }
        .chat-person { align-items: center; display: flex; gap: 12px; min-width: 0; }
        .chat-person-text { min-width: 0; }
        .thread-info-btn { align-items: center; background: #eef2ec; border: 0; border-radius: 50%; color: #123c1b; cursor: pointer; display: inline-flex; flex: 0 0 36px; font-size: 16px; height: 36px; justify-content: center; width: 36px; }
        .thread-info-btn:hover, .thread-info-btn.open { background: #dfe8dc; }
        .thread-info-btn:disabled { cursor: not-allowed; opacity: 0.4; }
        .thread-info-panel { background: #fff; border: 1px solid #dce5da; border-radius: 12px; box-shadow: 0 16px 40px rgba(18, 60, 27, 0.18); max-height: min(70vh, 520px); overflow-y: auto; padding: 8px; position: absolute; right: 18px; top: 60px; width: 330px; z-index: 70; }
        .chat-header { position: relative; }
        .thread-info-head { align-items: center; border-bottom: 1px solid #edf4eb; display: flex; gap: 10px; margin-bottom: 6px; padding: 10px 10px 12px; }
        .thread-info-head strong { color: #172017; display: block; font-size: 14px; }
        .thread-info-head span:not(.avatar) { color: #687365; display: block; font-size: 12px; margin-top: 2px; }
        .info-case { border-bottom: 1px solid #f0f5ee; padding: 10px; }
        .info-case:last-child { border-bottom: 0; }
        .info-section { border-bottom: 1px solid #e4ecdf; }
        .info-section:last-child { border-bottom: 0; }
        .info-section-title { align-items: center; background: #f6faf3; color: #3d4a38; display: flex; font-size: 11px; font-weight: 800; gap: 7px; letter-spacing: .06em; padding: 7px 10px; text-transform: uppercase; }
        .info-section-count { background: #1A6D00; border-radius: 999px; color: #fff; font-size: 10px; font-weight: 800; line-height: 1; margin-left: auto; padding: 3px 7px; }
        .info-case-number { align-items: center; color: #1A6D00; display: flex; font-size: 13px; font-weight: 800; gap: 7px; margin-bottom: 7px; text-decoration: none; }
        .info-case-number:hover { text-decoration: underline; }
        .info-grid { display: grid; gap: 7px; }
        .info-grid>div { display: flex; gap: 8px; justify-content: space-between; }
        .info-grid em { color: #687365; font-size: 11px; font-style: normal; font-weight: 700; text-transform: uppercase; }
        .info-grid strong { color: #172017; font-size: 12px; text-align: right; }
        .info-note { align-items: center; color: #687365; display: flex; flex-direction: column; font-size: 12px; gap: 6px; padding: 22px 14px; text-align: center; }
        .info-note i { font-size: 22px; }
        .info-note.empty i { color: #c9d4c6; }
        .dashboard-link { background: #123c1b; border-radius: 8px; color: #fff; padding: 9px 12px; text-decoration: none; white-space: nowrap; }
        .chat-body { overflow-y: auto; padding: 22px 24px; }
        .date-separator { align-items: center; color: #7a8577; display: flex; font-size: 12px; gap: 12px; justify-content: center; margin: 16px 0; }
        .date-separator::before, .date-separator::after { background: #dce5da; content: ""; height: 1px; max-width: 120px; flex: 1; }
        .message-row { display: flex; margin: 7px 0 12px; }
        .message-row.outgoing { justify-content: flex-end; }
        .bubble-wrap { max-width: min(70%, 640px); }
        .message-bubble { background: #e8e8e8; border-radius: 18px 18px 18px 6px; color: #172017; line-height: 1.5; padding: 10px 13px; white-space: pre-wrap; word-break: break-word; }
        .message-row.outgoing .message-bubble { background: #e8f7d9; border-radius: 18px 18px 6px 18px; }
        .message-time { color: #747e71; font-size: 11px; margin: 4px 6px 0; }
        .message-row.outgoing .message-time { text-align: right; }
        .message-receipt { color: #687365; font-size: 11px; margin-left: 6px; }
        .message-receipt.is-read { color: #1a8c2b; font-weight: 700; }
        .empty-state { color: #667162; padding: 40px 20px; text-align: center; }
        .composer { align-items: flex-end; background: #fff; border-top: 1px solid #dce5da; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; padding: 14px 18px; }
        .send-btn { border: 0; border-radius: 999px; cursor: pointer; font: inherit; height: 42px; width: 42px; }
        .send-btn { background: #1A9D00; color: #fff; font-weight: 700; }
        .message-input { background: #f1f4f0; border: 1px solid #dce5da; border-radius: 22px; font: inherit; line-height: 1.4; max-height: 130px; min-height: 42px; padding: 11px 14px; resize: none; width: 100%; }
        .recipient-note { color: #6f7a6c; font-size: 12px; grid-column: 1 / -1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .recipient-note.recipient-error { color: #b3261e; white-space: normal; }
        .modal-overlay { align-items: center; background: rgba(10, 28, 14, 0.55); display: flex; inset: 0; justify-content: center; position: fixed; z-index: 100; }
        .modal-box { background: var(--surface-primary, #fff); border-radius: 12px; box-shadow: 0 18px 48px rgba(0, 0, 0, 0.25); max-width: 400px; padding: 22px 24px; width: calc(100% - 40px); }
        .modal-box h3 { color: var(--text-primary, #123c1b); font-size: 17px; margin: 0 0 8px; }
        .modal-box p { color: var(--text-muted, #536052); font-size: 13px; line-height: 1.5; margin: 0 0 18px; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
        .modal-actions button { border: 0; border-radius: 8px; cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; padding: 9px 16px; }
        .modal-cancel { background: var(--surface-accent, #eef2ec); color: var(--text-primary, #172017); }
        .modal-cancel:hover { background: var(--surface-soft, #dfe8dc); }
        .modal-confirm { background: var(--danger, #b3261e); color: #fff; }
        .modal-confirm:hover { background: #99201a; }
        .hidden { display: none; }
        /* Profile pictures (authenticated URL); initials only when there is none or it fails to load. */
        .avatar.has-photo { background: transparent; overflow: hidden; padding: 0; }
        .avatar.has-photo img { border-radius: 50%; display: block; height: 100%; object-fit: cover; width: 100%; }
        .avatar.small { flex: 0 0 30px; font-size: 11px; height: 30px; width: 30px; }
        .message-row.incoming { align-items: flex-end; gap: 8px; }
        /* Conversation of an archived case: history stays readable, composing is disabled. */
        .composer.read-only { grid-template-columns: 1fr; }
        .composer.read-only .message-input, .composer.read-only .send-btn, .composer.read-only .recipient-note { display: none; }
        .archived-chat-notice { align-items: center; background: #fff4d6; border: 1px solid #f0dca6; border-radius: 10px; color: #6b4a00; display: flex; font-size: 13px; gap: 10px; line-height: 1.45; padding: 11px 14px; }
        .archived-chat-notice.hidden { display: none; }
        .archived-chat-notice i { font-size: 17px; }
        html[data-theme="dark"] .archived-chat-notice { background: rgba(255, 180, 40, 0.12); border-color: rgba(255, 194, 77, 0.35); color: #ffd98a; }
        /* Responsive layout (split pane, tablet, single-view mobile) lives in css/messages.css. */
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/messages.css') }}?v=20261020a">
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content messages-content">
        @include('layouts.topbar', ['pageTitle' => 'Messages'])
    <div class="messenger-shell" id="messengerShell">
        <aside class="conversation-sidebar">
            <div class="sidebar-top">
                @if ($canStartConversation)
                    <button class="new-conversation-btn" id="newConversationBtn" type="button" title="Start a new conversation" aria-label="Start a new conversation" aria-expanded="false"><i class="bi bi-plus-square"></i></button>
                @endif
                <div class="conversation-title"><div><h1>Messages</h1><span>{{ count($conversations) }} conversation{{ count($conversations) === 1 ? '' : 's' }}</span></div></div>
                <label class="conversation-search sicms-search" for="conversationSearch">
                    <i class="bi bi-search sicms-search-icon" aria-hidden="true"></i>
                    <input id="conversationSearch" type="search" placeholder="Search conversations" autocomplete="off">
                </label>

                @if ($canStartConversation)
                <div class="conversation-filter-group" id="conversationFilterGroup">
                    <button class="conversation-filter-btn active" id="filterAll" type="button" data-filter="all">All</button>
                    <button class="conversation-filter-btn" id="filterComplainant" type="button" data-filter="complainant">Complainant</button>
                    <button class="conversation-filter-btn" id="filterRespondent" type="button" data-filter="respondent">Respondent</button>
                    <button class="conversation-filter-btn" id="filterStaffs" type="button" data-filter="staffs">Staffs</button>
                </div>
            @endif
            </div>

            @if ($canStartConversation)
                <div class="candidate-popover-overlay hidden" id="candidatePopoverOverlay" role="presentation">
                    <div class="candidate-popover" id="candidatePopover" role="dialog" aria-label="Start a new conversation">
                        <div class="popover-header">
                            <strong><i class="bi bi-chat-plus-dots"></i> Start a new conversation</strong>
                            <button class="popover-close" id="candidateClose" type="button" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                        </div>
                        <p class="popover-hint">Search any student, staff, or respondent. Searching a case number will show the complainant.</p>
                        <div class="popover-search"><div class="sicms-search"><i class="bi bi-search sicms-search-icon" aria-hidden="true"></i><input id="candidateSearch" type="search" placeholder="Search name, role, or case number" autocomplete="off"></div></div>
                        <div class="candidate-list" id="candidateList"></div>
                    </div>
                </div>
            @endif

            <div class="conversation-list" id="conversationList">
                @if (empty($conversations))
                    <div class="empty-state">No conversations yet.</div>
                @endif

                @foreach ($conversations as $conversation)
                    @php
$person = conversation_person($conversation);
@endphp
                    <div class="conversation-item">
                        <button
                            class="conversation-card {!! ($selectedConversationId === (string) $conversation['counterpart_account_id']) ? 'active' : '' !!} {!! (int) $conversation['unread_total'] > 0 ? 'has-unread' : '' !!}"
                            type="button"
                            data-conversation-id="{{ (int) $conversation['counterpart_account_id'] }}"
                            data-role="{{ $conversation['counterpart_role'] }}"
                            data-search="{{ strtolower($person['name'] . ' ' . $person['role']) }}">
                            @if (!empty($conversation['counterpart_avatar_url']))
                            <span class="avatar has-photo" data-initials="{{ initials($person['name']) }}"><img src="{{ $conversation['counterpart_avatar_url'] }}" alt="" loading="lazy"></span>
                            @else
                            <span class="avatar">{{ initials($person['name']) }}</span>
                            @endif
                            <span class="conversation-main">
                                <span class="name">{{ $person['name'] }}</span>
                                <span class="role">{{ $person['role'] }}</span>
                                <span class="preview">{{ preview_text($conversation['latest_message'] ?? '') }}</span>
                            </span>
                            <span class="conversation-meta">
                                <span class="time" data-time="{{ $conversation['latest_message_at'] ?? '' }}"></span>
                                @if ((int) $conversation['unread_total'] > 0)
                                    <span class="unread-label" title="{{ (int) $conversation['unread_total'] }} unread messages" aria-label="{{ (int) $conversation['unread_total'] }} new messages">
                                        <span class="unread-dot" aria-hidden="true"></span>
                                        {{ (int) $conversation['unread_total'] > 99 ? '99+' : (int) $conversation['unread_total'] }} new messages
                                    </span>
                                @endif
                            </span>
                        </button>
                        <button class="conversation-menu-btn" type="button" aria-label="Conversation options" aria-haspopup="true" data-conversation-id="{{ (int) $conversation['counterpart_account_id'] }}"><i class="bi bi-three-dots"></i></button>
                        <div class="conversation-menu hidden" data-menu-for="{{ (int) $conversation['counterpart_account_id'] }}">
                            <button class="conversation-menu-delete" type="button" data-conversation-id="{{ (int) $conversation['counterpart_account_id'] }}" data-counterpart-name="{{ $person['name'] }}"><i class="bi bi-trash3"></i> Delete conversation</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="conversation-search-empty hidden" id="conversationSearchEmpty"><i class="bi bi-search"></i><span>No conversations found.</span></div>
        </aside>

        <section class="chat">
            <header class="chat-header">
                <button class="chat-back-btn" id="chatBackBtn" type="button" title="Back to messages" aria-label="Back to messages"><i class="bi bi-arrow-left"></i></button>
                <div class="chat-person" id="chatHeader">
                    <span class="avatar large" id="chatAvatar">SD</span>
                    <div class="chat-person-text">
                        <div class="name" id="chatName">Select a conversation</div>
                        <div class="role" id="chatRole">Choose a conversation to start messaging.</div>
                    </div>
                </div>
                <button class="thread-info-btn" id="threadInfoBtn" type="button" title="Conversation details" aria-label="Conversation details" aria-expanded="false" disabled><i class="bi bi-info-circle"></i></button>
                <div class="thread-info-panel hidden" id="threadInfoPanel" role="dialog" aria-label="Conversation details">
                    <div class="thread-info-head">
                        <span class="avatar" id="infoAvatar">SD</span>
                        <div>
                            <strong id="infoName">Select a conversation</strong>
                            <span id="infoRole">&nbsp;</span>
                        </div>
                    </div>
                    <div id="infoBody"><div class="info-note"><i class="bi bi-person-x"></i>No details available.</div></div>
                </div>
            </header>

            <div class="chat-body" id="chatBody">
                <div class="chat-empty"><i class="bi bi-chat-square-text"></i><strong>Select a conversation</strong><span>Choose a person from the conversation list.</span></div>
            </div>

            <form class="composer" id="messageForm" method="POST" action="{{ route('messages.send') }}">
                {!! \App\Helpers\Security::csrfField() !!}
                <input type="hidden" name="ajax" value="1">
                <input type="hidden" name="complaint_id" id="complaintId" value="0">
                <input type="hidden" name="receiver_account_id" id="recipientInput" value="{{ (int) ($recipient['account_id'] ?? 0) }}">
                <textarea class="message-input" id="messageInput" name="message" rows="2" placeholder="Write a message" disabled></textarea>
                <input type="file" id="messageAttachments" name="attachments[]" multiple hidden disabled>
                <button class="attachment-btn" id="attachmentButton" type="button" title="Attach files (up to 10 MB each)" aria-label="Attach files" disabled><i class="bi bi-paperclip"></i></button>
                <button class="send-btn" id="sendButton" type="submit" title="Send message" aria-label="Send message" disabled><i class="bi bi-send-fill"></i></button>
                <div class="attachment-preview hidden" id="attachmentPreview"></div>
                <div class="recipient-note" id="recipientNote">Select a conversation to start messaging.</div>
                <div class="archived-chat-notice hidden" id="archivedChatNotice" role="status"><i class="bi bi-archive" aria-hidden="true"></i><span>{{ $readOnlyMessage }}</span></div>
            </form>
        </section>
    </div>
        </div>
    </div>

    <div class="modal-overlay hidden" id="deleteModal">
        <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
            <h3 id="deleteModalTitle">Delete this conversation?</h3>
            <p id="deleteModalText">This will permanently remove your messages in this conversation. This action cannot be undone.</p>
            <div class="modal-actions">
                <button class="modal-cancel" id="deleteCancel" type="button">Cancel</button>
                <button class="modal-confirm" id="deleteConfirm" type="button">Delete</button>
            </div>
        </div>
    </div>

    <script>
        const currentUserId = {{ (int) $user['account_id'] }};
        const currentUserRole = {!! json_encode((string) $user['role']) !!};
        const MESSAGES_INDEX_URL = {!! json_encode(route('messages.index')) !!};
        const MESSAGES_DELETE_URL = {!! json_encode(route('messages.delete')) !!};
        const MESSAGES_START_URL = {!! json_encode(route('messages.start')) !!};
        const CASES_SHOW_URL = {!! json_encode(route('cases.show')) !!};
        let conversations = {!! json_encode($conversations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        let candidates = {!! json_encode($candidates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        let selectedConversationId = {!! json_encode((string) $selectedConversationId) !!};
        let selectedRecipient = {!! json_encode($recipient, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        let selectedCases = {!! json_encode($caseGroups, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        let selectedIsStaff = {!! $isStaffPeer ? 'true' : 'false' !!};
        let selectedReadOnly = {!! !empty($readOnly) ? 'true' : 'false' !!};
        let messages = {!! json_encode($messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

        const conversationList = document.getElementById('conversationList');
        const conversationSearch = document.getElementById('conversationSearch');
        const conversationSearchEmpty = document.getElementById('conversationSearchEmpty');
        const chatBody = document.getElementById('chatBody');
        const chatAvatar = document.getElementById('chatAvatar');
        const chatName = document.getElementById('chatName');
        const chatRole = document.getElementById('chatRole');
        const messageForm = document.getElementById('messageForm');
        const complaintId = document.getElementById('complaintId');
        const messageInput = document.getElementById('messageInput');
        const messageAttachments = document.getElementById('messageAttachments');
        const attachmentButton = document.getElementById('attachmentButton');
        const attachmentPreview = document.getElementById('attachmentPreview');
        const recipientInput = document.getElementById('recipientInput');
        const recipientNote = document.getElementById('recipientNote');
        const sendButton = document.getElementById('sendButton');
        const archivedChatNotice = document.getElementById('archivedChatNotice');
        const deleteModal = document.getElementById('deleteModal');
        const deleteModalText = document.getElementById('deleteModalText');
        const deleteCancel = document.getElementById('deleteCancel');
        const deleteConfirm = document.getElementById('deleteConfirm');
        const newConversationBtn = document.getElementById('newConversationBtn');
        const candidatePopover = document.getElementById('candidatePopover');
        const candidatePopoverOverlay = document.getElementById('candidatePopoverOverlay');
        const candidateClose = document.getElementById('candidateClose');
        const candidateSearch = document.getElementById('candidateSearch');
        const candidateList = document.getElementById('candidateList');
        const threadInfoBtn = document.getElementById('threadInfoBtn');
        const threadInfoPanel = document.getElementById('threadInfoPanel');
        const infoAvatar = document.getElementById('infoAvatar');
        const infoName = document.getElementById('infoName');
        const infoRole = document.getElementById('infoRole');
        const infoBody = document.getElementById('infoBody');
        let searchTimer;
        let pendingDeleteId = null;
        let conversationFilter = 'all';

        function normalizeRole(role) {
            const key = String(role || '').toLowerCase().replaceAll('_', '-').replaceAll(' ', '-');
            const labels = {
                'head-of-sdru': 'Head SDRU',
                'sdru-head': 'Head SDRU',
                'sdr-staff': 'Staff',
                'sdru-staff': 'Staff',
                'admin': 'Administrator',
                'student': 'Student'
            };

            return labels[key] || key.replaceAll('-', ' ').replace(/\b\w/g, letter => letter.toUpperCase());
        }

        function personForConversation(conversation) {
            const name = `${conversation.counterpart_first_name || ''} ${conversation.counterpart_last_name || ''}`.trim();

            return {
                name: name || 'SDRU',
                role: normalizeRole(conversation.counterpart_role || '')
            };
        }

        function initials(name) {
            const words = String(name || 'SD').trim().split(/\s+/);
            return `${words[0]?.[0] || 'S'}${words[1]?.[0] || ''}`.toUpperCase();
        }

        // The person's saved profile picture, or their initials when they have none.
        function avatarMarkup(url, name, extraClass = '') {
            const classes = `avatar${extraClass ? ' ' + extraClass : ''}`;
            if (url) {
                return `<span class="${classes} has-photo" data-initials="${escapeHtml(initials(name))}"><img src="${escapeHtml(url)}" alt="" loading="lazy"></span>`;
            }
            return `<span class="${classes}">${escapeHtml(initials(name))}</span>`;
        }

        function setAvatar(element, url, name) {
            element.classList.toggle('has-photo', Boolean(url));
            element.dataset.initials = initials(name);
            element.innerHTML = url ? `<img src="${escapeHtml(url)}" alt="" loading="lazy">` : escapeHtml(initials(name));
        }

        // A picture that cannot load falls back to initials.
        document.addEventListener('error', event => {
            const img = event.target;
            if (img?.tagName === 'IMG' && img.parentElement?.classList.contains('has-photo')) {
                const holder = img.parentElement;
                holder.classList.remove('has-photo');
                holder.textContent = holder.dataset.initials || '';
            }
        }, true);

        function parseDate(value) {
            return new Date(String(value || '').replace(' ', 'T'));
        }

        function isSameDay(left, right) {
            return left.getFullYear() === right.getFullYear() && left.getMonth() === right.getMonth() && left.getDate() === right.getDate();
        }

        function cardTime(value) {
            if (!value) {
                return '';
            }

            const date = parseDate(value);
            const now = new Date();
            const yesterday = new Date();
            yesterday.setDate(now.getDate() - 1);

            if (isSameDay(date, now)) {
                return date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            }

            if (isSameDay(date, yesterday)) {
                return 'Yesterday';
            }

            const dayDiff = Math.round((now - date) / 86400000);

            if (dayDiff < 7) {
                return date.toLocaleDateString([], { weekday: 'long' });
            }

            return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
        }

        function messageTime(value) {
            return parseDate(value).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        }

        function separatorLabel(value) {
            const date = parseDate(value);
            const now = new Date();
            const yesterday = new Date();
            yesterday.setDate(now.getDate() - 1);

            if (isSameDay(date, now)) {
                return 'Today';
            }

            if (isSameDay(date, yesterday)) {
                return 'Yesterday';
            }

            const dayDiff = Math.round((now - date) / 86400000);

            if (dayDiff < 7) {
                return date.toLocaleDateString([], { weekday: 'long' });
            }

            return date.toLocaleDateString([], { month: 'long', day: 'numeric', year: 'numeric' });
        }

        function preview(text) {
            const clean = String(text || '').replace(/\s+/g, ' ').trim();
            return clean ? (clean.length > 40 ? `${clean.slice(0, 37)}...` : clean) : 'No messages yet.';
        }

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function renderConversationList() {
            if (!conversations.length) {
                conversationList.innerHTML = '<div class="empty-state">No conversations yet.</div>';
                return;
            }

            conversationList.innerHTML = conversations.map(conversation => {
                const person = personForConversation(conversation);
                const threadId = String(conversation.counterpart_account_id);
                const isActive = threadId === String(selectedConversationId);
                const unread = Number(conversation.unread_total || 0);
                const unreadLabel = unread > 99 ? '99+' : unread;
                const searchable = `${person.name} ${person.role}`.toLowerCase();

                return `
                    <div class="conversation-item">
                        <button class="conversation-card ${isActive ? 'active' : ''} ${unread > 0 ? 'has-unread' : ''}" type="button" data-conversation-id="${escapeHtml(threadId)}" data-role="${escapeHtml(conversation.counterpart_role)}" data-search="${escapeHtml(searchable)}">
                            ${avatarMarkup(conversation.counterpart_avatar_url, person.name)}
                            <span class="conversation-main">
                                <span class="name">${escapeHtml(person.name)}</span>
                                <span class="role">${escapeHtml(person.role)}</span>
                                <span class="preview">${escapeHtml(preview(conversation.latest_message))}</span>
                            </span>
                            <span class="conversation-meta">
                                <span class="time">${escapeHtml(cardTime(conversation.latest_message_at))}</span>
                                ${unread > 0 ? `<span class="unread-label" title="${unread} unread messages" aria-label="${unread} new messages"><span class="unread-dot" aria-hidden="true"></span>${unreadLabel} new messages</span>` : ''}
                            </span>
                        </button>
                        <button class="conversation-menu-btn" type="button" aria-label="Conversation options" aria-haspopup="true" data-conversation-id="${escapeHtml(threadId)}"><i class="bi bi-three-dots"></i></button>
                        <div class="conversation-menu hidden" data-menu-for="${escapeHtml(threadId)}">
                            <button class="conversation-menu-delete" type="button" data-conversation-id="${escapeHtml(threadId)}" data-counterpart-name="${escapeHtml(person.name)}"><i class="bi bi-trash3"></i> Delete conversation</button>
                        </div>
                    </div>
                `;
            }).join('');

            filterConversations();
        }

        function renderHeader() {
            let name = 'Select a conversation';
            let roleText = 'Choose a conversation to start messaging.';

            if (selectedRecipient && Number(selectedRecipient.account_id) > 0) {
                name = `${selectedRecipient.first_name || ''} ${selectedRecipient.last_name || ''}`.trim() || 'SDRU';
                
                const complaints = selectedCases.complaints || [];
                const involvingMe = selectedCases.involving_me || [];
                
                let relation = normalizeRole(selectedRecipient.role);
                let caseNumbers = [];

                if (complaints.length > 0 && involvingMe.length === 0) {
                    relation = 'Complainant';
                    caseNumbers = complaints.map(c => c.case_number).filter(Boolean);
                } else if (involvingMe.length > 0 && complaints.length === 0) {
                    relation = 'Respondent';
                    caseNumbers = involvingMe.map(c => c.case_number).filter(Boolean);
                } else if (complaints.length > 0 || involvingMe.length > 0) {
                    const allCases = [...complaints, ...involvingMe];
                    caseNumbers = allCases.map(c => c.case_number).filter(Boolean);
                    relation = involvingMe.length > 0 ? 'Respondent' : 'Complainant';
                }

                if (caseNumbers.length > 0) {
                    roleText = `${relation} · Case: ${caseNumbers.join(', ')}`;
                } else {
                    roleText = relation;
                }
            } else {
                const conversation = conversations.find(item => String(item.counterpart_account_id) === String(selectedConversationId));
                if (conversation) {
                    const person = personForConversation(conversation);
                    name = person.name;
                    roleText = person.role;
                }
            }

            setAvatar(chatAvatar, selectedRecipient && Number(selectedRecipient.account_id) > 0 ? selectedRecipient.avatar_url : (conversations.find(item => String(item.counterpart_account_id) === String(selectedConversationId))?.counterpart_avatar_url), name);
            chatName.textContent = name;
            chatRole.textContent = roleText;
        }

        function renderThreadInfo() {
            let person = null;
            const conversation = selectedConversationId
                ? conversations.find(item => String(item.counterpart_account_id) === String(selectedConversationId))
                : null;

            if (conversation) {
                person = personForConversation(conversation);
            } else if (selectedRecipient && Number(selectedRecipient.account_id) > 0) {
                const name = `${selectedRecipient.first_name || ''} ${selectedRecipient.last_name || ''}`.trim() || 'SDRU';
                const complaints = selectedCases.complaints || [];
                const involvingMe = selectedCases.involving_me || [];
                let relation = normalizeRole(selectedRecipient.role);
                if (complaints.length > 0 && involvingMe.length === 0) {
                    relation = 'Complainant';
                } else if (involvingMe.length > 0 && complaints.length === 0) {
                    relation = 'Respondent';
                }
                person = { name: name, role: relation };
            }

            if (!person) {
                infoAvatar.textContent = '--';
                infoName.textContent = 'Select a conversation';
                infoRole.textContent = '&nbsp;';
                infoBody.innerHTML = '<div class="info-note"><i class="bi bi-person-x"></i>No details available.</div>';
                threadInfoBtn.disabled = true;
                return;
            }

            threadInfoBtn.disabled = false;
            setAvatar(infoAvatar, selectedRecipient?.avatar_url || conversation?.counterpart_avatar_url, person.name);
            infoName.textContent = person.name;
            infoRole.textContent = selectedRecipient
                ? `${normalizeRole(selectedRecipient.role)}${selectedRecipient.email ? ' · ' + selectedRecipient.email : ''}`
                : person.role;

            if (selectedIsStaff) {
                infoBody.innerHTML = '<div class="info-note"><i class="bi bi-person-badge"></i>Staff conversation — not linked to any case.</div>';
                return;
            }

            const allCases = [...(selectedCases.complaints || []), ...(selectedCases.involving_me || [])];
            if (!allCases.length) {
                infoBody.innerHTML = '<div class="info-note empty"><i class="bi bi-inbox"></i>This student has no case yet.</div>';
                return;
            }

            const caseSections = [
                { key: 'complaints', label: 'Complaints' },
                { key: 'involving_me', label: 'Case Involving Me' },
            ];

            infoBody.innerHTML = caseSections.map(section => {
                const rows = Array.isArray(selectedCases[section.key]) ? selectedCases[section.key] : [];

                if (!rows.length) {
                    return '';
                }

                const cards = rows.map(item => {
                    const coordinator = `${item.coord_first_name || ''} ${item.coord_last_name || ''}`.trim() || 'Not assigned';
                    const statusKey = String(item.status || '').toLowerCase().replace(/[^a-z0-9]+/g, '-');

                    return `
                        <div class="info-case">
                            <a class="info-case-number" href="${CASES_SHOW_URL}?id=${encodeURIComponent(item.complaint_id)}"><i class="bi bi-folder2-open"></i>${escapeHtml(item.case_number)}</a>
                            <div class="info-grid">
                                <div><em>Classification</em><strong>${escapeHtml(item.case_classification || '-')}</strong></div>
                                <div><em>Status</em><strong><span class="status" data-status="${statusKey}">${escapeHtml(item.status_label || item.status || '-')}</span></strong></div>
                                <div><em>Coordinator</em><strong>${escapeHtml(coordinator)}</strong></div>
                            </div>
                        </div>
                    `;
                }).join('');

                return `<div class="info-section"><div class="info-section-title">${escapeHtml(section.label)}<span class="info-section-count">${rows.length}</span></div>${cards}</div>`;
            }).join('');
        }

        function syncComposerState() {
            const hasConversation = Number(recipientInput.value) > 0;
            const readOnly = hasConversation && selectedReadOnly;
            const canSend = hasConversation && !readOnly && (messageInput.value.trim() !== '' || messageAttachments.files.length > 0);
            messageForm.classList.toggle('read-only', readOnly);
            const showArchivedNotice = currentUserRole.toLowerCase() === 'student' && readOnly;
            archivedChatNotice.classList.toggle('hidden', !showArchivedNotice);
            if (readOnly) {
                messageInput.value = '';
                messageAttachments.value = '';
                renderAttachmentPreview();
            }
            messageInput.disabled = !hasConversation || readOnly;
            messageAttachments.disabled = !hasConversation || readOnly;
            attachmentButton.disabled = !hasConversation || readOnly;
            sendButton.disabled = !canSend;
        }

        function formatFileSize(bytes) {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        }

        function renderAttachmentPreview() {
            const files = [...messageAttachments.files];
            attachmentPreview.classList.toggle('hidden', files.length === 0);
            attachmentPreview.textContent = files.length
                ? `${files.length} file${files.length === 1 ? '' : 's'} selected: ${files.map(file => `${file.name} (${formatFileSize(file.size)})`).join(', ')} · Up to 10 MB each`
                : '';
        }

        function renderRecipientNote() {
            recipientNote.classList.remove('recipient-error');

            if (!selectedRecipient || Number(selectedRecipient.account_id) <= 0) {
                recipientNote.textContent = selectedConversationId
                    ? 'No receiver available for this conversation.'
                    : 'Select a conversation to start messaging.';
                return;
            }

            const name = `${selectedRecipient.first_name || ''} ${selectedRecipient.last_name || ''}`.trim() || 'SDRU';
            recipientNote.textContent = `Messages in this conversation go to ${name} (${normalizeRole(selectedRecipient.role)}).`;
        }

        function renderMessages() {
            if (!selectedConversationId) {
                chatBody.innerHTML = '<div class="chat-empty"><i class="bi bi-chat-square-text"></i><strong>Select a conversation</strong><span>Choose a person from the conversation list.</span></div>';
                return;
            }

            if (!messages.length) {
                chatBody.innerHTML = '<div class="chat-empty"><i class="bi bi-chat-dots"></i><strong>No messages yet</strong><span>Start the conversation below.</span></div>';
                return;
            }

            let lastDate = '';
            const chronologicalMessages = [...messages].sort((left, right) => {
                const leftTime = parseDate(left.created_at).getTime();
                const rightTime = parseDate(right.created_at).getTime();

                if (leftTime !== rightTime) {
                    return leftTime - rightTime;
                }

                return Number(left.message_id || 0) - Number(right.message_id || 0);
            });

            chatBody.innerHTML = chronologicalMessages.map(message => {
                const dateLabel = separatorLabel(message.created_at);
                const separator = dateLabel !== lastDate ? `<div class="date-separator">${escapeHtml(dateLabel)}</div>` : '';
                lastDate = dateLabel;

                const isOutgoing = Number(message.sender_account_id) === Number(currentUserId);
                const receipt = isOutgoing
                    ? `<span class="message-receipt${Number(message.is_read) === 1 ? ' is-read' : ''}">${Number(message.is_read) === 1 ? 'Read' : 'Sent'}</span>`
                    : '';

                const attachments = (message.attachments || []).map(file => `
                    <a class="message-attachment" href="${escapeHtml(file.download_url)}" download>
                        <i class="bi bi-paperclip" aria-hidden="true"></i>
                        <span class="message-attachment-details"><strong>${escapeHtml(file.original_filename)}</strong><small>${escapeHtml(formatFileSize(Number(file.file_size) || 0))}</small></span>
                        <i class="bi bi-download message-attachment-download" aria-hidden="true"></i>
                    </a>
                `).join('');
                const textBubble = message.message
                    ? `<div class="message-bubble">${escapeHtml(message.message)}</div>`
                    : '';

                return `
                    ${separator}
                    <div class="message-row ${isOutgoing ? 'outgoing' : 'incoming'}">
                        ${isOutgoing ? '' : avatarMarkup(selectedRecipient?.avatar_url, `${message.sender_first_name || ''} ${message.sender_last_name || ''}`, 'small')}
                        <div class="bubble-wrap">
                            ${textBubble}
                            ${attachments ? `<div class="message-attachments">${attachments}</div>` : ''}
                            <div class="message-time">${escapeHtml(messageTime(message.created_at))}${receipt}</div>
                        </div>
                    </div>
                `;
            }).join('');

            requestAnimationFrame(() => { chatBody.scrollTop = chatBody.scrollHeight; });
        }

        function renderAll() {
            renderConversationList();
            renderHeader();
            renderThreadInfo();
            renderRecipientNote();
            renderMessages();
            syncComposerState();
            document.querySelectorAll('[data-time]').forEach(item => {
                item.textContent = cardTime(item.dataset.time);
            });
        }

        // ---- Mobile: one view at a time (Messages list ⇄ full-width chat). Desktop/tablet keep the split pane.
        const messengerShell = document.getElementById('messengerShell');
        const messagesContent = document.querySelector('.messages-content');
        const chatBackBtn = document.getElementById('chatBackBtn');
        const mobileQuery = window.matchMedia('(max-width: 860px)');
        const isMobile = () => mobileQuery.matches;

        function scrollToLatest() {
            requestAnimationFrame(() => { chatBody.scrollTop = chatBody.scrollHeight; });
        }

        function setChatView(open) {
            messengerShell.classList.toggle('is-chat-open', open);
            messagesContent?.classList.toggle('is-chat-open', open);
            if (open) scrollToLatest();
        }

        // Back to the list: no conversation stays selected, so a hidden thread is never polled (and marked read) in the background.
        function leaveChat() {
            setChatView(false);
            selectedConversationId = '';
            selectedRecipient = null;
            selectedCases = { complaints: [], involving_me: [] };
            selectedIsStaff = false;
            selectedReadOnly = false;
            messages = [];
            recipientInput.value = '';
            complaintId.value = 0;
            messageInput.value = '';
            messageAttachments.value = '';
            renderAttachmentPreview();
            history.replaceState(null, '', MESSAGES_INDEX_URL);
            renderAll();
        }

        chatBackBtn.addEventListener('click', () => {
            if (history.state && history.state.darisChat) {
                history.back(); // the popstate handler shows the list
            } else {
                leaveChat();
            }
        });

        window.addEventListener('popstate', event => {
            if (isMobile() && !(event.state && event.state.darisChat) && messengerShell.classList.contains('is-chat-open')) {
                leaveChat();
            }
        });

        async function openConversation(id, userOpened = false) {
            const response = await fetch(`${MESSAGES_INDEX_URL}?ajax=conversation&conversation_id=${encodeURIComponent(id)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();

            if (!data.success) {
                return;
            }

            selectedConversationId = String(id);
            selectedRecipient = data.conversation.recipient;
            selectedCases = data.conversation.caseGroups || { complaints: [], involving_me: [] };
            selectedIsStaff = Boolean(data.conversation.isStaffPeer);
            selectedReadOnly = Boolean(data.conversation.readOnly);
            messages = data.conversation.messages;
            conversations = data.conversations;
            complaintId.value = 0;
            recipientInput.value = selectedRecipient ? selectedRecipient.account_id : '';
            const threadUrl = `${MESSAGES_INDEX_URL}/t/${encodeURIComponent(selectedConversationId)}`;
            if (userOpened && isMobile() && !messengerShell.classList.contains('is-chat-open')) {
                history.pushState({ darisChat: true }, '', threadUrl); // the phone's Back button returns to the list
            } else {
                history.replaceState(history.state, '', threadUrl);
            }
            renderAll();
            if (userOpened && isMobile()) setChatView(true);
        }

        function filterConversations() {
            const term = conversationSearch.value.trim().toLowerCase();
            let visible = 0;

            document.querySelectorAll('.conversation-card').forEach(card => {
                const role = String(card.dataset.role || '').toLowerCase().replaceAll('_', '-').replaceAll(' ', '-');
                const isStudent = role === 'student';
                const isRespondent = role === 'respondent';
                const matchesType = conversationFilter === 'complainant'
                    ? isStudent
                    : conversationFilter === 'respondent'
                        ? isRespondent
                        : conversationFilter === 'staffs'
                            ? !isStudent && !isRespondent
                            : true;
                const hidden = !matchesType || (term !== '' && !card.dataset.search.includes(term));
                card.classList.toggle('hidden', hidden);
                if (!hidden) visible++;
            });

            conversationSearchEmpty.classList.toggle('hidden', visible > 0 || conversations.length === 0);
        }

        function setConversationFilter(type) {
            conversationFilter = type;
            document.querySelectorAll('.conversation-filter-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.filter === type);
            });
            filterConversations();
        }

        function closeAllMenus() {
            document.querySelectorAll('.conversation-menu:not(.hidden)').forEach(menu => menu.classList.add('hidden'));
            document.querySelectorAll('.conversation-menu-btn.open').forEach(btn => btn.classList.remove('open'));
        }

        conversationList.addEventListener('click', event => {
            const menuButton = event.target.closest('.conversation-menu-btn');

            if (menuButton) {
                const menu = conversationList.querySelector(`[data-menu-for="${menuButton.dataset.conversationId}"]`);
                const wasOpen = menu && !menu.classList.contains('hidden');
                closeAllMenus();

                if (menu && !wasOpen) {
                    menu.classList.remove('open-up');
                    menu.classList.remove('hidden');
                    menuButton.classList.add('open');
                    // Open upwards when the menu would be clipped by the bottom of the scrolling list.
                    if (menu.getBoundingClientRect().bottom > conversationList.getBoundingClientRect().bottom) {
                        menu.classList.add('open-up');
                    }
                }

                return;
            }

            const deleteOption = event.target.closest('.conversation-menu-delete');

            if (deleteOption) {
                closeAllMenus();
                openDeleteConfirm(deleteOption.dataset.conversationId, deleteOption.dataset.counterpartName);
                return;
            }

            const card = event.target.closest('.conversation-card');

            if (card) {
                openConversation(card.dataset.conversationId, true);
                return;
            }

            closeAllMenus();
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('.conversation-item')) {
                closeAllMenus();
            }

            if (!event.target.closest('#threadInfoPanel') && !event.target.closest('#threadInfoBtn')) {
                threadInfoPanel.classList.add('hidden');
                threadInfoBtn.classList.remove('open');
                threadInfoBtn.setAttribute('aria-expanded', 'false');
            }

            if (!event.target.closest('#candidatePopover') && !event.target.closest('#newConversationBtn')) {
                closeNewConversationPopover();
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeAllMenus();
                threadInfoPanel.classList.add('hidden');
                threadInfoBtn.classList.remove('open');
                threadInfoBtn.setAttribute('aria-expanded', 'false');
                closeNewConversationPopover();
                deleteModal.classList.add('hidden');
                pendingDeleteId = null;
            }
        });

        function openDeleteConfirm(threadId, counterpartName) {
            pendingDeleteId = String(threadId);
            deleteModalText.textContent = `This will permanently remove your messages with ${counterpartName} in this conversation. This action cannot be undone.`;
            deleteModal.classList.remove('hidden');
        }

        function closeDeleteConfirm() {
            deleteModal.classList.add('hidden');
            pendingDeleteId = null;
        }

        deleteCancel.addEventListener('click', closeDeleteConfirm);

        deleteModal.addEventListener('click', event => {
            if (event.target === deleteModal) {
                closeDeleteConfirm();
            }
        });

        deleteConfirm.addEventListener('click', async () => {
            if (!pendingDeleteId) {
                return;
            }

            const originalDeleteLabel = deleteConfirm.textContent;
            deleteConfirm.disabled = true;
            deleteConfirm.textContent = 'Deleting...';

            const csrfInput = messageForm.querySelector('input[name="csrf_token"]');
            const formData = new FormData();
            formData.append('counterpart_account_id', pendingDeleteId);

            if (csrfInput) {
                formData.append('csrf_token', csrfInput.value);
            }

            try {
                const response = await fetch(MESSAGES_DELETE_URL, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Unable to delete this conversation. Please try again.');
                }

                conversations = data.conversations;
                candidates = data.candidates;

                // On the mobile list no conversation is open: stay on the list instead of opening another one.
                if ((!selectedConversationId && conversations.length && isMobile())
                    || conversations.some(item => String(item.counterpart_account_id) === String(selectedConversationId))) {
                    renderAll();
                } else if (conversations.length) {
                    await openConversation(String(conversations[0].counterpart_account_id));
                } else {
                    selectedConversationId = '';
                    selectedRecipient = null;
                    selectedCases = { complaints: [], involving_me: [] };
                    selectedIsStaff = false;
                    selectedReadOnly = false;
                    messages = [];
                    recipientInput.value = '';
                    complaintId.value = 0;
                    history.replaceState(null, '', '{{ route('messages.index') }}');
                    renderAll();
                }

                closeDeleteConfirm();
            } catch (error) {
                deleteModalText.textContent = error.message || 'Unable to delete this conversation. Please try again.';
            } finally {
                deleteConfirm.disabled = false;
                deleteConfirm.textContent = originalDeleteLabel;
            }
        });

        conversationSearch.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(filterConversations, 250);
        });

        // The composer grows with its text (up to the CSS max-height), then scrolls.
        function autoGrowComposer() {
            messageInput.style.height = 'auto';
            messageInput.style.height = `${Math.min(messageInput.scrollHeight + 2, 140)}px`;
        }

        messageInput.addEventListener('input', () => { syncComposerState(); autoGrowComposer(); });
        attachmentButton.addEventListener('click', () => messageAttachments.click());
        messageAttachments.addEventListener('change', () => {
            const files = [...messageAttachments.files];
            if (files.length > 10) {
                messageAttachments.value = '';
                recipientNote.textContent = 'You can attach up to 10 files to one message.';
                recipientNote.classList.add('recipient-error');
            } else if (files.some(file => file.size > 10 * 1024 * 1024)) {
                messageAttachments.value = '';
                recipientNote.textContent = 'Each attachment must be 10 MB or smaller.';
                recipientNote.classList.add('recipient-error');
            }
            renderAttachmentPreview();
            syncComposerState();
        });
        // Mobile keyboard: keep the newest message in view above the composer.
        messageInput.addEventListener('focus', () => { if (isMobile()) setTimeout(scrollToLatest, 300); });
        window.visualViewport?.addEventListener('resize', () => {
            if (isMobile() && document.activeElement === messageInput) scrollToLatest();
        });

        messageInput.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                messageForm.requestSubmit();
            }
        });

        messageForm.addEventListener('submit', async event => {
            event.preventDefault();

            if (selectedReadOnly) {
                syncComposerState();
                return;
            }

            if (!selectedConversationId || recipientInput.value === '') {
                recipientNote.textContent = 'Please select a conversation before sending a message.';
                recipientNote.classList.add('recipient-error');
                return;
            }
            if (messageInput.value.trim() === '' && messageAttachments.files.length === 0) {
                recipientNote.textContent = 'Please enter a message before sending.';
                recipientNote.classList.add('recipient-error');
                messageInput.focus();
                return;
            }

            sendButton.disabled = true;
            sendButton.setAttribute('aria-busy', 'true');
            sendButton.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span>';
            recipientNote.classList.remove('recipient-error');
            recipientNote.textContent = 'Sending message...';

            try {
                const formData = new FormData(messageForm);

                const response = await fetch(messageForm.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });

                let data = null;

                try {
                    data = await response.json();
                } catch (parseError) {
                    recipientNote.textContent = `Could not send message (server error ${response.status}).`;
                    recipientNote.classList.add('recipient-error');
                    return;
                }

                if (data.readOnly) {
                    selectedReadOnly = true;
                    renderAll();
                    return;
                }

                if (!data.success) {
                    recipientNote.textContent = data.message || 'Could not send message.';
                    recipientNote.classList.add('recipient-error');
                    return;
                }

                recipientNote.classList.remove('recipient-error');
                messageInput.value = '';
                messageInput.style.height = '';
                messageAttachments.value = '';
                renderAttachmentPreview();
                messages = data.messages;
                conversations = data.conversations;
                renderAll();
            } catch (error) {
                recipientNote.textContent = 'Could not send message. Check your connection and try again.';
                recipientNote.classList.add('recipient-error');
            } finally {
                sendButton.removeAttribute('aria-busy');
                sendButton.innerHTML = '<i class="bi bi-send-fill"></i>';
                syncComposerState();
            }
        });

        function candidateMeta(candidate) {
            const role = normalizeRole(candidate.counterpart_role);
            const caseList = candidate.cases || [];

            if (candidate.counterpart_role === 'student' || candidate.counterpart_role === 'respondent') {
                if (!caseList.length) {
                    return `${role} | No case yet`;
                }

                return `${role} | ${caseList.map(item => item.case_number).join(', ')}`;
            }

            return role;
        }

        function renderCandidates() {
            if (!candidateList) {
                return;
            }

            if (!candidates.length) {
                candidateList.innerHTML = '<div class="candidate-empty">No available recipients.</div>';
                return;
            }

            const term = (candidateSearch?.value || '').trim().toLowerCase();

            const visible = candidates.filter(candidate => {
                if (!term) {
                    return true;
                }

                const name = `${candidate.counterpart_first_name || ''} ${candidate.counterpart_last_name || ''}`.trim().toLowerCase();
                const caseNumbers = (candidate.cases || []).map(item => item.case_number).join(' ').toLowerCase();
                const haystack = `${name} ${normalizeRole(candidate.counterpart_role)} ${caseNumbers}`.toLowerCase();

                return haystack.includes(term);
            });

            if (!visible.length) {
                candidateList.innerHTML = '<div class="candidate-empty">No recipients match your search.</div>';
                return;
            }

            candidateList.innerHTML = visible.map(candidate => {
                const name = `${candidate.counterpart_first_name || ''} ${candidate.counterpart_last_name || ''}`.trim() || 'SDRU';

                return `
                    <button class="candidate-item" type="button" data-thread-id="${String(candidate.counterpart_account_id)}">
                        ${avatarMarkup(candidate.counterpart_avatar_url, name)}
                        <span>
                            <span class="candidate-name">${escapeHtml(name)}</span>
                            <span class="candidate-meta">${escapeHtml(candidateMeta(candidate))}</span>
                        </span>
                    </button>
                `;
            }).join('');
        }

        function closeNewConversationPopover() {
            candidatePopoverOverlay?.classList.add('hidden');
            newConversationBtn?.classList.remove('open');
            newConversationBtn?.setAttribute('aria-expanded', 'false');
        }

        if (newConversationBtn) {
            newConversationBtn.addEventListener('click', () => {
                const willOpen = candidatePopoverOverlay.classList.contains('hidden');

                if (willOpen) {
                    renderCandidates();
                    candidatePopoverOverlay.classList.remove('hidden');
                    newConversationBtn.classList.add('open');
                    newConversationBtn.setAttribute('aria-expanded', 'true');
                    candidateSearch.value = '';
                    candidateSearch.focus();
                } else {
                    closeNewConversationPopover();
                }
            });
        }

        document.querySelectorAll('.conversation-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => setConversationFilter(btn.dataset.filter));
        });

        if (candidateClose) {
            candidateClose.addEventListener('click', closeNewConversationPopover);
        }

        if (candidateSearch) {
            candidateSearch.addEventListener('input', renderCandidates);
        }

        if (candidateList) {
            candidateList.addEventListener('click', async event => {
                const item = event.target.closest('.candidate-item');

                if (!item) {
                    return;
                }

                const counterpartId = item.dataset.threadId;
                const csrfInput = messageForm.querySelector('input[name="csrf_token"]');
                const formData = new FormData();
                formData.append('counterpart_account_id', counterpartId);

                if (csrfInput) {
                    formData.append('csrf_token', csrfInput.value);
                }

                const response = await fetch(MESSAGES_START_URL, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData
                });
                const data = await response.json();

                if (!data.success) {
                    return;
                }

                conversations = data.conversations;
                candidates = data.candidates;
                closeNewConversationPopover();
                await openConversation(counterpartId, true);
            });
        }

        if (threadInfoBtn) {
            threadInfoBtn.addEventListener('click', () => {
                const willOpen = threadInfoPanel.classList.contains('hidden');
                threadInfoPanel.classList.toggle('hidden', !willOpen);
                threadInfoBtn.classList.toggle('open', willOpen);
                threadInfoBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        }

        // Mobile starts on the list unless a specific conversation was linked (notification, /t/, /c/, ?conversation_id=).
        const linkedConversation = /\/messages\/(t|c)\//.test(window.location.pathname) || new URLSearchParams(window.location.search).has('conversation_id');
        if (isMobile() && selectedConversationId && !linkedConversation) {
            selectedConversationId = '';
            selectedRecipient = null;
            selectedCases = { complaints: [], involving_me: [] };
            messages = [];
            recipientInput.value = '';
        }

        renderAll();
        if (isMobile() && selectedConversationId) setChatView(true);

        if (selectedConversationId) {
            if (window.location.pathname.includes('/messages/c/')) {
                history.replaceState(null, '', `${MESSAGES_INDEX_URL}/t/${encodeURIComponent(selectedConversationId)}`);
            }
        }

        const POLL_INTERVAL = 5000;
        let lastConversationsSnapshot = JSON.stringify(conversations);
        let lastCandidatesSnapshot = JSON.stringify(candidates);
        let lastMessagesSnapshot = JSON.stringify(messages);
        let pollInFlight = false;

        async function pollUpdates() {
            if (pollInFlight || document.hidden) {
                return;
            }

            pollInFlight = true;

            try {
                const params = new URLSearchParams({ ajax: 'poll' });

                if (selectedConversationId) {
                    params.set('conversation_id', selectedConversationId);
                }

                const response = await fetch(`{{ route('messages.index') }}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await response.json();

                if (!data.success) {
                    return;
                }

                const conversationsChanged = JSON.stringify(data.conversations) !== lastConversationsSnapshot;
                const candidatesChanged = JSON.stringify(data.candidates) !== lastCandidatesSnapshot;
                let threadChanged = false;

                if (selectedConversationId && data.conversation && data.conversation.recipient) {
                    threadChanged = JSON.stringify(data.conversation.messages) !== lastMessagesSnapshot
                        || Boolean(data.conversation.readOnly) !== selectedReadOnly;
                }

                if (!conversationsChanged && !candidatesChanged && !threadChanged) {
                    return;
                }

                conversations = data.conversations;
                candidates = data.candidates;
                lastConversationsSnapshot = JSON.stringify(conversations);
                lastCandidatesSnapshot = JSON.stringify(candidates);

                if (threadChanged && selectedConversationId) {
                    await openConversation(selectedConversationId);
                    lastMessagesSnapshot = JSON.stringify(messages);
                } else {
                    renderAll();
                }
            } catch (error) {
                // Network hiccup - retry on the next tick.
            } finally {
                pollInFlight = false;
            }
        }

        setInterval(pollUpdates, POLL_INTERVAL);

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                pollUpdates();
            }
        });
    </script>
</body>

</html>
