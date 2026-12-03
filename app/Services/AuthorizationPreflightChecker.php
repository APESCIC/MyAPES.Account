<?php

namespace App\Services;

use App\Core\Accounts\User;
use App\Exceptions\AuthorizationLifecycleException;
use App\Exceptions\AuthReadinessException;
use App\Support\AccessCompatibilityDatabaseGuard;
use App\Support\AuthorizationCompatibilityDatabaseGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// External directory path removed in v0.86.0 (#1036). Only OIDC is supported.
class AuthorizationPreflightChecker
{
    public function __construct(
        private readonly AccessCompatibilityDatabaseGuard $phaseAGuard,
        private readonly AuthorizationCompatibilityDatabaseGuard $phaseBGuard,
        private readonly AuthReadinessChecker $authReadiness,
        private readonly AuthorizationPhaseBSchemaInspector $phaseBSchema,
    ) {}

    /**
     * @return array{
     *     phase: string,
     *     users: int,
     *     groups: int,
     *     administrators: int
     * }
     */
    public function check(): array
    {
        if (! in_array(
            DB::connection()->getDriverName(),
            ['sqlite', 'mysql'],
            true,
        )) {
            throw new AuthorizationLifecycleException('database_driver');
        }

        $users = DB::table('users')->count();
        $phase = Schema::hasColumn('users', 'role')
            ? $this->checkPhaseA()
            : $this->checkPhaseB();

        try {
            $groups = $this->authReadiness->check();
        } catch (AuthReadinessException $exception) {
            $check = str_starts_with($exception->check, 'oidc_')
                ? 'oidc_readiness'
                : 'directory_readiness';

            throw new AuthorizationLifecycleException(
                $check,
                "{$exception->check}:{$exception->reason}",
            );
        }

        $administrators = $this->eligibleOidcAdministrators();

        return [
            'phase' => $phase,
            'users' => $users,
            'groups' => $groups,
            'administrators' => $administrators,
        ];
    }

    private function checkPhaseA(): string
    {
        if (! Schema::hasColumns('users', [
            'identity_type',
            'legacy_access_level',
            'role',
        ])
            || ! $this->phaseAGuard->isInstalled()
            || $this->phaseBGuard->isInstalled()
            || DB::table('users')
                ->where(static function ($query): void {
                    $query
                        ->whereNull('role')
                        ->orWhereNull('legacy_access_level')
                        ->orWhereColumn('role', '<>', 'legacy_access_level');
                })
                ->exists()) {
            throw new AuthorizationLifecycleException('authorization_schema');
        }

        return 'phase_a';
    }

    private function checkPhaseB(): string
    {
        $this->phaseBSchema->assertReady();

        return 'phase_b';
    }

    private function eligibleOidcAdministrators(): int
    {
        // External directory path removed in v0.86.0 (#1036).
        // Phase B counts Spatie app roles. Phase A (before authorization tables)
        // counts administrators from legacy_access_level (kept in sync with the
        // transitional column; never query users.role directly — contract test).
        if (Schema::hasColumn('users', 'legacy_access_level')
            && ! $this->phaseBGuard->isInstalled()) {
            return $this->eligibleOidcAdministratorsFromLegacyAccessLevel();
        }

        return $this->eligibleOidcAdministratorsFromAppRoles();
    }

    private function eligibleOidcAdministratorsFromLegacyAccessLevel(): int
    {
        $query = DB::table('users')
            ->where('legacy_access_level', User::ROLE_ADMIN)
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''");

        if (Schema::hasColumn('users', 'suspended_at')) {
            $query->whereNull('suspended_at');
        }

        $eligible = $query->count();

        if ($eligible < 1) {
            throw new AuthorizationLifecycleException(
                'administrator_unavailable',
            );
        }

        return $eligible;
    }

    private function eligibleOidcAdministratorsFromAppRoles(): int
    {
        // OIDC mode: count linked administrators from the Spatie protected role,
        // not scalar access-level helpers.
        $query = User::query()
            ->whereNotNull('oidc_sub')
            ->whereRaw("TRIM(oidc_sub) <> ''")
            ->whereHas(
                'roles',
                static fn ($roles) => $roles->where('name', AuthorizationProfile::ROLE_ADMINISTRATOR),
            );

        if (Schema::hasColumn('users', 'suspended_at')) {
            $query->whereNull('suspended_at');
        }

        $eligible = $query->count();

        if ($eligible < 1) {
            throw new AuthorizationLifecycleException(
                'administrator_unavailable',
            );
        }

        return $eligible;
    }
}
