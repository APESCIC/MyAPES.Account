<?php

namespace Tests\Unit;

use App\Core\Accounts\AuditLog;
use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectorySource;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\AuthReadinessException;
use App\Exceptions\DirectoryIdentityNotFound;
use App\Services\AuditLogger;
use App\Services\AuthReadinessChecker;
use App\Services\LdapGroupSource;
use App\Services\OidcClaimsGroupSource;
use App\Services\ShadowDirectoryGroupSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeLdapUserResolver;
use Tests\TestCase;

class DirectoryGroupSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_ldap_source_uses_directory_profile(): void
    {
        $ldap = new FakeLdapUserResolver;
        $ldap->groups = ['myapesaccount.staff'];

        $source = new LdapGroupSource($ldap);
        $profile = $source->profileForEmail('staff@example.com');

        $this->assertSame(['myapesaccount.staff'], $profile->groups);
    }

    public function test_oidc_source_reads_managed_groups_from_claims(): void
    {
        $source = new OidcClaimsGroupSource;
        $identity = new OidcIdentity(
            subject: 'staff',
            email: 'staff@example.com',
            name: 'Staff Example',
            groups: ['myapesaccount.staff', 'intranet.admin', 'myapesaccount.staff'],
        );

        $profile = $source->profileForEmail('staff@example.com', $identity);

        $this->assertSame(['myapesaccount.staff'], $profile->groups);
        $this->assertSame('Staff Example', $profile->name);
    }

    public function test_oidc_source_fails_closed_when_groups_claim_is_missing(): void
    {
        $source = new OidcClaimsGroupSource;
        $identity = new OidcIdentity(
            subject: 'staff',
            email: 'staff@example.com',
            name: 'Staff Example',
            groups: [],
        );

        $this->expectException(DirectoryIdentityNotFound::class);
        $source->profileForEmail('staff@example.com', $identity);
    }

    public function test_shadow_source_keeps_ldap_groups_and_audits_mismatch_counts_only(): void
    {
        $ldap = new FakeLdapUserResolver;
        $ldap->groups = ['myapesaccount.staff', 'myapesaccount.admin'];

        $source = new ShadowDirectoryGroupSource(
            new LdapGroupSource($ldap),
            new OidcClaimsGroupSource,
            app(AuditLogger::class),
        );

        $identity = new OidcIdentity(
            subject: 'staff',
            email: 'staff@example.com',
            name: 'Staff Example',
            groups: ['myapesaccount.staff'],
        );

        $profile = $source->profileForEmail('staff@example.com', $identity);

        $this->assertEqualsCanonicalizing(['myapesaccount.staff', 'myapesaccount.admin'], $profile->groups);

        $audit = AuditLog::query()->where('event', 'auth.directory_shadow_mismatch')->first();
        $this->assertNotNull($audit);
        $this->assertSame(2, $audit->context['ldap_group_count'] ?? null);
        $this->assertSame(1, $audit->context['oidc_group_count'] ?? null);
        $this->assertSame(1, $audit->context['only_in_ldap_count'] ?? null);
        $this->assertSame(0, $audit->context['only_in_oidc_count'] ?? null);
        $this->assertArrayNotHasKey('email', $audit->context);
        $this->assertArrayNotHasKey('groups', $audit->context);
    }

    public function test_container_binds_each_configured_source(): void
    {
        foreach ([
            'ldap' => LdapGroupSource::class,
            'oidc' => OidcClaimsGroupSource::class,
            'shadow' => ShadowDirectoryGroupSource::class,
        ] as $value => $expected) {
            config(['myapes.directory.source' => $value]);
            $this->app->forgetInstance(DirectoryGroupSource::class);

            $this->assertInstanceOf($expected, $this->app->make(DirectoryGroupSource::class));
            $this->assertSame(DirectorySource::from($value), DirectorySource::configured());
        }
    }

    public function test_unknown_directory_source_fails_readiness_closed(): void
    {
        config(['myapes.directory.source' => 'scim']);

        try {
            app(AuthReadinessChecker::class)->check();
            $this->fail('Expected AuthReadinessException.');
        } catch (AuthReadinessException $exception) {
            $this->assertSame('directory_source', $exception->check);
            $this->assertSame('unknown_value', $exception->reason);
        }
    }
}
