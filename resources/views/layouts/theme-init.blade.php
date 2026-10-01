{{-- Applies the saved theme before the first paint so a returning dark-mode
     visitor never sees a flash of the light palette. Safe to include twice. --}}
<script>
(function () {
    try {
        var stored = localStorage.getItem('sicms-theme')
            || (document.cookie.match(/(?:^|; )sicms-theme=([^;]+)/) || [])[1];
        if (stored === 'dark') {
            document.documentElement.dataset.theme = 'dark';
        }
    } catch (error) {}
})();
</script>
