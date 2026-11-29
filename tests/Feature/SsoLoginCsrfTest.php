<?php

namespace Tests\Feature;

use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\Exceptions\AvarewaseTokenException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The SSO code/state can only be redeemed by the browser that started the sign-in (login CSRF). */
class SsoLoginCsrfTest extends TestCase
{
    use RefreshDatabase;

    private const NONCE = 'a3f1c9e07b5d4e2f8a6c1b0d9e7f5a3c2b1d0e9f8a7c6b5d4e3f2a1b0c9d8e7f';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());
    }

    private function startedFlow(string $state = 'state-1'): void
    {
        Cache::put('avarewase_sso:verifier:'.$state, [
            'verifier' => 'verifier-1',
            'nonce' => hash('sha256', self::NONCE),
        ], now()->addMinutes(5));
    }

    public function test_redirect_requires_a_browser_nonce_and_stores_only_its_hash(): void
    {
        $this->getJson('/api/auth/avarewase/redirect')->assertStatus(422);
        $this->getJson('/api/auth/avarewase/redirect?nonce=short')->assertStatus(422);

        $url = $this->getJson('/api/auth/avarewase/redirect?nonce='.self::NONCE)->assertOk()->json('data.url');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $pending = Cache::get('avarewase_sso:verifier:'.$query['state']);
        $this->assertSame(hash('sha256', self::NONCE), $pending['nonce']);
        $this->assertNotEmpty($pending['verifier']);
    }

    public function test_callback_from_another_browser_is_refused_without_contacting_the_sso(): void
    {
        $this->startedFlow();
        $this->mock(AvarewaseClient::class)->shouldNotReceive('exchangeCodeForTokens');

        // The victim's browser has no nonce for the attacker's link, or a different one.
        $this->postJson('/api/auth/avarewase/callback', ['code' => 'c', 'state' => 'state-1'])->assertStatus(422);
    }

    public function test_wrong_nonce_is_refused_and_burns_the_state(): void
    {
        $this->startedFlow();
        $this->mock(AvarewaseClient::class)->shouldNotReceive('exchangeCodeForTokens');

        $this->postJson('/api/auth/avarewase/callback', ['code' => 'c', 'state' => 'state-1', 'nonce' => str_repeat('0', 64)])
            ->assertStatus(422);
        $this->assertNull(Cache::get('avarewase_sso:verifier:state-1'));
    }

    public function test_matching_nonce_proceeds_to_the_code_exchange(): void
    {
        $this->startedFlow();
        $this->mock(AvarewaseClient::class)->shouldReceive('exchangeCodeForTokens')
            ->once()->with('c', 'verifier-1')->andThrow(new AvarewaseTokenException('expired code'));

        $this->postJson('/api/auth/avarewase/callback', ['code' => 'c', 'state' => 'state-1', 'nonce' => self::NONCE])
            ->assertStatus(422);
    }
}
