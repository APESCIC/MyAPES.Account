<?php

namespace Tests\Feature;

use App\Core\Accounts\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductionUpgradePreflightTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://my.cloudron.apes.org.uk/openid';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://myaccount.myapes.me.uk',
            'myapes.directory.source' => 'oidc',
            'myapes.oidc.issuer' => self::ISSUER,
            'myapes.oidc.client_id' => 'oidc-client-id-canary',
            'myapes.oidc.client_secret' => 'oidc-client-secret-canary',
            'myapes.oidc.redirect_uri' => 'https://myaccount.myapes.me.uk/staff/auth/callback',
            'myapes.oidc.scopes' => ['openid', 'profile', 'email', 'groups'],
            'myapes.directory.required_groups' => [
                'myapesaccount.staff',
                'myapesaccount.admin',
                'myapesaccount.volunteer',
                'myapesaccount.student',
            ],
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://my.cloudron.apes.org.uk/.well-known/openid-configuration' => Http::response(
                $this->validMetadata(),
            ),
        ]);
    }

    public function test_production_style_preflight_accepts_an_oidc_app_role_administrator(): void
    {
        User::factory()
            ->accessLevel(User::ROLE_ADMIN)
            ->cloudronIdentity('oidc-subject-canary-production-upgrade')
            ->create([
                'email' => 'production-upgrade-super-person-canary@example.test',
                'directory_groups' => ['myapesaccount.admin'],
            ]);

        $exitCode = Artisan::call('myapes:authorization-preflight');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode, $output);
        $this->assertStringContainsString('Authorization schema: ok (phase_b)', $output);
        $this->assertStringContainsString('Directory groups: ok (4 groups)', $output);
        $this->assertStringContainsString('Eligible OIDC administrators: ok (1 users)', $output);
        $this->assertStringContainsString('Authorization preflight: ok', $output);
        $this->assertStringNotContainsString('oidc-client-secret-canary', $output);
    }

    /**
     * @return array<string, mixed>
     */
    private function validMetadata(): array
    {
        return [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER.'/auth',
            'token_endpoint' => self::ISSUER.'/token',
            'userinfo_endpoint' => self::ISSUER.'/me',
            'jwks_uri' => self::ISSUER.'/jwks',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic'],
            'id_token_signing_alg_values_supported' => ['RS256'],
            'scopes_supported' => ['openid', 'profile', 'email', 'groups'],
            'claims_supported' => ['sub', 'email', 'name', 'groups'],
        ];
    }
}
