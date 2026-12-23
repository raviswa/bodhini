{{-- Apply the school's theme before paint to prevent a flash of the other theme.
    Keep the theme rules aligned with setTheme() in resources/js/app.js. --}}
@props(['lookup' => true])
@php
    $schoolAppearance = school_appearance((bool) $lookup)->value;
@endphp
<script>
    (function () {
        var theme = @json($schoolAppearance);
        var isDark = theme !== 'light';

        document.documentElement.dataset.schoolTheme = isDark ? 'dark' : 'light';
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    })();
</script>
