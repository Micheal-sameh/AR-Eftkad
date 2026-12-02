<?php

namespace Tests\Feature;

use App\Enums\NeedType;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Eftkad;
use App\Models\RegularCall;
use App\Models\User;
use App\Services\RegularCallService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegularCallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase wipes the database; refuse to run against anything but the test one.
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $code, int $type = UserType::SERVANT, string $role = UserRole::USER): User
    {
        $user = User::create([
            'name' => 'User '.$code,
            'membership_code' => $code,
            'type' => $type,
            'password' => bcrypt(Str::random(10)),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function as(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function flaggedVisit(string $family = 'E1C1F001NR1', array $needs = [NeedType::EMERGENCY_CALL]): Eftkad
    {
        $eftkad = Eftkad::create([
            'membership_code' => $family,
            'date' => now(),
            'mass_attendence' => 1,
            'needs' => $needs,
            'correspondence_address' => '12 Church St',
            'need_eftkad_by_father' => 0,
            'type' => 1,
        ]);
        app(RegularCallService::class)->flagFromVisit($eftkad);

        return $eftkad;
    }

    public function test_the_calls_page_and_home_page_render(): void
    {
        $this->get('/calls')->assertOk()->assertSee('/regular-calls', false)->assertSee(__('ui.fg.calls.title'));
        $this->get('/visits')->assertOk()->assertSee('id="calls-card"', false);
    }

    public function test_a_flagged_visit_adds_the_family_once(): void
    {
        $this->flaggedVisit();
        $this->flaggedVisit();
        $this->flaggedVisit('E1C1F002NR1', [NeedType::PATIENT]);

        $this->assertSame(1, RegularCall::count());
        $call = RegularCall::first();
        $this->assertSame('E1C1F001NR1', $call->membership_code);
        $this->assertNull($call->servant_membership_code);
        $this->assertSame(RegularCall::ACTIVE, $call->status);
    }

    public function test_creating_a_visit_through_the_api_flags_the_family(): void
    {
        $servant = $this->makeUser('SRV1');

        $this->postJson('/api/eftkads', [
            'membership_code' => 'E1C1F009NR1',
            'date' => now()->format('d-m-Y'),
            'servant_membership_code' => 'SRV1',
            'needs' => [NeedType::EMERGENCY_CALL],
            'type' => 1,
        ], $this->as($servant))->assertOk();

        $this->assertDatabaseHas('regular_calls', ['membership_code' => 'E1C1F009NR1', 'status' => 'active']);
    }

    public function test_only_fathers_and_admins_can_assign(): void
    {
        $this->flaggedVisit();
        $id = RegularCall::first()->id;
        $servant = $this->makeUser('SRV1');
        $father = $this->makeUser('FTR1', UserType::FATHER);
        $admin = $this->makeUser('ADM1', UserType::SERVANT, UserRole::ADMIN);
        $body = ['servant_membership_code' => 'SRV1', 'frequency_days' => 3];

        $this->putJson("/api/regular-calls/$id/assign", $body, $this->as($servant))->assertForbidden();
        $this->putJson("/api/regular-calls/$id/assign", $body, $this->as($father))->assertOk()
            ->assertJsonPath('data.servant_membership_code', 'SRV1')
            ->assertJsonPath('data.frequency_days', 3)
            ->assertJsonPath('data.next_call_at', today()->format('d-m-Y'));
        $this->putJson("/api/regular-calls/$id/assign", ['servant_membership_code' => 'SRV1', 'frequency_days' => 7], $this->as($admin))->assertOk();

        // Only every 3 days or weekly, and only to someone who exists.
        $this->putJson("/api/regular-calls/$id/assign", ['servant_membership_code' => 'SRV1', 'frequency_days' => 5], $this->as($admin))->assertUnprocessable();
        $this->putJson("/api/regular-calls/$id/assign", ['servant_membership_code' => 'NOBODY', 'frequency_days' => 7], $this->as($admin))->assertUnprocessable();
    }

    public function test_servant_sees_and_logs_only_their_families(): void
    {
        $this->flaggedVisit('E1C1F001NR1');
        $this->flaggedVisit('E1C1F002NR1');
        [$mine, $theirs] = RegularCall::orderBy('id')->get()->all();
        $mine->update(['servant_membership_code' => 'SRV1', 'frequency_days' => 7, 'next_call_at' => today()]);
        $theirs->update(['servant_membership_code' => 'SRV2', 'frequency_days' => 7, 'next_call_at' => today()]);
        $servant = $this->makeUser('SRV1');
        $this->makeUser('SRV2');

        $this->getJson('/api/regular-calls', $this->as($servant))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.membership_code', 'E1C1F001NR1')
            ->assertJsonPath('data.0.address', '12 Church St');
        $this->getJson('/api/regular-calls?scope=all', $this->as($servant))->assertForbidden();

        $this->postJson("/api/regular-calls/{$theirs->id}/logs", ['outcome' => 'answered'], $this->as($servant))->assertForbidden();
        $this->postJson("/api/regular-calls/{$mine->id}/logs", ['outcome' => 'answered', 'note' => 'All well'], $this->as($servant))->assertOk()
            ->assertJsonPath('data.next_call_at', today()->addDays(7)->format('d-m-Y'))
            ->assertJsonPath('data.last_log.note', 'All well');
    }

    public function test_call_outcomes_schedule_the_next_call(): void
    {
        $this->flaggedVisit();
        $call = RegularCall::first();
        $call->update(['servant_membership_code' => 'SRV1', 'frequency_days' => 3, 'next_call_at' => today()]);
        $servant = $this->makeUser('SRV1');
        $father = $this->makeUser('FTR1', UserType::FATHER);

        $this->postJson("/api/regular-calls/{$call->id}/logs", ['outcome' => 'no_answer'], $this->as($servant))
            ->assertJsonPath('data.next_call_at', today()->addDay()->format('d-m-Y'));

        $this->postJson("/api/regular-calls/{$call->id}/logs", ['outcome' => 'needs_help'], $this->as($servant))
            ->assertJsonPath('data.next_call_at', today()->addDays(3)->format('d-m-Y'))
            ->assertJsonPath('data.needs_attention', true);

        $this->getJson('/api/regular-calls/summary', $this->as($father))
            ->assertJsonPath('data.is_leader', true)
            ->assertJsonPath('data.attention', 1);
        $this->deleteJson("/api/regular-calls/{$call->id}/attention", [], $this->as($servant))->assertForbidden();
        $this->deleteJson("/api/regular-calls/{$call->id}/attention", [], $this->as($father))->assertJsonPath('data.needs_attention', false);

        $this->getJson("/api/regular-calls/{$call->id}/logs", $this->as($servant))->assertJsonCount(2, 'data');
    }

    public function test_closing_and_a_new_flag_reopening(): void
    {
        $this->flaggedVisit();
        $call = RegularCall::first();
        $call->update(['servant_membership_code' => 'SRV1', 'frequency_days' => 7, 'next_call_at' => today()->addDays(5)]);
        $father = $this->makeUser('FTR1', UserType::FATHER);
        $servant = $this->makeUser('SRV1');

        $this->postJson("/api/regular-calls/{$call->id}/close", [], $this->as($father))->assertJsonPath('data.status', 'closed');
        $this->getJson('/api/regular-calls', $this->as($servant))->assertJsonCount(0, 'data');
        $this->postJson("/api/regular-calls/{$call->id}/logs", ['outcome' => 'answered'], $this->as($servant))->assertUnprocessable();

        // The family is flagged again on a later eftekad: back on the list, due today.
        $this->flaggedVisit();
        $call->refresh();
        $this->assertSame(RegularCall::ACTIVE, $call->status);
        $this->assertTrue($call->next_call_at->isToday());
    }
}
