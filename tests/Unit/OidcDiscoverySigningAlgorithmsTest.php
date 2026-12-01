<?php

namespace Tests\Unit;

use App\Exceptions\AuthReadinessException;
use App\Services\OidcDiscoveryValidator;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OidcDiscoverySigningAlgorithmsTest extends TestCase
{
    private const ISSUER = 'https://my.cloudron.apes.org.uk/openid';

    private const DISCOVERY = 'https://my.cloudron.apes.org.uk/.well-known/openid-configuration';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    #[DataProvider('acceptedAlgorithmsProvider')]
    public function test_discovery_accepts_rs256_or_eddsa(array $algorithms): void
    {
        Http::fake([
            self::DISCOVERY => Http::response($this->metadata($algorithms)),
        ]);

        $metadata = app(OidcDiscoveryValidator::class)->validate(self::ISSUER);

        $this->assertSame($algorithms, $metadata['id_token_signing_alg_values_supported']);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function acceptedAlgorithmsProvider(): iterable
    {
        yield 'RS256 only' => [['RS256']];
        yield 'EdDSA only' => [['EdDSA']];
        yield 'both' => [['RS256', 'EdDSA']];
    }

    public function test_discovery_rejects_none_even_when_rs256_is_listed(): void
    {
        Http::fake([
            self::DISCOVERY => Http::response($this->metadata(['none', 'RS256'])),
        ]);

        try {
            app(OidcDiscoveryValidator::class)->validate(self::ISSUER);
            $this->fail('Expected AuthReadinessException.');
        } catch (AuthReadinessException $exception) {
            $this->assertSame('oidc_discovery', $exception->check);
            $this->assertSame('signing_alg_none_rejected', $exception->reason);
        }
    }

    public function test_discovery_rejects_unaccepted_signing_algorithms(): void
    {
        Http::fake([
            self::DISCOVERY => Http::response($this->metadata(['HS256'])),
        ]);

        try {
            app(OidcDiscoveryValidator::class)->validate(self::ISSUER);
            $this->fail('Expected AuthReadinessException.');
        } catch (AuthReadinessException $exception) {
            $this->assertSame('oidc_discovery', $exception->check);
            $this->assertSame('signing_alg_unaccepted', $exception->reason);
        }
    }

    /**
     * @param  list<string>  $algorithms
     * @return array<string, mixed>
     */
    private function metadata(array $algorithms): array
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
            'id_token_signing_alg_values_supported' => $algorithms,
            'scopes_supported' => ['openid', 'profile', 'email'],
        ];
    }
}
