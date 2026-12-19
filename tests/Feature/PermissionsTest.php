<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** Ma trận sinh từ config/permissions.php: mỗi ability × mỗi vai trò. */
    public static function matrix(): array
    {
        $cases = [];
        $abilities = require __DIR__.'/../../config/permissions.php';

        foreach ($abilities['abilities'] as $ability => $roles) {
            foreach (['admin', 'member'] as $role) {
                $cases["$ability / $role"] = [$ability, $role, in_array($role, $roles, true)];
            }
        }

        return $cases;
    }

    public static function abilityRoleCases(): array
    {
        return array_map(fn (array $c) => [$c[0], $c[1]], self::matrix());
    }

    #[DataProvider('matrix')]
    public function test_gate_follows_the_configured_matrix(string $ability, string $role, bool $expected): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->assertSame($expected, Gate::forUser($user)->allows($ability));
    }

    #[DataProvider('abilityRoleCases')]
    public function test_disabled_accounts_have_no_abilities(string $ability, string $role): void
    {
        $user = User::factory()->disabled()->create(['role' => $role]);

        $this->assertFalse(Gate::forUser($user)->allows($ability));
    }

    public function test_every_admin_only_route_rejects_members_and_guests(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();
        $invitation = Invitation::create([
            'email' => 'p@example.com', 'role' => 'member', 'token_hash' => hash('sha256', 'x'),
            'expires_at' => now()->addDay(), 'invited_by' => $target->id,
        ]);

        $routes = [
            ['get', '/users'], ['post', '/users/invite'], ['patch', "/users/{$target->id}/role"],
            ['post', "/users/{$target->id}/disable"], ['post', "/users/{$target->id}/enable"],
            ['delete', "/invitations/{$invitation->id}"], ['get', '/audit-logs'],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->actingAs($member)->{$method}($uri)->assertForbidden();
            auth()->logout();
            $this->{$method}($uri)->assertRedirect('/login');
        }
    }
}
