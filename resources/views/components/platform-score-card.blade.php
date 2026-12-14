@props(['title', 'subtitle', 'rows', 'platformLabels', 'scope', 'viewAllUrl' => null, 'showMetrics' => true])

@php
    $metricLabels = \App\Models\AppSetting::filterEnabledMetrics(['reach' => __('common.metric_reach_short'), 'views' => __('common.metric_views'), 'likes' => __('common.metric_likes'), 'posts' => __('common.metric_posts'), 'comments' => __('common.metric_comments'), 'shares' => __('common.metric_shares')]);
@endphp

<div class="min-w-0 rounded-2xl border border-black/5 bg-white p-5 shadow-sm dark:border-white/5 dark:bg-slate-900">
    <div class="mb-1 flex flex-wrap items-start justify-between gap-2">
        <p class="min-w-0 flex-1 truncate font-bold text-slate-900 dark:text-white">{{ $title }}</p>
        @if ($viewAllUrl)
            <a href="{{ $viewAllUrl }}" class="shrink-0 text-sm text-blue-600 hover:underline dark:text-blue-400">
                {{ __('common.view_all') }}
            </a>
        @endif
    </div>
    <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>

    @if ($rows->isEmpty())
        <x-empty-state variant="inline">{{ __('common.no_growth_data') }}</x-empty-state>
    @elseif (! $showMetrics)
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($rows as $row)
                @php $platform = $row['platform']; $score = $row['score']; @endphp
                <a
                    href="{{ $scope->platformComparisonUrl(['platform' => $platform]) }}"
                    class="flex items-center justify-between gap-3 rounded-xl bg-gold-soft/75 px-3.5 py-3 transition hover:bg-gold-soft dark:bg-gold-soft-dark/75 dark:hover:bg-gold-soft-dark"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $platformLabels[$platform] }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ __('comparison.accounts_count', ['count' => $row['accountCount']]) }}
                        </p>
                    </div>
                    @if ($score === null)
                        <span class="shrink-0 text-xs text-slate-400 dark:text-slate-500">{{ __('common.no_data_yet') }}</span>
                    @else
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $score > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($score < 0 ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400') }}">
                            {{ $score > 0 ? '+' : '' }}{{ number_format($score, 1) }}%
                        </span>
                    @endif
                </a>
            @endforeach
        </div>
    @else
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach ($rows as $i => $row)
                @php $platform = $row['platform']; $score = $row['score']; @endphp
                <div class="flex items-center gap-4 py-3 first:pt-0 last:pb-0">
                    <span class="w-6 shrink-0 text-right text-sm font-semibold text-slate-400 dark:text-slate-500">{{ $i + 1 }}</span>

                    <x-platform-icon :platform="$platform" class="h-9 w-9 shrink-0" />

                    <div class="min-w-0 flex-1">
                        <a
                            href="{{ $scope->platformComparisonUrl(['platform' => $platform]) }}"
                            class="block truncate font-medium hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            {{ $platformLabels[$platform] }}
                        </a>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ __('comparison.accounts_count', ['count' => $row['accountCount']]) }}
                        </p>
                    </div>

                    @if ($showMetrics)
                        {{-- lg: (not sm:) and flex-wrap — up to 6 metric badges now (Settings
                             can enable Comment/Share alongside Reach/Views/Likes/Post), which no
                             longer reliably fits beside the icon/name/score on a merely-sm-width
                             viewport without wrapping. --}}
                        <div class="hidden shrink-0 flex-wrap items-center justify-end gap-3 text-sm lg:flex">
                            @foreach ($metricLabels as $key => $label)
                                @php $value = $row['metrics'][$key] ?? null; @endphp
                                <span class="inline-flex items-center gap-1">
                                    <span class="text-slate-400 dark:text-slate-500">{{ $label }}</span>
                                    @if ($value === null)
                                        <span class="text-slate-300 dark:text-slate-600">&ndash;</span>
                                    @else
                                        <span class="{{ $value > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($value < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-400 dark:text-slate-500') }}">
                                            {{ $value > 0 ? '+' : '' }}{{ number_format($value, 1) }}%
                                        </span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if ($score === null)
                        <span class="w-20 shrink-0 text-right text-xs text-slate-400 dark:text-slate-500">
                            {{ __('common.no_data_yet') }}
                        </span>
                    @else
                        <span class="w-20 shrink-0 text-right text-lg font-bold tabular-nums {{ $score > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($score < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-400 dark:text-slate-500') }}">
                            {{ $score > 0 ? '+' : '' }}{{ number_format($score, 1) }}%
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
