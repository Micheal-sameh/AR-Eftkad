<?php

namespace Tests\Feature;

use App\Enums\EftkadType;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\AppSetting;
use App\Models\Eftkad;
use App\Models\EftkadSeen;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Sharing a visit and saving the about page write in a fixed number of queries, not one per item. */
class BatchWritesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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

    private function countQueries(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_new_visit_records_who_created_it_and_ignores_a_client_value(): void
    {
        $servant = $this->makeUser('S1');
        $other = $this->makeUser('A1');

        $response = $this->postJson('/api/eftkads', [
            'membership_code' => 'E1C1F001NR1',
            'date' => now()->format('d-m-Y'),
            'need_eftkad_by_father' => 0,
            'servant_membership_code' => 'S1',
            'type' => EftkadType::HOME,
            'created_by' => $other->membership_code,
        ], $this->as($servant))->assertOk()->assertJsonPath('data.created_by.membership_code', 'S1');
        $id = $response->json('data.id');

        $this->assertSame('S1', Eftkad::findOrFail($id)->created_by);

        $servant->delete();
        $admin = $this->makeUser('B1', UserRole::ADMIN);
        $this->app['auth']->forgetGuards();

        $this->getJson("/api/eftkads/detail/{$id}", $this->as($admin))
            ->assertOk()
            ->assertJsonPath('data.created_by.membership_code', 'S1');
    }

    public function test_visit_without_a_creator_omits_created_by(): void
    {
        $admin = $this->makeUser('B1', UserRole::ADMIN);
        $visit = Eftkad::create([
            'membership_code' => 'E1C1F001NR1',
            'date' => now(),
            'need_eftkad_by_father' => 0,
            'type' => EftkadType::HOME,
        ]);

        $this->getJson("/api/eftkads/detail/{$visit->id}", $this->as($admin))
            ->assertOk()
            ->assertJsonMissingPath('data.created_by');
    }

    public function test_share_adds_new_codes_skips_existing_and_self_and_resets_seen(): void
    {
        $servant = $this->makeUser('S1');
        foreach (['A1', 'B1', 'C1', 'D1'] as $code) {
            $this->makeUser($code);
        }
        $visit = Eftkad::create([
            'membership_code' => 'E1C1F001NR1',
            'date' => now(),
            'mass_attendence' => 1,
            'need_eftkad_by_father' => 0,
            'servant_membership_code' => 'S1',
            'type' => EftkadType::HOME,
        ]);
        $visit->shares()->create(['membership_code' => 'A1', 'shared_by' => 'S1']);
        EftkadSeen::create(['eftkad_id' => $visit->id, 'membership_code' => 'A1']);
        EftkadSeen::create(['eftkad_id' => $visit->id, 'membership_code' => 'B1']);

        $this->postJson("/api/eftkads/detail/{$visit->id}/share", ['membership_codes' => ['a1', 'b1', 'C1', 'C1', 's1']], $this->as($servant))
            ->assertOk();

        $this->assertEqualsCanonicalizing(['A1', 'B1', 'C1'], $visit->shares()->pluck('membership_code')->all());
        // Already shared with A1, so its seen mark stays; B1 is newly shared, so it is unseen again.
        $this->assertEqualsCanonicalizing(['A1'], $visit->seen()->pluck('membership_code')->all());
    }

    public function test_share_query_count_does_not_grow_with_codes(): void
    {
        $servant = $this->makeUser('S1');
        $codes = [];
        foreach (range(1, 8) as $i) {
            $codes[] = $this->makeUser('U'.$i)->membership_code;
        }
        $make = fn () => Eftkad::create([
            'membership_code' => 'E1C1F001NR1',
            'date' => now(),
            'mass_attendence' => 1,
            'need_eftkad_by_father' => 0,
            'servant_membership_code' => 'S1',
            'type' => EftkadType::HOME,
        ]);
        $one = $make();
        $many = $make();
        $headers = $this->as($servant);

        $few = $this->countQueries(fn () => $this->postJson("/api/eftkads/detail/{$one->id}/share", ['membership_codes' => [$codes[0]]], $headers)->assertOk());
        $lots = $this->countQueries(fn () => $this->postJson("/api/eftkads/detail/{$many->id}/share", ['membership_codes' => $codes], $headers)->assertOk());

        $this->assertSame($few, $lots);
    }

    public function test_share_rejects_unknown_and_deleted_codes(): void
    {
        $servant = $this->makeUser('S1');
        $this->makeUser('A1');
        $this->makeUser('GONE')->delete();
        $visit = Eftkad::create([
            'membership_code' => 'E1C1F001NR1',
            'date' => now(),
            'mass_attendence' => 1,
            'need_eftkad_by_father' => 0,
            'servant_membership_code' => 'S1',
            'type' => EftkadType::HOME,
        ]);

        $this->postJson("/api/eftkads/detail/{$visit->id}/share", ['membership_codes' => ['A1', 'NOPE', 'GONE']], $this->as($servant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['membership_codes.1', 'membership_codes.2'])
            ->assertJsonMissingValidationErrors(['membership_codes.0']);

        $this->assertSame(0, $visit->shares()->count());
    }

    public function test_about_update_saves_given_fields_in_one_write(): void
    {
        $owner = $this->makeUser('O1', UserRole::OWNER);
        AppSetting::create(['key' => 'about.title_en', 'value' => 'Old']);
        $headers = $this->as($owner);

        $this->putJson('/api/about', ['title_en' => '<b>New</b>', 'title_ar' => 'عنوان', 'body_en' => '<p>Hi</p>'], $headers)
            ->assertOk()
            ->assertJsonPath('data.title_en', 'New')
            ->assertJsonPath('data.title_ar', 'عنوان')
            ->assertJsonPath('data.body_ar', '');

        $this->assertSame('New', AppSetting::find('about.title_en')->value);
        $this->assertNull(AppSetting::find('about.body_ar'));

        $writes = 0;
        DB::listen(function ($q) use (&$writes) {
            if (preg_match('/^\s*(insert|update)/i', $q->sql)) {
                $writes++;
            }
        });
        $this->putJson('/api/about', ['title_en' => 'a', 'title_ar' => 'b', 'body_en' => 'c', 'body_ar' => 'd'], $headers)->assertOk();
        // Sanctum's last_used_at touch is one update; the four fields are one upsert.
        $this->assertLessThanOrEqual(2, $writes);
    }
}
