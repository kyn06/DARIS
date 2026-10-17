<?php

/*
|--------------------------------------------------------------------------
| DARIS view helpers
|--------------------------------------------------------------------------
| Small presentation helpers used across the Blade templates (status badge
| classes, role labels, "time ago" text, form re-population). They are global
| functions so templates read naturally, e.g. {{ role_label($user['role']) }}.
*/

use App\Helpers\Security;

if (!function_exists('h')) {
    /** HTML-escape a value (same as Blade's {{ }}), for helpers that build markup. */
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('role_key')) {
    /** "Head of SDRU" / "head_of_sdru" -> "head-of-sdru". */
    function role_key($role): string
    {
        return Security::normalizeRole($role);
    }
}

if (!function_exists('layout_role_key')) {
    function layout_role_key($role): string
    {
        return role_key($role);
    }
}

if (!function_exists('layout_role_label')) {
    /** Display label for a role, e.g. coordinator -> "Discipline Coordinator". */
    function layout_role_label($role): string
    {
        $labels = [
            'sysad' => 'System Administrator (SysAd)',
            'coordinator' => 'Discipline Coordinator',
            'reformation-coordinator' => 'Reformation Coordinator',
        ];
        return $labels[role_key($role)] ?? ucwords(str_replace(['-', '_'], ' ', (string) $role));
    }
}

if (!function_exists('account_role_label')) {
    function account_role_label($role): string
    {
        return layout_role_label($role);
    }
}

if (!function_exists('normalize_role_label')) {
    /** Short role label used in chat ("Head SDRU", "Staff", "Student", ...). */
    function normalize_role_label($role): string
    {
        return \App\Models\Message::roleLabel($role);
    }
}

if (!function_exists('allowed_for_role')) {
    function allowed_for_role(array $item, $roleKey): bool
    {
        return in_array('*', $item['roles'], true) || in_array($roleKey, $item['roles'], true);
    }
}

if (!function_exists('profile_pic_url')) {
    /** URL of an account's profile picture (cache-busted), or null when none is set. */
    function profile_pic_url($account): ?string
    {
        $account = $account instanceof \Illuminate\Database\Eloquent\Model ? $account->getAttributes() : (array) $account;
        $accountId = (int) ($account['account_id'] ?? 0);
        if ($accountId <= 0 || empty($account['profile_pic'])) {
            return null;
        }

        $relative = str_replace('\\', '/', (string) $account['profile_pic']);
        $version = '0';
        if (str_starts_with($relative, 'storage/profile_pics/')) {
            $fullPath = \App\Services\FileUploadService::storagePath($relative);
            $version = is_file($fullPath) ? (string) filemtime($fullPath) : '0';
        }

        return route('settings.profile_pic', ['id' => $accountId, 'v' => $version]);
    }
}

if (!function_exists('format_time_ago')) {
    function format_time_ago($dateTime): string
    {
        $timestamp = strtotime((string) $dateTime);
        if (!$timestamp) return '';
        $diff = time() - $timestamp;
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . ' min ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
        return date('M d, Y', $timestamp);
    }
}

if (!function_exists('field_error_html')) {
    /** Inline validation message(s) for one field, from a [field => message|messages] map. */
    function field_error_html($fieldErrors, $field): string
    {
        $messages = $fieldErrors[$field] ?? [];
        if (is_array($messages)) {
            if (!$messages) return '';
            $items = array_map(fn ($m) => h($m), $messages);
            return '<div class="field-error" role="alert">' . implode('<br>', $items) . '</div>';
        }

        return $messages !== '' && $messages !== null
            ? '<div class="field-error" role="alert">' . h($messages) . '</div>'
            : '';
    }
}

if (!function_exists('selected')) {
    function selected($left, $right): string
    {
        return (string) $left === (string) $right ? 'selected' : '';
    }
}

if (!function_exists('selected_if')) {
    function selected_if($value, $option): string
    {
        return $value === $option ? 'selected' : '';
    }
}

if (!function_exists('status_class')) {
    /** "Under Investigation" -> "under-investigation" (badge CSS class). "Submitted" keeps the pending-verification style. */
    function status_class($status): string
    {
        if ((string) $status === \App\Models\CaseRecord::STATUS_SUBMITTED) return 'pending-verification';
        return strtolower(str_replace(' ', '-', (string) $status));
    }
}

if (!function_exists('case_status_label')) {
    /** Display label of a stored case status: "Submitted" is "Complaint Submitted" for the complainant, "Pending Verification" for SDRU. */
    function case_status_label($status, bool $forComplainant = false): string
    {
        return \App\Models\CaseRecord::statusLabel($status, $forComplainant);
    }
}

if (!function_exists('person_name')) {
    function person_name($first, $last): string
    {
        $name = trim(($first ?? '') . ' ' . ($last ?? ''));
        return $name !== '' ? $name : 'Unassigned';
    }
}

if (!function_exists('user_initials')) {
    function user_initials($name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? $parts[count($parts) - 1] : '';
        return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
    }
}

if (!function_exists('initials')) {
    function initials($name): string
    {
        $words = preg_split('/\s+/', trim((string) $name));
        return strtoupper(substr($words[0] ?? 'S', 0, 1)) . strtoupper(substr($words[1] ?? '', 0, 1));
    }
}

if (!function_exists('chart_payload')) {
    /** [{label,total}] rows -> {labels:[], values:[]} for the charts. */
    function chart_payload(array $rows): array
    {
        return [
            'labels' => array_map(fn ($row) => $row['label'], $rows),
            'values' => array_map(fn ($row) => (int) $row['total'], $rows),
        ];
    }
}

// ---- Query-string helpers (pagination / export links) ----------------------

if (!function_exists('page_url')) {
    function page_url($page): string
    {
        $params = request()->query();
        $params['page'] = $page;
        unset($params['export']);
        return '?' . http_build_query($params);
    }
}

if (!function_exists('with_query')) {
    function with_query(array $extra): string
    {
        $params = request()->query();
        unset($params['page'], $params['export'], $params['ajax']);
        return '?' . http_build_query(array_merge($params, $extra));
    }
}

if (!function_exists('query_with')) {
    function query_with(array $extra): string
    {
        return '?' . http_build_query(array_merge(request()->query(), $extra));
    }
}

// ---- Case management -----------------------------------------------------------

if (!function_exists('case_show_url')) {
    /** Staff case page: migrated (Legacy) cases open in the Legacy Cases module. */
    function case_show_url(array $case, bool $readOnly = false): string
    {
        if (strcasecmp((string) ($case['case_source'] ?? ''), 'Legacy') === 0) {
            $url = route('legacy_cases.show') . '?id=' . (int) $case['complaint_id'];
        } else {
            $url = route('cases.thread', ['caseId' => (int) $case['complaint_id']]);
        }

        return $readOnly ? $url . (str_contains($url, '?') ? '&' : '?') . 'readonly=1' : $url;
    }
}

if (!function_exists('case_source_label')) {
    /** "Online", "Migrated", or "Staff-Assisted · Walk-in" for case lists and badges. */
    function case_source_label(array $case): string
    {
        $source = (string) ($case['case_source'] ?? '');
        if (strcasecmp($source, 'Legacy') === 0) return 'Migrated';
        if ($source !== 'Staff-Assisted') return 'Online';

        $channel = trim((string) ($case['intake_channel'] ?? ''));
        if ($channel === 'Other' && trim((string) ($case['intake_channel_other'] ?? '')) !== '') {
            $channel = trim((string) $case['intake_channel_other']);
        }

        return $channel !== '' ? 'Staff-Assisted · ' . $channel : 'Staff-Assisted';
    }
}

if (!function_exists('source_slug')) {
    /** 'online', 'staff-assisted' or 'legacy' (source badge styling). */
    function source_slug(array $case): string
    {
        $source = strtolower(str_replace(' ', '-', (string) ($case['case_source'] ?? '')));
        return in_array($source, ['staff-assisted', 'legacy'], true) ? $source : 'online';
    }
}

if (!function_exists('legacy_people_rows')) {
    /**
     * Rows for legacy_cases/partials/person-row: [key, form values, stored row|null].
     * Posted values (a failed submit or a saved draft) win over the stored rows;
     * both keyed (respondent_name[n3]) and older list-style (respondent_name[0]) posts work.
     */
    function legacy_people_rows(string $kind, array $old, array $storedRows): array
    {
        $isWitness = $kind === 'witness';
        $storedByName = [];
        foreach ($storedRows as $row) {
            $storedByName[strtolower(trim((string) ($row['full_name'] ?? '')))] = $row;
        }

        $rows = [];
        if (isset($old[$kind . '_name']) && is_array($old[$kind . '_name'])) {
            $fields = ['type', 'type_other', 'name', 'gender', 'student_no', 'college', 'course', 'section', 'employee_no',
                'department', 'position', 'affiliation', 'contact', $isWitness ? 'statement' : 'details'];
            foreach (array_keys($old[$kind . '_name']) as $key) {
                $person = [];
                foreach ($fields as $field) {
                    $person[$field] = (string) ($old[$kind . '_' . $field][$key] ?? '');
                }
                if ($person['section'] === '' && !empty($old[$kind . '_course_year'][$key])) {
                    $person['section'] = \App\Helpers\Courses::split($old[$kind . '_course_year'][$key])['section'];
                }
                $rows[] = [(string) $key, $person, $storedByName[strtolower(trim($person['name']))] ?? null];
            }

            return $rows;
        }

        foreach (array_values($storedRows) as $index => $row) {
            $courseYear = trim((string) ($row['course_year'] ?? ''));
            $program = \App\Helpers\Courses::split($courseYear);
            if (!str_contains($courseYear, '|')) {
                // Saved without one of the parts: "3-A" (section only) or "BS Agribusiness" (course only).
                $program = \App\Helpers\Courses::isValidSection($courseYear)
                    ? ['course' => '', 'section' => $courseYear]
                    : ['course' => $courseYear, 'section' => ''];
            } elseif ($program['course'] === '') {
                $program['course'] = trim(explode('|', $courseYear)[0]);
            }
            $rows[] = ['s' . $index, [
                'type' => $row[$isWitness ? 'person_type' : 'respondent_type'] ?? '',
                'type_other' => $row[$isWitness ? 'person_type_other' : 'respondent_type_other'] ?? '',
                'name' => $row['full_name'] ?? '',
                'gender' => $row['gender'] ?? '',
                'student_no' => $row['student_no'] ?? '',
                'college' => $row['college'] ?? '',
                'course' => $program['course'],
                'section' => $program['section'],
                'employee_no' => $row['employee_no'] ?? '',
                'department' => $row['office_department'] ?? '',
                'position' => $row['position'] ?? '',
                'affiliation' => $row['affiliation'] ?? '',
                'contact' => $row['contact_info'] ?? '',
                $isWitness ? 'statement' : 'details' => $row[$isWitness ? 'statement' : 'details'] ?? '',
            ], $row];
        }

        return $rows;
    }
}

if (!function_exists('other_label')) {
    /** "Others: Alumni association" for an Other/Others choice with a specification; otherwise the choice itself. */
    function other_label($choice, $specified = null, string $empty = ''): string
    {
        return \App\Helpers\OtherOption::label($choice, $specified, $empty);
    }
}

if (!function_exists('person_display_name')) {
    /** A respondent/witness name, or "Unidentified respondent/witness" for an unknown person. */
    function person_display_name(array $person, string $kind = 'respondent'): string
    {
        $name = trim((string) ($person['full_name'] ?? ''));
        if ($name !== '') return $name;

        return ($person['identity_status'] ?? '') === 'unknown' || $name === ''
            ? 'Unidentified ' . ($kind === 'witness' ? 'witness' : 'respondent')
            : $name;
    }
}

if (!function_exists('respondents_label')) {
    /** One respondent: full name; several: their surnames. */
    function respondents_label(array $case): string
    {
        $names = array_values(array_filter(
            array_map('trim', explode(',', (string) ($case['respondent_names'] ?? ''))),
            fn ($name) => $name !== ''
        ));
        if (count($names) === 0) return 'Not provided';
        if (count($names) === 1) return $names[0];

        $surnames = array_map(function ($fullName) {
            if (str_starts_with($fullName, 'Unidentified ')) return 'Unidentified';
            $parts = preg_split('/\s+/', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);
            return $parts ? end($parts) : trim($fullName);
        }, $names);

        return implode(', ', $surnames);
    }
}

if (!function_exists('case_display_date')) {
    function case_display_date(array $case): string
    {
        $value = trim((string) ($case['effective_date'] ?? ''));
        if ($value === '') $value = trim((string) ($case['submitted_at'] ?? ''));
        $timestamp = $value === '' ? false : strtotime($value);
        if ($timestamp === false) return '—';
        return date(strpos($value, ':') === false ? 'M d, Y' : 'M d, Y h:i A', $timestamp);
    }
}

if (!function_exists('timeline_title')) {
    function timeline_title($action): string
    {
        return [
            'Resolved Case' => 'Resolved',
            'Rejected Complaint' => 'Rejected',
            'Escalated Case' => 'Escalated',
            'Archived Case' => 'Archived',
            'Unarchived Case' => 'Unarchived',
        ][$action] ?? (string) $action;
    }
}

if (!function_exists('timeline_date_range')) {
    function timeline_date_range($newest, $oldest = null): string
    {
        $newestTimestamp = strtotime((string) $newest);
        $oldestTimestamp = strtotime((string) ($oldest ?: $newest));
        if ($newestTimestamp === false || $oldestTimestamp === false) return '';

        if (date('Y-m-d', $newestTimestamp) === date('Y-m-d', $oldestTimestamp)) {
            if ($newestTimestamp === $oldestTimestamp) return date('M d, Y · h:i A', $newestTimestamp);
            return date('M d, Y · h:i', $oldestTimestamp) . '–' . date('h:i A', $newestTimestamp);
        }

        return date('M d, Y · h:i A', $oldestTimestamp) . '–' . date('M d, Y · h:i A', $newestTimestamp);
    }
}

if (!function_exists('timeline_person')) {
    function timeline_person(array $item): string
    {
        return person_name($item['actor_first_name'] ?? '', $item['actor_last_name'] ?? '');
    }
}

// ---- Complainant portal ----------------------------------------------------------

if (!function_exists('progress_steps')) {
    function progress_steps($status): array
    {
        if (in_array($status, ['Submitted', 'Verified'], true)) return ['Submitted', 'Verified', 'Under Investigation', 'Resolved'];
        if (in_array($status, ['For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed'], true)) return ['Under Investigation', 'Resolved', $status];
        if ($status === 'Returned for Revision') return ['Under Investigation', 'Returned for Revision'];
        if ($status === 'Rejected') return ['Under Investigation', 'Rejected'];
        if ($status === 'Escalated') return ['Under Investigation', 'Escalated'];
        return ['Under Investigation', 'Resolved'];
    }
}

if (!function_exists('stage_done')) {
    function stage_done($status, $stage): bool
    {
        if ($status === 'Submitted') return $stage === 'Submitted';
        if ($status === 'Verified') return in_array($stage, ['Submitted', 'Verified'], true);
        if (in_array($status, ['For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed'], true)) {
            if ($stage === 'Reformation in Progress' || $stage === 'Awaiting Reformation Approval') return true;
            if ($stage === 'Reformation Completed') return $status === 'Reformation Completed';
            return in_array($stage, ['Under Investigation', 'Resolved'], true);
        }
        $order = ['Under Investigation' => 0, 'Resolved' => 1, 'Archived' => 2];
        if (in_array($status, ['Returned for Revision', 'Rejected', 'Escalated'], true)) return $stage === 'Under Investigation' || $stage === $status;
        return isset($order[$stage], $order[$status]) && $order[$stage] <= $order[$status];
    }
}

if (!function_exists('type_visible')) {
    /** Whether a person-type-specific field applies, e.g. type_visible('Student,Employee', $type). */
    function type_visible($types, $current): bool
    {
        return in_array($current, array_map('trim', explode(',', (string) $types)), true);
    }
}

if (!function_exists('type_field_hidden')) {
    function type_field_hidden($types, $current): string
    {
        return type_visible($types, $current) ? '' : 'hidden';
    }
}

if (!function_exists('type_field_disabled')) {
    function type_field_disabled($types, $current): string
    {
        return type_visible($types, $current) ? '' : 'disabled';
    }
}

if (!function_exists('type_hidden')) {
    function type_hidden($types, $current): string
    {
        return type_field_hidden($types, $current);
    }
}

if (!function_exists('type_disabled')) {
    function type_disabled($types, $current): string
    {
        return type_field_disabled($types, $current);
    }
}

if (!function_exists('old_value')) {
    /** Escaped value from a re-population array (for value="..." attributes). */
    function old_value($old, $key, $default = ''): string
    {
        return htmlspecialchars((string) ($old[$key] ?? $default));
    }
}

if (!function_exists('old_array_value')) {
    function old_array_value($old, $key, $index): string
    {
        return htmlspecialchars((string) ($old[$key][$index] ?? ''));
    }
}

if (!function_exists('ov')) {
    /** Raw value from a re-population array. */
    function ov($old, $key, $default = '')
    {
        return $old[$key] ?? $default;
    }
}

if (!function_exists('val')) {
    /** Escaped value: re-populated input first, then the stored case value. */
    function val($case, $old, $key): string
    {
        return htmlspecialchars((string) ($old[$key] ?? ($case[$key] ?? '')));
    }
}

if (!function_exists('editable')) {
    function editable($field, $allowed): bool
    {
        return in_array($field, $allowed, true);
    }
}

if (!function_exists('field_class')) {
    function field_class($field, $allowed): string
    {
        return editable($field, $allowed) ? 'needs-revision' : '';
    }
}

// ---- Messages / notifications / reports / settings --------------------------------

if (!function_exists('conversation_person')) {
    function conversation_person(array $conversation): array
    {
        $name = trim(($conversation['counterpart_first_name'] ?? '') . ' ' . ($conversation['counterpart_last_name'] ?? ''));
        return [
            'name' => $name !== '' ? $name : 'SDRU',
            'role' => normalize_role_label($conversation['counterpart_role'] ?? ''),
        ];
    }
}

if (!function_exists('preview_text')) {
    function preview_text($text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $text));
        if ($text === '') return 'No messages yet.';
        return strlen($text) > 40 ? substr($text, 0, 37) . '...' : $text;
    }
}

if (!function_exists('notification_group')) {
    function notification_group($date): string
    {
        $day = date('Y-m-d', strtotime($date));
        if ($day === date('Y-m-d')) return 'Today';
        if ($day === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday';
        return date('F Y', strtotime($date));
    }
}

if (!function_exists('notification_icon')) {
    function notification_icon($type): string
    {
        $type = strtolower((string) $type);
        if (str_contains($type, 'message')) return 'bi-chat-dots';
        if (str_contains($type, 'hearing')) return 'bi-calendar-event';
        if (str_contains($type, 'resolved') || str_contains($type, 'verified')) return 'bi-check2-circle';
        if (str_contains($type, 'revision') || str_contains($type, 'returned')) return 'bi-pencil-square';
        if (str_contains($type, 'assigned')) return 'bi-person-check';
        if (str_contains($type, 'complaint') || str_contains($type, 'case')) return 'bi-folder2-open';
        return 'bi-bell';
    }
}

if (!function_exists('time_ago')) {
    function time_ago($date): string
    {
        $timestamp = strtotime($date);
        $difference = time() - $timestamp;
        if ($difference < 60) return 'Just now';
        if ($difference < 3600) return floor($difference / 60) . ' min ago';
        if ($difference < 86400) return floor($difference / 3600) . ' hr ago';
        return date('M d, Y · h:i A', $timestamp);
    }
}

if (!function_exists('applied_filter_labels')) {
    function applied_filter_labels(array $filters, array $options): array
    {
        $labels = [];
        foreach (['date_from' => 'Date From', 'date_to' => 'Date To', 'year' => 'Year', 'status' => 'Status', 'classification' => 'Classification', 'college' => 'College'] as $key => $label) {
            if (($filters[$key] ?? '') !== '') $labels[] = $label . ': ' . $filters[$key];
        }
        if (!empty($filters['case_source'])) $labels[] = 'Case Source: ' . $filters['case_source'];
        if (!empty($filters['month'])) $labels[] = 'Month: ' . date('F', mktime(0, 0, 0, (int) $filters['month'], 1));
        if (!empty($filters['coordinator'])) {
            $name = 'Account #' . (int) $filters['coordinator'];
            foreach ($options['coordinators'] as $coordinator) {
                if ((int) $coordinator['account_id'] === (int) $filters['coordinator']) $name = trim($coordinator['first_name'] . ' ' . $coordinator['last_name']);
            }
            $labels[] = 'Coordinator: ' . $name;
        }
        return $labels;
    }
}

if (!function_exists('session_location')) {
    function session_location($ipAddress): string
    {
        $ipAddress = trim((string) $ipAddress);
        return in_array($ipAddress, ['', '::1', '127.0.0.1'], true) ? 'Localhost (this computer)' : $ipAddress;
    }
}

if (!function_exists('case_payload')) {
    /** Row shape used by the "Track My Cases" live filter. */
    function case_payload(array $case): array
    {
        return [
            'id' => (int) $case['complaint_id'],
            'case_number' => $case['case_number'],
            'complainant_type' => $case['complainant_type'] ?? 'Student',
            'classification' => $case['case_classification'],
            'submitted' => date('M d, Y', strtotime($case['submitted_at'])),
            'updated' => date('M d, Y h:i A', strtotime($case['updated_at'])),
            'status' => $case['status'],
            'status_label' => case_status_label($case['status'], true),
            'status_class' => status_class($case['status']),
            // Official SDRU remarks for a returned / rejected case (never internal notes).
            'sdru_remarks' => in_array($case['status'] ?? '', ['Returned for Revision', 'Rejected'], true)
                ? (string) (\App\Models\CaseRecord::latestDecision($case)['remarks'] ?? '') : '',
        ];
    }
}

if (!function_exists('summary_payload')) {
    function summary_payload(array $cases): array
    {
        $summary = ['total' => count($cases), 'submitted' => 0, 'verified' => 0, 'under_investigation' => 0, 'returned_for_revision' => 0, 'resolved' => 0];
        foreach ($cases as $case) {
            $key = strtolower(str_replace(' ', '_', $case['status']));
            if (isset($summary[$key])) $summary[$key]++;
        }
        return $summary;
    }
}
