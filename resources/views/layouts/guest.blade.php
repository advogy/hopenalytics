<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <script>
            (function () {
                // Light is the default for everyone until they explicitly switch — no falling
                // back to the OS/browser's prefers-color-scheme like before.
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', config('app.name'))</title>

        <link rel="icon" type="image/svg+xml" href="{{ $currentBrand?->logoUrl() ?: asset('images/hopenalytics-mark.svg') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Encode+Sans:wght@400;500;600;700&family=Mulish:wght@600;700;800&family=Source+Code+Pro:wght@400;500;600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @include('partials.searchable-select')
    </head>
    <body class="flex min-h-screen flex-col items-center justify-center bg-canvas px-4 py-8 font-sans text-slate-900 antialiased dark:bg-canvas-dark dark:text-slate-100">
        @include('partials.platform-icon-sprite')
        @php $wide = $wide ?? false; @endphp
        <div class="w-full {{ $wide ? 'max-w-4xl' : 'max-w-sm' }}">
            <a href="{{ route('login') }}" class="mb-8 flex items-center justify-center gap-3 whitespace-nowrap">
                <x-brand-mark class="h-16 w-16 text-blue-600 dark:text-[#f3ead9]" />
                <span class="text-3xl font-semibold tracking-tight">{{ $currentBrand?->name ?? config('app.name') }}</span>
            </a>

            @if (session('status'))
                <div class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-400">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-400">
                    {{ session('error') }}
                </div>
            @endif

            @if ($wide)
                <div class="relative">
                    <div class="absolute right-0 top-0">@include('partials.language-switch')</div>
                    @yield('content')
                </div>
            @else
                <div class="relative rounded-2xl border border-black/5 bg-white p-6 shadow-sm dark:border-white/5 dark:bg-slate-900">
                    <div class="absolute right-4 top-4">@include('partials.language-switch')</div>
                    @yield('content')
                </div>
            @endif

            @include('partials.footer', ['stacked' => true])
        </div>

        @include('partials.confirm-dialog')
        @include('partials.disable-on-submit')
        @include('partials.password-toggle')
        @include('partials.floating-widgets')
    </body>
</html>
