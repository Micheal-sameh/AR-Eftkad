<?php

namespace Tests\Feature;

use Avarewase\SsoClient\Client\AvarewaseClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Raw avarewase-sso bearer tokens must have been issued to one of our own clients (fail closed). */
class SsoTokenAudienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('eftkad_test', DB::connection()->getDatabaseName());
    }

    private function seedUserInfo(string $token, array $claims): void
    {
        // Same cache key the middleware reads, so no network call is made.
        Cache::put('avarewase-sso:userinfo:'.hash('sha256', $token), $claims, 60);
    }

    public function test_raw_sso_token_is_refused_when_no_allow_list_is_configured(): void
    {
        config(['app.sso_allowed_client_ids' => []]);
        // The SSO must not even be asked: an empty allow-list refuses every raw token.
        $this->mock(AvarewaseClient::class)->shouldNotReceive('userInfo');
        $this->seedUserInfo('raw-token', ['sub' => 'abc', 'aud' => 'some-other-app']);

        $this->getJson('/api/user', ['Authorization' => 'Bearer raw-token'])->assertUnauthorized();
    }

    public function test_raw_sso_token_for_another_client_is_refused(): void
    {
        config(['app.sso_allowed_client_ids' => ['eftkad-web', 'combined-mobile']]);
        $this->seedUserInfo('raw-token', ['sub' => 'abc', 'aud' => 'finance-app', 'azp' => 'finance-app']);

        $this->getJson('/api/user', ['Authorization' => 'Bearer raw-token'])->assertUnauthorized();
    }

    public function test_raw_sso_token_without_any_audience_claim_is_refused(): void
    {
        config(['app.sso_allowed_client_ids' => ['eftkad-web']]);
        $this->seedUserInfo('raw-token', ['sub' => 'abc', 'email' => 'x@example.test']);

        $this->getJson('/api/user', ['Authorization' => 'Bearer raw-token'])->assertUnauthorized();
    }

    public function test_missing_token_is_refused(): void
    {
        config(['app.sso_allowed_client_ids' => ['eftkad-web']]);

        $this->getJson('/api/user')->assertUnauthorized();
    }
}
