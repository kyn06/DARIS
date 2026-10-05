{{--
    One-time Terms of Service / Privacy Notice acknowledgment, shown on the login page after a
    successful sign-in (any role, email/password or Google) until the current version is accepted.
    Both documents are read here (the same text as /terms and /privacy); the checkbox unlocks once
    the reading area has been scrolled to the end. It cannot be dismissed: the only ways out are
    "Continue to DARIS" or "Log out".
--}}
<style>
    .terms-modal-backdrop {
        align-items: center;
        background: rgba(6, 22, 11, .55);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        display: flex;
        inset: 0;
        justify-content: center;
        padding: 24px 16px;
        position: fixed;
        z-index: 2000;
    }

    /* Nothing else competes with the acknowledgment; the cookie notice shows again on the next page. */
    .sdruchat-launcher,
    .sdruchat-panel,
    #cookieConsent {
        display: none !important;
    }

    .terms-modal {
        background: #fff;
        border: 1px solid #dce7d9;
        border-radius: 16px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, .3);
        color: var(--text, #172017);
        display: flex;
        flex-direction: column;
        max-height: min(760px, calc(100vh - 48px));
        max-height: min(760px, calc(100dvh - 48px));
        max-width: 640px;
        overflow: hidden;
        width: 100%;
    }

    .terms-modal-header {
        align-items: flex-start;
        display: flex;
        gap: 14px;
        padding: 24px 28px 16px;
    }

    .terms-modal-icon {
        align-items: center;
        background: var(--green-100, #eaf7e8);
        border-radius: 12px;
        color: var(--green-600, #1A9D00);
        display: inline-flex;
        flex: 0 0 auto;
        font-size: 20px;
        height: 42px;
        justify-content: center;
        width: 42px;
    }

    .terms-modal h2#termsModalTitle {
        font-size: 20px;
        font-weight: 700;
        line-height: 1.3;
        margin: 0 0 4px;
    }

    .terms-modal-lead {
        color: var(--text-secondary, #4a5a48);
        font-size: 13px;
        line-height: 1.55;
        margin: 0;
    }

    /* Scrollable reading area holding both documents. */
    .terms-modal-reader {
        border-bottom: 1px solid var(--line, #cbdfc8);
        border-top: 1px solid var(--line, #cbdfc8);
        flex: 1 1 auto;
        min-height: 160px;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 20px 28px 8px;
        scrollbar-color: #9fbf9a transparent;
        scrollbar-width: thin;
    }

    .terms-modal-reader::-webkit-scrollbar {
        width: 10px;
    }

    .terms-modal-reader::-webkit-scrollbar-thumb {
        background: #9fbf9a;
        border: 3px solid transparent;
        border-radius: 999px;
        background-clip: padding-box;
    }

    /* Focused on open so arrow keys / Page Down scroll the documents; kept subtle. */
    .terms-modal-reader:focus {
        outline: none;
    }

    .terms-modal-reader:focus-visible {
        box-shadow: inset 0 0 0 2px rgba(26, 157, 0, .25);
    }

    .terms-modal-doc + .terms-modal-doc {
        border-top: 1px dashed var(--line, #cbdfc8);
        margin-top: 22px;
        padding-top: 22px;
    }

    .terms-modal-doc-title {
        align-items: center;
        color: var(--text, #172017);
        display: flex;
        font-size: 16px;
        font-weight: 700;
        gap: 8px;
        margin: 0 0 2px;
    }

    .terms-modal-doc-title .bi {
        color: var(--green-600, #1A9D00);
        font-size: 16px;
    }

    .terms-modal-reader .legal-updated {
        color: var(--muted, #5f6f5c);
        font-size: 12px;
        margin: 0 0 12px;
    }

    .terms-modal-reader h2 {
        color: var(--text, #172017);
        font-size: 13.5px;
        font-weight: 700;
        margin: 16px 0 6px;
    }

    .terms-modal-reader p,
    .terms-modal-reader li {
        color: var(--text-secondary, #4a5a48);
        font-size: 13px;
        line-height: 1.7;
    }

    .terms-modal-reader p {
        margin: 0 0 8px;
    }

    .terms-modal-reader ul {
        margin: 0 0 8px;
        padding-left: 20px;
    }

    .terms-modal-reader li {
        margin-bottom: 3px;
    }

    .terms-modal-reader a {
        color: #13741f;
        font-weight: 600;
    }

    .terms-modal-end {
        color: var(--muted, #5f6f5c);
        font-size: 12px;
        margin: 18px 0 12px;
        text-align: center;
    }

    /* Sticky acknowledgment area. */
    .terms-modal-footer {
        background: inherit;
        flex: 0 0 auto;
        padding: 14px 28px 18px;
    }

    .terms-modal-progress {
        align-items: center;
        color: var(--muted, #5f6f5c);
        display: flex;
        font-size: 12px;
        gap: 6px;
        margin: 0 0 10px;
    }

    .terms-modal-progress.is-done {
        color: var(--green-600, #1A9D00);
    }

    .terms-modal-agree {
        align-items: flex-start;
        background: var(--surface, #f4faf3);
        border: 1px solid var(--line, #cbdfc8);
        border-radius: 10px;
        cursor: pointer;
        display: flex;
        font-size: 13px;
        gap: 10px;
        line-height: 1.5;
        margin: 0 0 12px;
        padding: 11px 14px;
        transition: opacity .15s;
    }

    .terms-modal-agree.is-locked {
        cursor: not-allowed;
        opacity: .55;
    }

    .terms-modal-agree input {
        accent-color: var(--green-600, #1A9D00);
        cursor: inherit;
        flex: 0 0 auto;
        height: 18px;
        margin: 1px 0 0;
        width: 18px;
    }

    .terms-modal-agree input:focus-visible {
        outline: 2px solid var(--green-600, #1A9D00);
        outline-offset: 2px;
    }

    .terms-modal-error {
        color: var(--danger, #b42318);
        font-size: 12.5px;
        margin: -4px 0 10px;
    }

    .terms-modal-continue {
        align-items: center;
        background: var(--green-600, #1A9D00);
        border: 0;
        border-radius: 8px;
        box-shadow: 0 10px 22px rgba(26, 157, 0, .2);
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        font-family: inherit;
        font-size: 15px;
        font-weight: 600;
        gap: 8px;
        height: 46px;
        justify-content: center;
        transition: opacity .15s;
        width: 100%;
    }

    .terms-modal-continue:hover:not(:disabled) {
        opacity: .9;
    }

    .terms-modal-continue:focus-visible {
        outline: 3px solid rgba(26, 157, 0, .35);
        outline-offset: 2px;
    }

    .terms-modal-continue:disabled {
        box-shadow: none;
        cursor: not-allowed;
        opacity: .5;
    }

    .terms-modal-signout {
        color: var(--muted, #5f6f5c);
        font-size: 12px;
        margin: 12px 0 0;
        text-align: center;
    }

    .terms-modal-signout a {
        color: inherit;
        font-weight: 600;
    }

    html[data-theme="dark"] .terms-modal {
        background: var(--surface);
        border-color: var(--line);
        box-shadow: 0 24px 60px rgba(0, 0, 0, .55);
    }

    html[data-theme="dark"] .terms-modal-agree {
        background: var(--surface-soft);
    }

    html[data-theme="dark"] .terms-modal-reader {
        scrollbar-color: #4f6b58 transparent;
    }

    html[data-theme="dark"] .terms-modal-reader::-webkit-scrollbar-thumb {
        background: #4f6b58;
        background-clip: padding-box;
    }

    html[data-theme="dark"] .terms-modal-reader a {
        color: #8ee09b;
    }

    @media (max-width: 480px) {
        .terms-modal-backdrop {
            padding: 12px;
        }

        .terms-modal {
            max-height: calc(100vh - 24px);
            max-height: calc(100dvh - 24px);
        }

        .terms-modal-header {
            padding: 18px 18px 12px;
        }

        .terms-modal-icon {
            display: none;
        }

        .terms-modal-reader {
            padding: 16px 18px 6px;
        }

        .terms-modal-footer {
            padding: 12px 18px 14px;
        }
    }
</style>

<div class="terms-modal-backdrop">
    <div class="terms-modal" role="dialog" aria-modal="true" aria-labelledby="termsModalTitle" aria-describedby="termsModalLead">
        <div class="terms-modal-header">
            <span class="terms-modal-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
            <div>
                <h2 id="termsModalTitle">Terms &amp; Privacy</h2>
                <p class="terms-modal-lead" id="termsModalLead">
                    Hi {{ $user['first_name'] ?? '' }}, please read the Terms of Service and Privacy Notice below before continuing.
                    This is asked once, and again only when these documents are updated.
                </p>
            </div>
        </div>

        <div class="terms-modal-reader" id="termsReader" tabindex="0" role="region" aria-label="Terms of Service and Privacy Notice">
            <section class="terms-modal-doc" aria-labelledby="termsDocTitle">
                <h3 class="terms-modal-doc-title" id="termsDocTitle"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Terms of Service</h3>
                @include('auth.partials.terms-content')
            </section>
            <section class="terms-modal-doc" aria-labelledby="privacyDocTitle">
                <h3 class="terms-modal-doc-title" id="privacyDocTitle"><i class="bi bi-lock" aria-hidden="true"></i> Privacy Notice</h3>
                @include('auth.partials.privacy-content')
            </section>
            <p class="terms-modal-end">End of the Terms of Service and Privacy Notice.</p>
        </div>

        <form class="terms-modal-footer" method="POST" action="{{ route('terms.acknowledge') }}">
            @darisCsrf
            <p class="terms-modal-progress" id="termsProgress" aria-live="polite">
                <i class="bi bi-arrow-down-circle" aria-hidden="true"></i>
                <span>Scroll to the end of both documents to continue.</span>
            </p>
            <label class="terms-modal-agree" id="termsAgreeLabel" for="termsAgreement">
                <input type="checkbox" id="termsAgreement" name="terms_agreement" value="1" required
                    @if ($errorMessage) aria-invalid="true" aria-describedby="termsAgreementError" @endif>
                <span>I have read and agree to the Terms of Service and acknowledge the Privacy Notice.</span>
            </label>
            @if ($errorMessage)
                <p class="terms-modal-error" id="termsAgreementError" role="alert">{{ $errorMessage }}</p>
            @endif

            <button type="submit" class="terms-modal-continue" id="termsContinue" disabled>
                Continue to DARIS <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>

            <p class="terms-modal-signout">Not you, or not ready? <a href="{{ route('auth.logout') }}">Log out</a></p>
        </form>
    </div>
</div>

<script>
    (() => {
        const reader = document.getElementById('termsReader');
        const agree = document.getElementById('termsAgreement');
        const agreeLabel = document.getElementById('termsAgreeLabel');
        const progress = document.getElementById('termsProgress');
        const button = document.getElementById('termsContinue');
        let reachedEnd = false;

        // Links inside the documents open in a new tab so this acknowledgment stays open.
        reader.querySelectorAll('a[href]').forEach(link => { link.target = '_blank'; link.rel = 'noopener noreferrer'; });

        const sync = () => {
            agree.disabled = !reachedEnd;
            if (!reachedEnd) agree.checked = false;
            agreeLabel.classList.toggle('is-locked', !reachedEnd);
            button.disabled = !(reachedEnd && agree.checked);
        };

        const checkEnd = () => {
            if (reachedEnd) return;
            // Also unlocks when everything already fits (very tall screens).
            if (reader.scrollTop + reader.clientHeight >= reader.scrollHeight - 8) {
                reachedEnd = true;
                progress.classList.add('is-done');
                progress.innerHTML = '<i class="bi bi-check-circle" aria-hidden="true"></i><span>You have reached the end. You can now acknowledge below.</span>';
                sync();
            }
        };

        reader.addEventListener('scroll', checkEnd, { passive: true });
        window.addEventListener('resize', checkEnd);
        agree.addEventListener('change', sync);
        // Back/forward restores can bring back a checked box without a change event.
        window.addEventListener('pageshow', sync);
        sync();
        checkEnd();
        reader.focus({ preventScroll: true });
    })();
</script>
