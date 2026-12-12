<?php
namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ManagementApiKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->systemAdmin()->create([
            'email' => 'known-admin@example.test',
            'display_name' => 'KnownAdmin',
        ]);
        $this->token = ManagementApiKey::issue($this->admin, 'Search consistency tests')['token'];
    }

    private function getManagement(string $path, array $query = [])
    {
        $url = '/api/management/v1/'.$path.($query ? '?'.http_build_query($query) : '');

        return $this->withHeader('Authorization', 'Bearer '.$this->token)->getJson($url);
    }

    private function createUserFixtures(): array
    {
        return [
            'alpha' => User::factory()->create(['email' => 'alpha@example.test', 'display_name' => 'displayAlpha']),
            'zero' => User::factory()->create(['email' => 'member-zero@example.test', 'display_name' => 'Member0']),
            'percent' => User::factory()->create(['email' => 'percent@example.test', 'display_name' => '100%Name']),
            'underscore' => User::factory()->create(['email' => 'underscore@example.test', 'display_name' => 'file_name']),
            'backslash' => User::factory()->create(['email' => 'backslash@example.test', 'display_name' => 'back\\slash']),
        ];
    }

    private function createAuditFixtures(): array
    {
        return [
            'alpha' => AuditLog::create(['action' => 'admin.user_created', 'actor_email' => 'alpha@example.test']),
            'zero' => AuditLog::create(['action' => 'zone0.action', 'actor_email' => 'actor0@example.test']),
            'percent' => AuditLog::create(['action' => 'percent%action', 'actor_email' => 'percent%actor@example.test']),
            'underscore' => AuditLog::create(['action' => 'file_name.action', 'actor_email' => 'under_score@example.test']),
            'backslash' => AuditLog::create(['action' => 'back\\slash.action', 'actor_email' => 'back\\slash@example.test']),
        ];
    }

    private function ids($response): array
    {
        return collect($response->json('data'))->pluck('id')->all();
    }

    public function test_users_search_treats_zero_as_a_literal_filter(): void
    {
        $fixtures = $this->createUserFixtures();

        $ids = $this->ids($this->getManagement('users', ['q' => '0'])->assertOk());
        $this->assertCount(2, $ids);
        $this->assertEqualsCanonicalizing([$fixtures['zero']->id, $fixtures['percent']->id], $ids);
        $this->assertNotContains($this->admin->id, $ids);

        $this->assertEqualsCanonicalizing($ids, $this->ids($this->getManagement('users', ['q' => ' 0 '])->assertOk()));
    }

    public function test_users_search_escapes_like_wildcards_and_backslashes_literally(): void
    {
        $fixtures = $this->createUserFixtures();

        $this->assertEqualsCanonicalizing([$fixtures['percent']->id],
            $this->ids($this->getManagement('users', ['q' => '%'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['underscore']->id],
            $this->ids($this->getManagement('users', ['q' => '_'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['backslash']->id],
            $this->ids($this->getManagement('users', ['q' => '\\'])->assertOk()));
    }

    public function test_users_search_ignores_blank_missing_and_array_filters_without_error(): void
    {
        $this->createUserFixtures();

        $this->assertCount(6, $this->ids($this->getManagement('users')->assertOk()));
        $this->assertCount(6, $this->ids($this->getManagement('users', ['q' => '   '])->assertOk()));
        $this->assertCount(6, $this->ids($this->getManagement('users', ['q' => ['Member0']])->assertOk()));
        $this->assertCount(6, $this->ids($this->getManagement('users', ['role' => ['normal_user']])->assertOk()));
        $this->assertCount(6, $this->ids($this->getManagement('users', ['status' => ['active']])->assertOk()));
    }

    public function test_users_role_and_status_filters_stay_and_combined(): void
    {
        $fixtures = $this->createUserFixtures();
        User::factory()->disabled()->create(['email' => 'disabled@example.test', 'display_name' => 'DisabledUser']);

        $this->assertCount(5, $this->ids($this->getManagement('users', ['role' => 'normal_user', 'status' => 'active'])->assertOk()));
        $this->assertCount(1, $this->ids($this->getManagement('users', ['status' => 'disabled'])->assertOk()));
        $this->assertCount(1, $this->ids($this->getManagement('users', ['role' => 'system_admin'])->assertOk()));
        $this->assertCount(0, $this->ids($this->getManagement('users', ['role' => 'system_admin', 'status' => 'disabled'])->assertOk()));
        $this->assertCount(0, $this->ids($this->getManagement('users', ['role' => 'not_a_role'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['zero']->id], $this->ids(
            $this->getManagement('users', ['q' => 'Member', 'role' => 'normal_user', 'status' => 'active'])->assertOk()
        ));
    }

    public function test_audit_search_treats_zero_as_literal_and_combines_action_and_actor(): void
    {
        $fixtures = $this->createAuditFixtures();

        $this->assertEqualsCanonicalizing([$fixtures['zero']->id],
            $this->ids($this->getManagement('audit', ['action' => '0'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['zero']->id],
            $this->ids($this->getManagement('audit', ['action' => ' 0 '])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['zero']->id],
            $this->ids($this->getManagement('audit', ['actor' => '0'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['zero']->id],
            $this->ids($this->getManagement('audit', ['action' => 'zone0', 'actor' => 'actor0'])->assertOk()));
        $this->assertCount(0, $this->ids(
            $this->getManagement('audit', ['action' => 'admin', 'actor' => 'actor0'])->assertOk()
        ));
    }

    public function test_audit_search_escapes_wildcards_and_ignores_array_filters(): void
    {
        $fixtures = $this->createAuditFixtures();

        $this->assertEqualsCanonicalizing([$fixtures['percent']->id],
            $this->ids($this->getManagement('audit', ['action' => '%'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['percent']->id],
            $this->ids($this->getManagement('audit', ['actor' => '%'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['alpha']->id, $fixtures['underscore']->id],
            $this->ids($this->getManagement('audit', ['action' => '_'])->assertOk()));
        $this->assertEqualsCanonicalizing([$fixtures['backslash']->id],
            $this->ids($this->getManagement('audit', ['action' => '\\'])->assertOk()));

        $this->assertCount(5, $this->ids($this->getManagement('audit')->assertOk()));
        $this->assertCount(5, $this->ids($this->getManagement('audit', ['action' => '   '])->assertOk()));
        $this->assertCount(5, $this->ids($this->getManagement('audit', ['action' => ['zone0']])->assertOk()));
        $this->assertCount(5, $this->ids($this->getManagement('audit', ['actor' => ['actor0']])->assertOk()));
    }
}
