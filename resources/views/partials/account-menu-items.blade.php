{{--
    Identity & account-only menu under the user's name (desktop dropdown and bottom of mobile drawer).
    Workspace, management, and system navigation now live in the role-aware sidebar (partials/sidebar-nav).
--}}
<a href="{{ route('profile.edit') }}" class="flex min-h-[44px] items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
    <span class="flex items-center gap-2">
        <x-icon name="user" class="h-4 w-4 shrink-0 text-slate-400" />
        {{ __('nav.my_profile') }}
    </span>
    <x-role-badge :role="auth()->user()->role" />
</a>

<div class="my-1 border-t border-black/5 dark:border-white/5"></div>
<a href="{{ route('about') }}" class="flex min-h-[44px] items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
    <x-icon name="information-circle" class="h-4 w-4 shrink-0 text-slate-400" />
    {{ __('nav.about') }}
</a>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="flex min-h-[44px] w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
        <x-icon name="arrow-right-on-rectangle" class="h-4 w-4 shrink-0 text-slate-400" />
        {{ __('nav.logout') }}
    </button>
</form>
