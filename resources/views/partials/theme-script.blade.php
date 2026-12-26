{{-- In <head>: apply the saved theme before the page paints (no white flash). --}}
<meta name="currency" content="{{ config('app.currency') }}">
<script>
    (() => {
        const t = localStorage.getItem('theme') ?? 'system';
        if (t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>
