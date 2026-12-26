<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase wipes the database; refuse to run against anything but the test one.
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function as(string $role): array
    {
        $user = User::create(['name' => $role, 'membership_code' => 'C-'.$role, 'password' => bcrypt('secret')]);
        $user->assignRole($role);

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'Accept' => 'application/json'];
    }

    public function test_admins_and_above_can_switch_the_icon(): void
    {
        config(['app.christmas_icon' => false]);

        foreach ([UserRole::ADMIN, UserRole::SUPERADMIN, 'owner'] as $role) {
            $this->app['auth']->forgetGuards();
            $headers = $this->as($role);

            $this->putJson('/api/settings/branding', ['christmas_icon' => true], $headers)->assertOk()->assertJsonPath('data.christmas_icon', true);
            $this->get('/branding.json')->assertExactJson(['christmasIcon' => true]);
            $this->putJson('/api/settings/branding', ['christmas_icon' => false], $headers)->assertOk();
            $this->get('/branding.json')->assertExactJson(['christmasIcon' => false]);
        }
    }

    public function test_a_regular_user_cannot_switch_the_icon(): void
    {
        $this->putJson('/api/settings/branding', ['christmas_icon' => true], $this->as(UserRole::USER))->assertForbidden();
    }

    public function test_the_switch_wins_over_the_env_value_and_changes_the_page_icons(): void
    {
        config(['app.christmas_icon' => true]);
        $this->putJson('/api/settings/branding', ['christmas_icon' => false], $this->as(UserRole::ADMIN))->assertOk();
        $normal = $this->get('/app-icon/icon-192.png')->assertOk();
        $this->assertFileEquals(public_path('icons/icon-192.png'), $normal->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('no-cache', $normal->headers->get('Cache-Control'));
        $etag = $normal->headers->get('ETag');
        $this->get('/app-icon/icon-192.png', ['If-None-Match' => $etag])->assertStatus(304);

        $this->app['auth']->forgetGuards();
        $this->putJson('/api/settings/branding', ['christmas_icon' => true], $this->as(UserRole::SUPERADMIN))->assertOk();
        $this->get('/app-icon/icon-192.png', ['If-None-Match' => $etag])->assertOk();
    }

    public function test_default_icons_are_used_when_the_flag_is_off(): void
    {
        config(['app.christmas_icon' => false]);

        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('icons.0.src', '/icons/icon-192.png?v=2');
        $this->get('/branding.json')->assertExactJson(['christmasIcon' => false]);
        $this->get('/login')->assertSee('/app-icon/apple-touch-icon.png', false);
    }

    public function test_christmas_icons_are_used_when_the_flag_is_on(): void
    {
        config(['app.christmas_icon' => true]);

        $manifest = $this->get('/manifest.webmanifest')->assertOk()->json();
        foreach ($manifest['icons'] as $icon) {
            $this->assertStringStartsWith('/icons/christmas/', $icon['src']);
            $this->assertFileExists(public_path(strtok($icon['src'], '?')));
        }
        $this->get('/branding.json')->assertExactJson(['christmasIcon' => true]);
    }
}
