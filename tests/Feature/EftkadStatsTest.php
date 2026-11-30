<?php

namespace Tests\Feature;

use App\Enums\EftkadType;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Eftkad;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EftkadStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase wipes the database; refuse to run against anything but the test one.
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $code, string $role = UserRole::USER): User
    {
        $user = User::create([
            'name' => 'User '.$code,
            'membership_code' => $code,
            'type' => UserType::SERVANT,
            'password' => bcrypt(Str::random(10)),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function as(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function makeVisit(string $servant, $date, int $byFather = 0, ?string $fromMeeting = null, int $type = EftkadType::HOME): Eftkad
    {
        return Eftkad::create([
            'membership_code' => 'E1C1F001NR1',
            'date' => $date,
            'mass_attendence' => 1,
            'need_eftkad_by_father' => $byFather,
            'need_eftkad_from_meeting' => $fromMeeting,
            'servant_membership_code' => $servant,
            'type' => $type,
        ]);
    }

    public function test_counts_cover_every_page_not_just_the_one_returned(): void
    {
        $admin = $this->makeUser('ADM1', UserRole::ADMIN);

        $this->makeVisit('SRV1', now(), byFather: 1);
        $this->makeVisit('SRV1', now(), fromMeeting: '1');
        $this->makeVisit('SRV1', now()->subMonthsNoOverflow(2), byFather: 1);
        $this->makeVisit('SRV1', now()->subMonthsNoOverflow(2));

        $this->getJson('/api/eftkads?per_page=1', $this->as($admin))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('additional_data.eftkads_count', 4)
            ->assertJsonPath('additional_data.follow_up_count', 3)
            ->assertJsonPath('additional_data.this_month_count', 2);
    }

    public function test_counts_follow_the_list_filters(): void
    {
        $admin = $this->makeUser('ADM1', UserRole::ADMIN);

        $this->makeVisit('SRV1', now(), byFather: 1);
        $this->makeVisit('SRV2', now(), byFather: 1);
        $this->makeVisit('SRV2', now());

        $this->getJson('/api/eftkads?servant=SRV1', $this->as($admin))
            ->assertOk()
            ->assertJsonPath('additional_data.eftkads_count', 1)
            ->assertJsonPath('additional_data.follow_up_count', 1)
            ->assertJsonPath('additional_data.this_month_count', 1);
    }

    public function test_counts_only_include_visits_the_viewer_can_see(): void
    {
        $servant = $this->makeUser('SRV1');

        $this->makeVisit('SRV1', now(), byFather: 1);
        $this->makeVisit('SRV2', now(), byFather: 1);

        $this->getJson('/api/eftkads', $this->as($servant))
            ->assertOk()
            ->assertJsonPath('additional_data.eftkads_count', 1)
            ->assertJsonPath('additional_data.follow_up_count', 1)
            ->assertJsonPath('additional_data.this_month_count', 1);
    }

    public function test_counts_are_zero_when_nothing_matches(): void
    {
        $admin = $this->makeUser('ADM1', UserRole::ADMIN);

        $this->getJson('/api/eftkads', $this->as($admin))
            ->assertOk()
            ->assertJsonPath('additional_data.follow_up_count', 0)
            ->assertJsonPath('additional_data.this_month_count', 0);
    }
}
