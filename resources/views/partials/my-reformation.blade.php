{{--
    The signed-in participant's own reformation (ReformationParticipant::ownSummary):
    status, sessions attended and next session. Nothing about other participants.
--}}
<section class="panel" id="my-reformation">
    <h2><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Your Reformation</h2>
    <div class="info-grid">
        <div><div class="label">Status</div><div class="value">{{ $reformation['status_label'] ?? \App\Models\ReformationParticipant::statusLabel($reformation['status'] ?? '') }}</div></div>
        <div><div class="label">Included since</div><div class="value">{{ date('M d, Y', strtotime($reformation['assigned_at'])) }}</div></div>
        <div><div class="label">Sessions attended</div><div class="value">{{ (int) $reformation['sessions_attended'] }}</div></div>
        <div><div class="label">Next session</div><div class="value">{{ $reformation['next_session'] ? date('M d, Y', strtotime($reformation['next_session'])) : 'To be scheduled' }}</div></div>
        @if (!empty($reformation['completed_at']))<div><div class="label">Completed</div><div class="value">{{ date('M d, Y', strtotime($reformation['completed_at'])) }}</div></div>@endif
    </div>
    <p class="muted" style="font-size:12px;margin-top:8px">Your reformation coordinator will contact you about sessions. Details of other people's reformation are not shown.</p>
</section>
