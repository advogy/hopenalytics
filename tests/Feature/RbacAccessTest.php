<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\RedirectUnassignedMembers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Verifies core RBAC boundaries (Gates + RedirectUnassignedMembers) without requiring a
 * database connection, matching LocaleDetectionTest's no-DB constraint on SQLite.
 */
class RbacAccessTest extends TestCase
{
    private function makeUser(?UserRole $role, int $id = 1): User
    {
        $user = new User(['name' => 'Test User', 'email' => 'test@example.com', 'role' => $role]);
        $user->id = $id;

        return $user;
    }

    public function test_only_global_roles_can_trigger_paid_refresh_or_manage_settings_and_queue(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin);
        $adminGlobal = $this->makeUser(UserRole::AdminGlobal);
        $adminNasional = $this->makeUser(UserRole::AdminNasional);
        $adminUni = $this->makeUser(UserRole::AdminUni);
        $pimpinanGlobal = $this->makeUser(UserRole::PimpinanGlobal);
        $member = $this->makeUser(null);

        foreach (['trigger-refresh', 'manage-settings', 'manage-queue', 'manage-goals'] as $gate) {
            $this->assertTrue(Gate::forUser($superAdmin)->allows($gate), "SuperAdmin should pass {$gate}");
            $this->assertTrue(Gate::forUser($adminGlobal)->allows($gate), "AdminGlobal should pass {$gate}");
            $this->assertFalse(Gate::forUser($adminNasional)->allows($gate), "AdminNasional must not pass {$gate}");
            $this->assertFalse(Gate::forUser($adminUni)->allows($gate), "AdminUni must not pass {$gate}");
            $this->assertFalse(Gate::forUser($pimpinanGlobal)->allows($gate), "PimpinanGlobal must not pass {$gate}");
            $this->assertFalse(Gate::forUser($member)->allows($gate), "Plain member must not pass {$gate}");
        }
    }

    public function test_superadmin_only_gates_exclude_admin_global(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin);
        $adminGlobal = $this->makeUser(UserRole::AdminGlobal);

        foreach (['view-audit-log', 'manage-social-history', 'manage-platform-visibility', 'manage-deleted-users'] as $gate) {
            $this->assertTrue(Gate::forUser($superAdmin)->allows($gate));
            $this->assertFalse(Gate::forUser($adminGlobal)->allows($gate));
        }
    }

    public function test_pimpinan_roles_are_read_only_and_cannot_manage_hierarchy_or_people(): void
    {
        foreach (UserRole::cases() as $role) {
            if (! $role->isReadOnly()) {
                continue;
            }

            $user = $this->makeUser($role);
            $this->assertFalse(Gate::forUser($user)->allows('manage-hierarchy'));
            $this->assertFalse(Gate::forUser($user)->allows('manage-people'));
            $this->assertFalse(Gate::forUser($user)->allows('delegate-users'));
            $this->assertNull($role->promotesToLevel());
        }
    }

    public function test_plain_member_can_reach_allowed_analytics_routes_but_is_bounced_from_admin_routes(): void
    {
        $member = $this->makeUser(null);
        $middleware = new RedirectUnassignedMembers;

        foreach (['churches.analytics', 'organizations.metric-comparison', 'churches.hashtag-comparison', 'unions.show', 'impersonate.stop'] as $allowedRoute) {
            $request = Request::create('/test', 'GET');
            $request->setUserResolver(fn () => $member);
            $request->setRouteResolver(fn () => (new Route('GET', '/test', fn () => null))->name($allowedRoute)->bind($request));

            $response = $middleware->handle($request, fn () => new Response('ok', 200));
            $this->assertSame(200, $response->getStatusCode(), "Plain member should reach {$allowedRoute}");
        }

        foreach (['admin.users.index', 'admin.accounts.index', 'queue.index', 'settings.edit', 'churches.index'] as $blockedRoute) {
            $request = Request::create('/test', 'GET');
            $request->setUserResolver(fn () => $member);
            $request->setRouteResolver(fn () => (new Route('GET', '/test', fn () => null))->name($blockedRoute)->bind($request));

            $response = $middleware->handle($request, fn () => new Response('ok', 200));
            $this->assertTrue($response->isRedirect(), "Plain member should be redirected from {$blockedRoute}");
        }
    }

    public function test_global_admins_can_impersonate_lower_verified_active_users_only(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin, 1);
        $adminGlobal = $this->makeUser(UserRole::AdminGlobal, 2);
        $peerGlobal = $this->makeUser(UserRole::AdminGlobal, 3);
        $adminUni = $this->makeUser(UserRole::AdminUni, 4);
        $member = $this->makeUser(null, 5);
        $unverified = $this->makeUser(null, 6);

        foreach ([$superAdmin, $adminGlobal, $peerGlobal, $adminUni, $member] as $u) {
            $u->email_verified_at = now();
            $u->is_active = true;
        }
        $unverified->is_active = true;

        $this->assertTrue($adminGlobal->can('impersonate', $member));
        $this->assertFalse($adminGlobal->can('impersonate', $superAdmin));
        $this->assertFalse($adminGlobal->can('impersonate', $peerGlobal));
        $this->assertFalse($adminGlobal->can('impersonate', $unverified));
        $this->assertFalse($adminUni->can('impersonate', $member));
        $this->assertTrue($superAdmin->can('impersonate', $adminGlobal));
    }
}
