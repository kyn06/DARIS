@php
    $detailsUrl = $detailsUrl ?? case_show_url($case);
    $actions = $case['list_actions'] ?? [];
    $showPendingApprovalNotice = !empty($case['pending_approval_notice']);
    $showCoordinatorActionMenu = !empty($case['coordinator_action_menu']);
    $showReformationActionMenu = !empty($case['reformation_action_menu']);
    $showStaffActionMenu = !empty($case['staff_action_menu']);
    $groupedActions = [];
    foreach ($actions as $action) {
        $group = $action['group'] ?? 'Case Processing';
        $groupedActions[$group][] = $action;
    }
@endphp
<div class="case-row-actions">
    <div class="row-actions-menu">
        <button class="btn case-actions-trigger" type="button" aria-label="Open actions for {{ $case['case_number'] ?? 'case' }}" aria-haspopup="menu" aria-expanded="false"
            @if ($showCoordinatorActionMenu || $showReformationActionMenu || $showStaffActionMenu)
                data-case-action-source="{{ route('cases.show') }}?id={{ (int) ($case['complaint_id'] ?? 0) }}"
            @endif
            @if ($showCoordinatorActionMenu)
                data-coordinator-allowed-actions="{{ implode(',', $case['coordinator_allowed_actions'] ?? []) }}"
            @endif>
            <span>Actions</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="case-actions-menu" role="menu" aria-label="Case actions"
            @if ($showCoordinatorActionMenu) data-original-case-actions @endif
            @if ($showReformationActionMenu) data-reformation-action-menu data-reformation-case-status="{{ $case['status'] ?? '' }}" @endif
            @if ($showStaffActionMenu) data-staff-action-menu @endif
            @if ($showStaffActionMenu) data-staff-case-status="{{ $case['status'] ?? '' }}" @endif>
            <a href="{{ $detailsUrl }}" role="menuitem" aria-label="View details for {{ $case['case_number'] ?? 'case' }}">
                <i class="bi bi-eye" aria-hidden="true"></i>
                <span class="case-actions-item-content"><span class="case-actions-item-label">View Details</span></span>
            </a>
                @if ($showPendingApprovalNotice)
                    <p class="case-actions-lock-notice" role="status">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <span><strong>Pending Head Approval</strong><small>Editing is temporarily disabled.</small></span>
                    </p>
                @elseif ($showCoordinatorActionMenu)
                    <p class="case-actions-loading" role="status">Open Actions to load available case actions.</p>
                @elseif ($showStaffActionMenu)
                    <p class="case-actions-loading" role="status">Open Actions to load available staff actions.</p>
                @else
                    @if ($showReformationActionMenu)
                        <p class="case-actions-loading" role="status">Open Actions to load available reformation actions.</p>
                    @endif
                    @foreach ($groupedActions as $group => $groupActions)
                        <div class="case-actions-group" role="group" aria-label="{{ $group }}">
                            @if (count($groupedActions) > 1)
                                <div class="case-actions-group-title">{{ $group }}</div>
                            @endif
                            @foreach ($groupActions as $action)
                                @if (!empty($action['case_action']))
                                <button type="button" role="menuitem" class="case-actions-menu-item @if ($action['case_action'] === 'reject') is-danger @endif"
                                    @if (!empty($action['table_action']))
                                        data-coordinator-case-action="{{ $action['case_action'] }}"
                                    @else
                                        data-head-case-action="{{ $action['case_action'] }}"
                                    @endif
                                    data-head-case-modal="{{ $action['modal'] ?? '' }}"
                                    data-case-id="{{ (int) ($case['complaint_id'] ?? 0) }}"
                                    data-case-number="{{ $case['case_number'] ?? 'case' }}"
                                    @if (!empty($action['respondents']))
                                        data-case-respondents="{{ json_encode($action['respondents'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                    @endif
                                    @if (!empty($action['reformation_candidates']))
                                        data-reformation-candidates="{{ json_encode($action['reformation_candidates'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                                    @endif>
                                    <i class="bi {{ $action['icon'] }}" aria-hidden="true"></i>
                                    <span class="case-actions-item-content">
                                        <span class="case-actions-item-label">{{ $action['label'] }}</span>
                                        @if (!empty($action['description']))
                                            <small>{{ $action['description'] }}</small>
                                        @endif
                                    </span>
                                </button>
                                @else
                                <a href="{{ $action['url'] }}" role="menuitem" @if (!empty($action['recommended'])) class="is-recommended" @endif
                                    @if (!empty($action['reformation_workspace']) && !$showReformationActionMenu) data-reformation-workspace @endif>
                                    <i class="bi {{ $action['icon'] }}" aria-hidden="true"></i>
                                    <span class="case-actions-item-content">
                                        <span class="case-actions-item-label">{{ $action['label'] }}</span>
                                        @if ($group !== 'Reformation Management' && !empty($action['description']))
                                            <small>{{ $action['description'] }}</small>
                                        @endif
                                    </span>
                                    @if (!empty($action['recommended']))
                                        <span class="case-actions-recommended">Next</span>
                                    @endif
                                </a>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                @endif
        </div>
    </div>
</div>
