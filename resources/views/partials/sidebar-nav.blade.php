{{--
    Role-aware navigation shared between the desktop left sidebar and the mobile drawer.
    Organized into four clear mental zones:
      1. Insights   — Overview, Analytics, Directory, Presentation
      2. Workspace  — Goals, My Personal Account (for admins), My Church/Region/Institution
      3. Manage     — Delegated admin tools & hubs (Users, Accounts, Goals setup, Broadcasts)
      4. System     — Global/Superadmin hubs (Settings, Monitoring)
--}}
@php
    $user = auth()->user();
    $dashboardRoute = $user?->role === null ? 'akun-saya' : 'churches.index';

    $navActive = [
        'dashboard' => request()->routeIs($dashboardRoute),
        'directory' => request()->routeIs('churches.directory'),
        'analytics' => request()->routeIs(
            'churches.analytics',
            'churches.needs-attention',
            'churches.auto-fetch-accounts',
            'churches.manual-accounts',
            '*.metric-comparison',
            '*.leaderboard',
            '*.platform-comparison',
            '*.hashtag-comparison',
        ),
        'goals' => request()->routeIs('goals.index', 'goals.members'),
        'my_account' => $user?->role !== null && request()->routeIs('akun-saya'),
        'manage_users' => request()->routeIs('admin.users.*'),
        'accounts_hub' => request()->routeIs('admin.accounts.*', 'admin.bulk-import.*'),
        'goals_hub' => request()->routeIs('goals.edit', 'engagement.*'),
        'broadcasts' => request()->routeIs('admin.email-broadcasts.*'),
        'settings_hub' => request()->routeIs('settings.*', 'admin.brands.*', 'admin.hashtags.*'),
        'monitoring_hub' => request()->routeIs('queue.*', 'admin.audit-log.*'),
    ];

    $hubs = collect(['accounts', 'goals', 'settings', 'monitoring'])
        ->mapWithKeys(fn ($hub) => [$hub => \App\Support\AdminHubs::entry($hub, $user)]);

    $insightsItems = array_values(array_filter([
        [
            'label' => __('nav.dashboard'),
            'url' => route($dashboardRoute),
            'icon' => 'home',
            'active' => $navActive['dashboard'],
            'external' => false,
            'badge' => 0,
        ],
        $user->can('view-analytics') ? [
            'label' => __('nav.analytics'),
            'url' => route('churches.analytics'),
            'icon' => 'chart-bar',
            'active' => $navActive['analytics'],
            'external' => false,
            'badge' => 0,
        ] : null,
        $user->can('view-directory') ? [
            'label' => __('nav.directory'),
            'url' => route('churches.directory'),
            'icon' => 'globe-alt',
            'active' => $navActive['directory'],
            'external' => false,
            'badge' => 0,
        ] : null,
        [
            'label' => __('nav.presentation'),
            'url' => route('churches.presentation'),
            'icon' => 'presentation-chart-bar',
            'active' => false,
            'external' => true,
            'badge' => 0,
        ],
    ]));

    $workspaceItems = [];

    if ($user->can('view-goals')) {
        $workspaceItems[] = [
            'label' => __('nav.goals'),
            'url' => route('goals.index'),
            'icon' => 'flag',
            'active' => $navActive['goals'],
            'external' => false,
            'badge' => 0,
        ];
    }

    if ($user->role !== null) {
        $workspaceItems[] = [
            'label' => __('nav.my_account'),
            'url' => route('akun-saya'),
            'icon' => 'user',
            'active' => $navActive['my_account'],
            'external' => false,
            'badge' => 0,
        ];
    }

    if ($user->church_id) {
        $myChurches = \App\Models\Church::query()
            ->whereIn('id', $user->assignedChurchIds() ?: [$user->church_id])
            ->orderByRaw('id = ? desc', [$user->church_id])->orderBy('name')
            ->get(['id', 'name', 'slug']);

        foreach ($myChurches as $myChurch) {
            $workspaceItems[] = [
                'label' => $myChurches->count() > 1 ? $myChurch->name : __('nav.my_church'),
                'url' => route('churches.show', $myChurch),
                'icon' => 'building-office',
                'active' => request()->routeIs('churches.show') && request()->route('church')?->id === $myChurch->id,
                'external' => false,
                'badge' => 0,
            ];
        }
    }

    if ($user->division && $user->can('update', $user->division)) {
        $workspaceItems[] = [
            'label' => __('nav.my_division'),
            'url' => route('admin.divisions.socials.index', $user->division),
            'icon' => 'building-office',
            'active' => request()->routeIs('admin.divisions.socials.*') && request()->route('division')?->id === $user->division->id,
            'external' => false,
            'badge' => 0,
        ];
    }

    if ($user->union && $user->can('update', $user->union)) {
        $workspaceItems[] = [
            'label' => __('nav.my_union'),
            'url' => route('admin.unions.socials.index', $user->union),
            'icon' => 'building-office',
            'active' => request()->routeIs('admin.unions.socials.*') && request()->route('union')?->id === $user->union->id,
            'external' => false,
            'badge' => 0,
        ];
    }

    if ($user->conference && $user->can('update', $user->conference)) {
        $workspaceItems[] = [
            'label' => __('nav.my_conference'),
            'url' => route('admin.conferences.socials.index', $user->conference),
            'icon' => 'building-office',
            'active' => request()->routeIs('admin.conferences.socials.*') && request()->route('conference')?->id === $user->conference->id,
            'external' => false,
            'badge' => 0,
        ];
    }

    if ($user->institution) {
        $workspaceItems[] = [
            'label' => __('nav.my_institution'),
            'url' => route('institutions.show', $user->institution),
            'icon' => 'building-office',
            'active' => request()->routeIs('institutions.show') && request()->route('institution')?->id === $user->institution->id,
            'external' => false,
            'badge' => 0,
        ];
    }

    $manageItems = array_values(array_filter([
        $user->can('delegate-users') ? [
            'label' => __('nav.manage_users'),
            'url' => route('admin.users.index'),
            'icon' => 'users',
            'active' => $navActive['manage_users'],
            'external' => false,
            'badge' => 0,
        ] : null,
        $hubs['accounts'] ? [
            'label' => $hubs['accounts']['label'],
            'url' => $hubs['accounts']['url'],
            'icon' => 'building-office',
            'active' => $navActive['accounts_hub'],
            'external' => false,
            'badge' => $hubs['accounts']['badge'],
        ] : null,
        $hubs['goals'] ? [
            'label' => $hubs['goals']['label'],
            'url' => $hubs['goals']['url'],
            'icon' => 'flag',
            'active' => $navActive['goals_hub'],
            'external' => false,
            'badge' => $hubs['goals']['badge'],
        ] : null,
        $user->can('send-bulk-email') ? [
            'label' => __('email_broadcasts.nav_label'),
            'url' => route('admin.email-broadcasts.index'),
            'icon' => 'envelope',
            'active' => $navActive['broadcasts'],
            'external' => false,
            'badge' => 0,
        ] : null,
    ]));

    $systemItems = array_values(array_filter([
        $hubs['settings'] ? [
            'label' => $hubs['settings']['label'],
            'url' => $hubs['settings']['url'],
            'icon' => 'cog-6-tooth',
            'active' => $navActive['settings_hub'],
            'external' => false,
            'badge' => $hubs['settings']['badge'],
        ] : null,
        $hubs['monitoring'] ? [
            'label' => $hubs['monitoring']['label'],
            'url' => $hubs['monitoring']['url'],
            'icon' => 'queue-list',
            'active' => $navActive['monitoring_hub'],
            'external' => false,
            'badge' => $hubs['monitoring']['badge'],
        ] : null,
    ]));

    $sections = [
        'nav.section_insights' => $insightsItems,
        'nav.section_workspace' => $workspaceItems,
        'nav.section_manage' => $manageItems,
        'nav.section_system' => $systemItems,
    ];
@endphp

<nav aria-label="Main navigation" class="flex flex-col gap-5">
    @foreach ($sections as $heading => $items)
        @if ($items !== [])
            <div>
                <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                    {{ __($heading) }}
                </p>
                <div class="flex flex-col gap-0.5">
                    @foreach ($items as $item)
                        <a
                            href="{{ $item['url'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            @if ($item['external']) target="_blank" rel="noopener" @endif
                            @class([
                                'flex min-h-[44px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition-colors duration-150',
                                'bg-gold-soft font-semibold text-blue-600 ring-1 ring-gold-accent/40 dark:bg-gold-soft-dark dark:text-gold-text-dark' => $item['active'],
                                'text-slate-600 hover:bg-black/5 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white' => ! $item['active'],
                            ])
                        >
                            <x-icon
                                :name="$item['icon']"
                                @class([
                                    'h-4 w-4 shrink-0',
                                    'text-gold-text dark:text-gold-text-dark' => $item['active'],
                                    'text-slate-400 dark:text-slate-500' => ! $item['active'],
                                ])
                            />
                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                            @if ($item['external'])
                                <x-icon name="arrow-top-right-on-square" class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                            @endif
                            @if ($item['badge'] > 0)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>
