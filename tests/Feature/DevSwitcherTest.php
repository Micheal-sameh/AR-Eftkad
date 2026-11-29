<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\Api\DevSwitcherController;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class DevSwitcherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $code, string $role = UserRole::USER, ?string $name = null): User
    {
        $user = User::create([
            'name' => $name ?? 'User '.$code,
            'membership_code' => $code,
            'type' => UserType::SERVANT,
            'password' => bcrypt(Str::random(10)),
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** Same routes routes/api.php registers when the gate is on (it is off under APP_ENV=testing). */
    private function registerSwitcherRoutes(): void
    {
        Route::middleware('api')->prefix('api/auth')->group(function () {
            Route::get('dev-switcher/users', [DevSwitcherController::class, 'users']);
            Route::post('dev-switcher/switch', [DevSwitcherController::class, 'switch']);
        });
    }

    private function enableLocal(): void
    {
        $this->app['env'] = 'local';
        config(['app.dev_switcher' => true]);
    }

    public function test_routes_are_not_registered_outside_local(): void
    {
        $user = $this->makeUser('E1C1F001NR1');

        $this->getJson('/api/auth/dev-switcher/users')->assertNotFound();
        $this->postJson('/api/auth/dev-switcher/switch', ['user_id' => $user->id])->assertNotFound();
    }

    public function test_navbar_has_no_switcher_outside_local(): void
    {
        $html = $this->get('/visits')->assertOk()->getContent();

        $this->assertStringNotContainsString('dev-switch', $html);
        $this->assertStringNotContainsString('dev-switcher', $html);
    }

    public function test_controller_refuses_when_not_local_even_if_routes_exist(): void
    {
        // e.g. a route cache built while local, then deployed: the request-time check still says no.
        $this->registerSwitcherRoutes();
        config(['app.dev_switcher' => true]);
        $user = $this->makeUser('E1C1F001NR1');

        $this->getJson('/api/auth/dev-switcher/users')->assertForbidden();
        $this->postJson('/api/auth/dev-switcher/switch', ['user_id' => $user->id])->assertForbidden();

        $this->app['env'] = 'local';
        config(['app.dev_switcher' => false]);
        $this->getJson('/api/auth/dev-switcher/users')->assertForbidden();
    }

    public function test_lists_admins_first_and_switches_locally(): void
    {
        $this->registerSwitcherRoutes();
        $this->enableLocal();
        $servant = $this->makeUser('E1C1F001NR1', UserRole::USER, 'Aaron');
        $admin = $this->makeUser('E1C1F002NR1', UserRole::ADMIN, 'Zed');

        $list = $this->getJson('/api/auth/dev-switcher/users')->assertOk()->json('data');
        $this->assertSame([$admin->id, $servant->id], array_column($list, 'id'));
        $this->assertSame(UserRole::ADMIN, $list[0]['role']);

        $data = $this->postJson('/api/auth/dev-switcher/switch', ['user_id' => $servant->id])->assertOk()->json('data');
        $this->assertSame($servant->id, $data['user']['id']);

        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$data['token']])
            ->assertOk()->assertJsonPath('data.id', $servant->id);
    }

    public function test_navbar_shows_switcher_locally(): void
    {
        $this->enableLocal();

        $this->get('/visits')->assertOk()->assertSee('dev-switch-toggle', false);
    }
}
