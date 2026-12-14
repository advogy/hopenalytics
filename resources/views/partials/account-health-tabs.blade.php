{{--
    Shared tab bar linking the four Account Health views together without altering their
    existing routes or permissions (needs-attention/auto/manual use view-analytics; no-socials
    uses manage-people).
--}}
<x-tab-bar>
    <x-tab-link :href="route('churches.needs-attention')" :active="request()->routeIs('churches.needs-attention')">
        {{ __('needs_attention.title') }}
    </x-tab-link>
    <x-tab-link :href="route('churches.auto-fetch-accounts')" :active="request()->routeIs('churches.auto-fetch-accounts')">
        {{ __('auto_fetch_accounts.title') }}
    </x-tab-link>
    <x-tab-link :href="route('churches.manual-accounts')" :active="request()->routeIs('churches.manual-accounts')">
        {{ __('manual_accounts.title') }}
    </x-tab-link>
    @can('manage-people')
        <x-tab-link :href="route('admin.accounts.no-socials')" :active="request()->routeIs('admin.accounts.no-socials')">
            {{ __('accounts.no_socials_title') }}
        </x-tab-link>
    @endcan
</x-tab-bar>
