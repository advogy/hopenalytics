{{--
    "Buka Semua"/"Tutup Semua" button for one Data Per */Direktori table's Uni/Daerah groups —
    see partials/analytics-group-toggle.blade.php for the click-handling script this pairs with.
    $scope must match the prefix used before the "-" in that table's :toggle-id values (e.g.
    "organization" for toggle ids like "organization-union-3").
--}}
@props(['scope'])

<button
    type="button"
    data-group-toggle-all="{{ $scope }}"
    data-label-expand="{{ __('common.expand_all') }}"
    data-label-collapse="{{ __('common.collapse_all') }}"
    class="inline-flex items-center gap-1.5 rounded-full border border-gold-accent/30 bg-gold-soft px-3.5 py-1.5 text-sm font-medium text-gold-text shadow-sm transition hover:bg-gold-soft/80 disabled:cursor-not-allowed dark:bg-gold-soft-dark dark:text-gold-text-dark dark:hover:bg-gold-soft-dark/80"
>
    {{ __('common.expand_all') }}
</button>
