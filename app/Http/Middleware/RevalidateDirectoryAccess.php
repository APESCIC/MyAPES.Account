<?php

namespace App\Http\Middleware;

use App\Contracts\OidcIdentityProvider;
use App\Core\Accounts\User;
use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\DirectorySource;
use App\Exceptions\DirectoryIdentityNotFound;
use App\Exceptions\DirectoryUnavailable;
use App\Exceptions\OidcProviderException;
use App\Exceptions\OidcTokenInvalidException;
use App\Http\Cookies\OidcReauthenticationCookie;
use App\Services\AuditLogger;
use App\Services\DirectoryRoleSynchronizer;
use App\Services\DirectoryUserSynchronizer;
use App\Services\SessionAuthorizationContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RevalidateDirectoryAccess
{
    public const SESSION_KEY = SessionAuthorizationContext::DIRECTORY_VALIDATED_AT_KEY;

    public function __construct(
        private readonly DirectoryGroupSource $directoryGroups,
        private readonly OidcIdentityProvider $identityProvider,
        private readonly DirectoryRoleSynchronizer $roles,
        private readonly SessionAuthorizationContext $authorizationContext,
        private readonly AuditLogger $auditLogger,
        private readonly OidcReauthenticationCookie $reauthenticationCookie,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || ! $this->requiresRevalidation($user)) {
            return $next($request);
        }

        if ($this->authorizationContext->permitsDirectoryRestricted(
            $request,
            $user,
        )) {
            return $next($request);
        }

        $source = DirectorySource::configured() ?? DirectorySource::Shadow;
        $identity = null;

        if ($source !== DirectorySource::Ldap) {
            $refreshToken = $request->session()->get(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY);

            if (! is_string($refreshToken) || trim($refreshToken) === '') {
                if ($source === DirectorySource::Oidc) {
                    return $this->revoke($request, $user, 'refresh_token_missing');
                }
            } else {
                try {
                    $identity = $this->identityProvider->refreshDirectoryIdentity($refreshToken);
                } catch (OidcTokenInvalidException) {
                    return $this->revoke($request, $user, 'invalid_grant');
                } catch (OidcProviderException) {
                    $this->auditLogger->record('auth.directory_unavailable', $user, $user, [
                        'reason' => 'oidc_provider_unavailable',
                    ]);

                    abort(503, __('auth.oidc.directory_unavailable'));
                }
            }
        }

        try {
            $groups = $this->directoryGroups->resolveByEmail($user->email, $identity);
        } catch (DirectoryIdentityNotFound) {
            return $this->revoke($request, $user, 'identity_not_found');
        } catch (DirectoryUnavailable) {
            $this->auditLogger->record('auth.directory_unavailable', $user, $user, [
                'reason' => 'directory_unavailable',
            ]);

            abort(503, __('auth.oidc.directory_unavailable'));
        }

        $result = $this->roles->synchronize($user, $groups);

        if (! $result->eligible) {
            if ($user->suspended_at === null) {
                $user->forceFill([
                    'suspended_at' => now(),
                    'suspended_by' => null,
                    'suspension_reason' => DirectoryUserSynchronizer::SUSPENSION_REASON_DIRECTORY_DISABLED,
                    'authorization_epoch' => (int) $user->authorization_epoch + 1,
                ]);
                $user->setRememberToken(Str::random(60));
                $user->save();
            }

            return $this->logoutAfterRevocation(
                $request,
                $user,
                $result->previousProtectedRole,
                'no_approved_group',
            );
        }

        if ($result->authorizationChanged) {
            $this->auditLogger->record('auth.directory_role_changed', $user, $user, [
                'from_role' => $result->previousProtectedRole,
                'to_role' => $result->protectedRole,
                'group_count' => count($groups),
            ]);
        }

        $user->refresh();
        $this->authorizationContext->recordCloudronOidc($request, $user);
        $request->setUserResolver(static fn (): User => $user);
        Auth::setUser($user);

        return $next($request);
    }

    private function requiresRevalidation(User $user): bool
    {
        if (! $user->hasDirectoryIdentity()
            || $this->authorizationContext->authenticationMethod(request())
                !== SessionAuthorizationContext::METHOD_CLOUDRON_OIDC) {
            return false;
        }

        if (app()->environment(['local', 'testing'])) {
            return (bool) config('myapes.directory.revalidate_in_local', false);
        }

        return true;
    }

    private function revoke(Request $request, User $user, string $reason): Response
    {
        $result = $this->roles->revoke($user);

        if ($user->suspended_at === null) {
            $user->forceFill([
                'suspended_at' => now(),
                'suspended_by' => null,
                'suspension_reason' => DirectoryUserSynchronizer::SUSPENSION_REASON_DIRECTORY_DISABLED,
                'authorization_epoch' => (int) $user->authorization_epoch + 1,
            ]);
            $user->setRememberToken(Str::random(60));
            $user->save();
        }

        return $this->logoutAfterRevocation(
            $request,
            $user,
            $result->previousProtectedRole,
            $reason,
        );
    }

    private function logoutAfterRevocation(
        Request $request,
        User $user,
        ?string $previousRole,
        string $reason,
    ): Response {
        $this->auditLogger->record('auth.directory_access_revoked', $user, $user, [
            'from_role' => $previousRole,
            'reason' => $reason,
        ]);

        $refreshToken = $request->session()->get(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY);
        $this->identityProvider->revokeRefreshToken(
            is_string($refreshToken) ? $refreshToken : null,
        );

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthenticated.'], 401)
                ->withCookie($this->reauthenticationCookie->mark());
        }

        return redirect()
            ->route('staff.login')
            ->withErrors(['staff' => 'Your Cloudron account no longer has MyAPES staff access.'])
            ->withCookie($this->reauthenticationCookie->mark());
    }
}
