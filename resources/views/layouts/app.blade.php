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
        @include('partials.similar-check')

        <style>
            :root { --sparkline-ring: #ffffff; }
            :root.dark { --sparkline-ring: #0f172a; }

            dialog#export-dialog {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                margin: 0;
                padding: 0;
                border: none;
                border-radius: 1rem;
                box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
                max-width: 64rem;
                width: calc(100% - 2rem);
                max-height: calc(100vh - 4rem);
            }
            dialog#export-dialog::backdrop {
                background: rgba(15, 23, 42, 0.4);
                backdrop-filter: blur(2px);
            }
        </style>
    </head>
    <body class="flex min-h-screen flex-col bg-canvas font-sans text-slate-900 antialiased dark:bg-canvas-dark dark:text-slate-100">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-blue-600 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg"
        >
            {{ __('nav.skip_to_content') }}
        </a>
        @include('partials.platform-icon-sprite')
        <header class="sticky top-0 z-20 border-b border-black/5 bg-canvas/85 backdrop-blur-md dark:border-white/5 dark:bg-canvas-dark/85">
            @php
                // Members have their own dashboard (MyAccountController); every admin level's is
                // the main church dashboard.
                $dashboardRoute = auth()->check() && auth()->user()->role === null ? 'akun-saya' : 'churches.index';
            @endphp
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="flex items-center justify-between py-2">
                    <div class="flex items-center gap-2">
                        @auth
                            <button
                                id="sidebar-toggle"
                                type="button"
                                aria-label="{{ __('nav.toggle_sidebar') }}"
                                aria-expanded="true"
                                aria-controls="app-sidebar"
                                class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-black/5 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-white/5 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 lg:inline-flex"
                            >
                                <x-icon name="bars-3-bottom-left" class="h-5 w-5" />
                            </button>
                        @endauth
                        <a href="{{ route($dashboardRoute) }}" class="flex items-center gap-2.5">
                            <x-brand-mark class="h-12 w-12 text-blue-600 dark:text-[#f3ead9] sm:h-14 sm:w-14" />
                            <span class="hidden text-xl font-semibold tracking-tight sm:inline">{{ $currentBrand?->name ?? config('app.name') }}</span>
                        </a>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        @guest
                            <div class="hidden items-center gap-4 lg:flex">
                                <a href="{{ route('churches.presentation') }}" target="_blank" class="text-sm text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
                                    {{ __('nav.presentation') }}
                                </a>
                            </div>
                        @endguest

                        @include('partials.language-switch')

                        <button
                            id="theme-toggle"
                            type="button"
                            aria-label="{{ __('nav.toggle_theme') }}"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-black/5 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-white/5 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        >
                            <x-icon name="sun" class="hidden h-5 w-5 dark:block" />
                            <x-icon name="moon" class="block h-5 w-5 dark:hidden" />
                        </button>

                        <div class="hidden lg:flex lg:items-center">
                            @auth
                                <div class="relative" data-account-menu>
                                    <button
                                        type="button"
                                        data-account-menu-toggle
                                        aria-expanded="false"
                                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-black/5 dark:text-slate-200 dark:hover:bg-white/10"
                                    >
                                        <span>{{ auth()->user()->name }}</span>
                                        <x-role-badge :role="auth()->user()->role" />
                                        <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                                    </button>
                                    <div
                                        data-account-menu-panel
                                        class="absolute right-0 top-full z-30 mt-2 hidden w-64 rounded-xl border border-black/5 bg-white p-1.5 shadow-lg dark:border-white/5 dark:bg-slate-900"
                                    >
                                        <div class="mb-1 border-b border-black/5 px-3 py-3 dark:border-white/5">
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
                                            <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
                                        </div>
                                        @include('partials.account-menu-items')
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-4">
                                    <a href="{{ route('login') }}" class="text-sm text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
                                        {{ __('nav.login') }}
                                    </a>
                                    <a href="{{ route('register') }}" class="text-sm text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
                                        {{ __('nav.register') }}
                                    </a>
                                </div>
                            @endauth
                        </div>

                        <button
                            id="mobile-menu-toggle"
                            type="button"
                            aria-label="{{ __('nav.open_menu') }}"
                            aria-expanded="false"
                            aria-controls="mobile-menu"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-black/5 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-white/5 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 lg:hidden"
                        >
                            <x-icon name="bars-3" class="block h-5 w-5" data-menu-icon-open />
                            <x-icon name="x-mark" class="hidden h-5 w-5" data-menu-icon-close />
                        </button>
                    </div>
                </div>

                <div id="mobile-menu" class="hidden overflow-y-auto overscroll-contain border-t border-black/5 pb-4 lg:hidden dark:border-white/5">
                    <div class="flex flex-col gap-3 pt-4">
                        @auth
                            @include('partials.sidebar-nav')
                            <div class="mt-2 border-t border-black/5 pt-3 dark:border-white/5">
                                <div class="px-3 pb-2">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ auth()->user()->name }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
                                </div>
                                @include('partials.account-menu-items')
                            </div>
                        @else
                            <a href="{{ route('churches.presentation') }}" target="_blank" class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                                {{ __('nav.presentation') }}
                            </a>
                            <a href="{{ route('login') }}" class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                                {{ __('nav.login') }}
                            </a>
                            <a href="{{ route('register') }}" class="flex min-h-[44px] items-center rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                                {{ __('nav.register') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        <div class="mx-auto flex w-full max-w-7xl flex-1">
            @auth
                <aside
                    id="app-sidebar"
                    class="hidden w-64 shrink-0 border-r border-black/5 px-3 py-6 dark:border-white/5 lg:block"
                >
                    <div class="sticky top-24 max-h-[calc(100vh-7rem)] overflow-y-auto pr-1">
                        @include('partials.sidebar-nav')
                    </div>
                </aside>
            @endauth

            <main id="main-content" class="min-w-0 flex-1 px-4 py-8 sm:px-6 lg:px-8">
                @if (session()->has('impersonating_user_id') && auth()->check())
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold-accent/40 bg-gold-soft px-4 py-3 text-sm text-gold-text shadow-sm dark:bg-gold-soft-dark dark:text-gold-text-dark">
                        <div class="flex items-center gap-2">
                            <x-icon name="eye" class="h-4 w-4 shrink-0" />
                            <span class="font-semibold">{{ __('users.impersonating_banner', ['name' => auth()->user()->name]) }}</span>
                            <x-role-badge :role="auth()->user()->role" />
                        </div>
                        <form method="POST" action="{{ route('impersonate.stop') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700"
                            >
                                {{ __('users.impersonate_exit') }}
                            </button>
                        </form>
                    </div>
                @endif

                @if (session('status'))
                    <div class="mb-6 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-400">
                        <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-400">
                        <x-icon name="x-circle" class="h-4 w-4 shrink-0" />
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        @include('partials.footer')

        @include('partials.confirm-dialog')

        @include('partials.floating-widgets')

        <dialog id="export-dialog" class="bg-white dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4 dark:border-slate-800">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ __('nav.export_preview_title') }}</p>
                <button
                    type="button"
                    data-export-close
                    aria-label="{{ __('nav.export_preview_close') }}"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                >
                    <x-icon name="x-circle" class="h-5 w-5" />
                </button>
            </div>
            <div id="export-dialog-content" class="max-h-[70vh] overflow-y-auto p-6"></div>
        </dialog>

        {{-- bottom-40 (not bottom-4) leaves room for partials/floating-widgets' persistent
             back-to-top/Customer Service buttons, which occupy the bottom-6/bottom-24 band in
             the same corner — this card only appears temporarily during an active bulk refresh. --}}
        <div
            id="refresh-progress-widget"
            class="fixed bottom-40 right-4 z-50 hidden w-72 rounded-xl border border-slate-200 bg-white p-4 shadow-lg dark:border-slate-700 dark:bg-slate-900"
        >
            <div class="mb-2 flex items-center justify-between gap-3">
                <p data-progress-title class="text-sm font-medium text-slate-700 dark:text-slate-200"></p>
                <span data-progress-text class="shrink-0 text-xs tabular-nums text-slate-500 dark:text-slate-400">0%</span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                <div data-progress-fill class="h-full w-0 rounded-full bg-blue-600 transition-all duration-300"></div>
            </div>
        </div>

        @php
            $refreshDoneAllSuccessTemplate = __('dashboard.refresh_done_all_success', ['success' => ':success', 'total' => ':total']);
            $refreshDoneWithFailuresTemplate = __('dashboard.refresh_done_with_failures', ['success' => ':success', 'failed' => ':failed', 'total' => ':total']);
        @endphp
        <script>
            window.hopenalyticsConfig = {
                i18n: {
                    exportPreviewLoading: @json(__('nav.export_preview_loading')),
                    exportPreviewFailed: @json(__('nav.export_preview_failed')),
                    refreshInProgress: @json(__('dashboard.refresh_in_progress')),
                    refreshDone: @json(__('dashboard.refresh_done')),
                    refreshDoneAllSuccess: @json($refreshDoneAllSuccessTemplate),
                    refreshDoneWithFailures: @json($refreshDoneWithFailuresTemplate),
                    refreshFailed: @json(__('dashboard.refresh_failed')),
                },
                refreshStatusUrlTemplate: @json(route('socials.refresh-status', ['batch' => '__BATCH__'])),
                refreshActiveUrl: @json(route('socials.refresh-active')),
            };
        </script>

        @include('partials.disable-on-submit')
        @include('partials.password-toggle')
    </body>
</html>
