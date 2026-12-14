# Owner Handover Notes (`feat/my-update1`)

This file tracks all updates made on the `feat/my-update1` branch so you can review what changed, why it changed, and what to verify on your end before merging to `main`.

---

## 1. Navigation & Plain-Member Routing Fixes
- **Role-aware collapsible sidebar (`resources/views/partials/sidebar-nav.blade.php`):**
  - Replaced the overloaded top-right user dropdown with a desktop collapsible left sidebar (also reused in the mobile drawer), organized into four clear sections: **Insights**, **My Workspace**, **Manage**, and **System**.
  - Streamlined `resources/views/partials/account-menu-items.blade.php` strictly to identity & account actions (**My Profile + Role Badge**, **About**, **Sign Out**).
  - Added EN/ID labels in `lang/en/nav.php` and `lang/id/nav.php`, plus sidebar icons in `resources/views/components/icon.blade.php`.
- **Fixed plain-member Analytics bounce (`app/Http/Middleware/RedirectUnassignedMembers.php`):**
  - Added `organizations.*` comparison routes, `*.hashtag-comparison` routes, and read-only `divisions.show`, `unions.show`, and `conferences.show` to `ALLOWED_ROUTES` (and `VIEW_ONLY_ROUTES` for org show pages) so plain members (`role === null`) are no longer silently redirected to `/dashboard` when clicking visible Analytics tabs/buttons.
  - Updated the header brand logo (`layouts/app.blade.php`) and Analytics back-link (`churches/analytics.blade.php`) to route plain members directly to `akun-saya` instead of bouncing through `churches.index`.
- **Shared Account Health tab bar (`resources/views/partials/account-health-tabs.blade.php`):**
  - Linked all 4 Account Health pages (`needs-attention`, `auto-fetch-accounts`, `manual-accounts`, and `@can('manage-people')` `no-socials`) with a shared tab bar without changing any existing routes or permission gates.
- **Smoother first-time login & personal dashboard (`app/Http/Controllers/AuthController.php`, `resources/views/people/show.blade.php`, `resources/views/auth/complete-profile.blade.php`):**
  - `AuthController::login()` now sends plain members (`role === null`) directly to `profile.complete` (if incomplete) or `akun-saya` instead of bouncing through `churches.index`.
  - Added a direct **My Profile / Profil Saya** (`profile.edit?tab=sosial`) button on `/dashboard` (`people/show.blade.php`) for `$isOwnPerson`, and increased mobile step-nav right padding (`pr-14`) on `auth/complete-profile.blade.php` to clear the 44×44px language switcher.

## 2. UI/UX, Accessibility & Theme/Branding Consistency
- **Accessibility & tokens (`resources/css/app.css`):**
  - Added semantic `--color-canvas` / `--color-canvas-dark` tokens, global `:focus-visible` keyboard rings, `cursor: pointer` on interactive controls, and `@media (prefers-reduced-motion: reduce)`.
  - Added a **Skip to main content** link and upgraded header/dialog/language icon buttons to **44×44px** (`h-11 w-11`) in `layouts/app.blade.php`, `layouts/presentation.blade.php`, and `partials/language-switch.blade.php`.
  - Updated `partials/floating-widgets.blade.php` to use `violet-600` tokens, `aria-expanded`, and reduced-motion-aware smooth scrolling.
- **Layout & Brand Consistency (`layouts/app.blade.php`, `layouts/guest.blade.php`, `layouts/presentation.blade.php`):**
  - Unified light/dark canvas tokens (`bg-canvas` / `dark:bg-canvas-dark`) and `dark:bg-slate-900` cards across all 3 HTML layouts (removing `#0b1728` / `#0f1e33` dark navy divergence on `presentation.blade.php`).
  - Synced favicon and header brand title to `$currentBrand` with `config('app.name')` fallback, and updated `guest.blade.php` logo link to `route('login')`.
- **Email & PDF Export Branding (`resources/views/emails/*.blade.php`, `resources/views/exports/pdf.blade.php`):**
  - Added a consistent Ink (`#1d3557`) `config('app.name')` header to all 4 email templates and switched `admin-suggestion-approved.blade.php` CTA button from `#2563eb` to `#1d3557`.
  - Added an Ink (`#1d3557`) brand eyebrow header to `exports/pdf.blade.php`.

## 3. Reliability, Code Cleanup & Tests
- **Synced Analytics view with `BuildsLeaderboards` (`app/Http/Controllers/ChurchDashboardController.php`, `resources/views/churches/analytics.blade.php`):**
  - Passed `isNasionalView`, `isUniView`, and `showDivisionHeader` directly from `ChurchDashboardController::analytics()` and removed the duplicate outdated calculation in `analytics.blade.php`.
- **Prevented 24h cron lockouts (`routes/console.php`):**
  - Set `->withoutOverlapping(5)` on `queue:work` and `->withoutOverlapping(30)` on `church-stats:fetch-all`, and removed the unused `inspire` starter command.
- **Deduplicated batch refresh (`app/Http/Controllers/ChurchRefreshController.php`):**
  - Extracted `readySocialsQuery()` and `dispatchSocialBatch()`, and added an early return in `all()` when 0 accounts are due so it never dispatches an empty `Bus::batch([])`.
- **Added RBAC & fencing tests (`tests/Feature/RbacAccessTest.php`):**
  - No-DB feature tests (matching `LocaleDetectionTest`) covering global-only `trigger-refresh`/`settings`/`queue`/`goals`, SuperAdmin-only gates, read-only `Pimpinan` blocks, and `RedirectUnassignedMembers` allow/block rules.
- **Active-tab-only server rendering on Kelola Akun & Directory (`app/Http/Controllers/Admin/AccountController.php`, `app/Http/Controllers/ChurchDashboardController.php`, `resources/views/admin/accounts/index.blade.php`, `resources/views/churches/directory.blade.php`):**
  - `AccountController::index()` now queries and paginates only `$activeTab` (instead of all 6 tabs at once), and `ChurchDashboardController::directory()` now queries only `$activeTab` (instead of all 4 tabs at once), preserving search/region/platform filters across `<x-tab-link>` tab switches.
- **Extracted app-shell inline JS into Vite (`resources/js/app-shell.js`, `resources/js/app.js`, `resources/views/layouts/app.blade.php`):**
  - Moved ~320 lines of inline `<script>` (theme/sidebar/mobile/account menus, refresh progress widget, export dialog) into `resources/js/app-shell.js` bundled by Vite, leaving only `window.hopenalyticsConfig` in `app.blade.php`.

- **Stitch Modern Editorial Analytics Theme (`resources/css/app.css`, `layouts/*.blade.php`, `components/*.blade.php`):**
  - Updated `@theme` tokens to Stitch's warm ivory canvas (`#FFF8F2`), warm slate-espresso dark canvas (`#1B1200`), Deep Navy (`#061C3A` / `#1E3150`), and Warm Mustard Gold (`#E2B540` / `#FFF2DD`) accents.
  - Loaded `Mulish` (headings/KPIs), `Encode Sans` (body), and `Source Code Pro` (monospace `@handles` in `social-account-row.blade.php`) across `app`, `guest`, and `presentation` layouts.
  - Updated `tab-button`, `tab-link`, `stat-card`, `goal-card`, and `sidebar-nav` to use Warm Gold active underlines/badges and Deep Navy progress bars (leaving the Leaflet map theme for a later pass).
  - Updated `resources/views/churches/index.blade.php` to match the Stitch Dashboard layout: scope pill badge in header, 2×2 Goals grid (`lg:grid-cols-2`), right-aligned `Church | Personal | Combined` toggle in the Growth header row, 4-column warm cream owner-type tiles under Total Social Accounts, and gold underline map tabs.
  - Updated `analytics-region-filter.blade.php`, `analytics-entity-filter.blade.php`, `analytics-hero-kpi.blade.php`, and `tab-note.blade.php` so Analytics filter pills stretch cleanly without truncating placeholders and hero KPI / tab-note banners use the Stitch warm cream/gold palette.
  - Updated `directory-*-row.blade.php` and `group-toggle-all-button.blade.php` so Account Directory uses `Source Code Pro` (`font-mono`) for `@handles` and Stitch warm cream/gold avatars and Expand/Collapse All pills.
  - Refined `churches/index.blade.php` and `platform-score-card.blade.php` to match Stitch's minimal Dashboard cards: compact platform text strip at the bottom of Total Social Accounts, 2-column warm cream tiles for Platform Performance Score (`:show-metrics="false"`), and warm cream Hashtag spotlight card.
- **Global Admin "View UI As User" Impersonation (`ImpersonateController`, `ApplyImpersonation`, `UserPolicy::impersonate`):**
  - Added an eye-icon **"View UI as this user"** action in Kelola Pengguna (`admin/users/partials/row-actions.blade.php`) gated by `can:impersonate,target` (SuperAdmin & Admin Global only; Admin Global cannot impersonate SuperAdmin or peer Global accounts, and target must be active + verified).
  - Uses `Auth::setUser($target)` in `ApplyImpersonation` middleware so `LoginLog` is never polluted and clicking **"Return to My Account"** (`POST /impersonate/stop`, allowlisted in `RedirectUnassignedMembers`) restores the admin's session immediately.
- **Impeccable Copy Simplification (`lang/en/*.php`, `lang/id/*.php`):**
  - Tightened verbose Dashboard subtitles, Analytics chart subtitles, map summaries, and tab notes (`dashboard.php`, `analytics.php`, `tabs.php`).
  - Shortened multi-line helper text in Settings, Users, Queue, and Hashtags (`settings.php`, `users.php`, `queue.php`, `hashtag.php`).
  - Shortened `Division/Union/Conference` → `Entities` (`All Entities`) in English and `Entitas` (`Semua Entitas`) in Indonesian (`analytics.php`, `comparison.php`, `dashboard.php`) so filter pills and tiles never clip.

---

## Owner Action Items Before Merging to `main`
- [ ] **Local checks verified on PHP 8.3.37 + Composer 2.11.4:** `npm run build` passed, `php artisan test` passed (`12 passed, 87 assertions`), and `./vendor/bin/pint --test` passed on all files modified on `feat/my-update1`.
- [ ] **Check `.env` `APP_NAME`:** If you want the deployment to display **AdventInsights** instead of **Hopenalytics**, set `APP_NAME=AdventInsights` in `.env` (and optionally replace the remaining hardcoded `"Hopenalytics"` strings in `lang/{en,id}/engagement.php`, `lang/{en,id}/export.php`, and `partials/legal-document.blade.php`).
- [ ] **Smoke-test 4 roles:** SuperAdmin, Admin Daerah, Admin Gereja, and Plain Member (`role = null`) — verify sidebar navigation, `/analytics`, `/akun-bermasalah`, `/gereja/presentation`, and mobile drawer.
- [ ] **Bump release version on merge:** Release version/tags were left untouched for you to bump on merge to `main`.
