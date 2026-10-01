{{-- Screen-capture / print deterrents and the back/forward-cache session probe
     for authenticated pages. Set $blurShieldEnabled to true to blur the page
     while the window is inactive. --}}
@once
@php $blurShieldEnabled = false; @endphp
<style>
    .sicms-shield {
        -webkit-backdrop-filter: blur(18px);
        backdrop-filter: blur(18px);
        background: rgba(245, 247, 244, 0.45);
        display: none;
        position: fixed;
        inset: 0;
        z-index: 2147483400;
    }

    .sicms-shield span {
        color: #657164;
        font: bold 14px Verdana, sans-serif;
        left: 50%;
        position: absolute;
        top: 50%;
        transform: translate(-50%, -50%);
        white-space: nowrap;
    }

    body.sicms-shielded .sicms-shield {
        display: block;
    }

    @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
        body.sicms-shielded .sicms-shield {
            background: rgba(245, 247, 244, 0.92);
        }
    }

    @media print {
        .dashboard-shell:not(.sicms-print-allowed) {
            visibility: hidden;
        }
    }

    .sicms-guard-toast {
        background: #17201a;
        border-radius: 8px;
        bottom: 28px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        color: #fff;
        font: 13px/1.45 Verdana, sans-serif;
        left: 50%;
        max-width: min(420px, calc(100vw - 32px));
        opacity: 0;
        padding: 12px 18px;
        pointer-events: none;
        position: fixed;
        transform: translate(-50%, 12px);
        transition: opacity 0.25s ease, transform 0.25s ease;
        z-index: 2147483600;
    }

    .sicms-guard-toast.show {
        opacity: 1;
        transform: translate(-50%, 0);
    }
</style>
@if ($blurShieldEnabled)
<div class="sicms-shield" aria-hidden="true"><span>Content hidden while this window is inactive</span></div>
@endif
<script>
    window.SICMS_PROTECTION = {
        endpoint: @json(route('api.security_event')),
        sessionEndpoint: @json(route('api.session_status')),
        loginUrl: @json(route('auth.login')),
        logoutFlag: @json(\App\Helpers\Security::LOGOUT_FLAG),
        token: @json(csrf_token()),
        shield: @json($blurShieldEnabled)
    };
</script>
<script src="{{ asset('js/protection.js') }}" defer></script>
@endonce
