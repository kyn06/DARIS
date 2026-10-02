{{--
    Recorded evidence links (complaint_evidence_links rows) on a case page.
    Only http(s) links are ever stored (App\Helpers\EvidenceLinks), and they
    open in a new tab without passing this page to the linked site.

    links  rows with url, host, added_at
--}}
@props(['links' => []])
@once
    <link rel="stylesheet" href="{{ asset('css/evidence-field.css') }}?v=2">
@endonce
@foreach ($links as $link)
    <div {{ $attributes->merge(['class' => 'evidence-link-item']) }}>
        <i class="bi bi-link-45deg" aria-hidden="true"></i>
        <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $link['url'] }}</a>
        @if (!empty($link['host']))<span class="evidence-link-host">{{ $link['host'] }}</span>@endif
        {{ $slot }}
    </div>
@endforeach
