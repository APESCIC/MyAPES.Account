<?php

namespace Tests\Unit;

use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectorySource;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\AuthReadinessException;
use App\Exceptions\DirectoryIdentityNotFound;
use App\Services\AuthReadinessChecker;
use App\Services\OidcClaimsGroupSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// LDAP and shadow source tests removed in v0.86.0 (#1036). Only OIDC is supported.
class DirectoryGroupSourceTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_container_binds_oidc_source(): void
    {
        config(['myapes.directory.source' => 'oidc']);
        $this->app->forgetInstance(DirectoryGroupSource::class);

        $this->assertInstanceOf(OidcClaimsGroupSource::class, $this->app->make(DirectoryGroupSource::class));
        $this->assertSame(DirectorySource::Oidc, DirectorySource::configured());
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
