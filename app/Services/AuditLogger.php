<?php

namespace App\Services;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Keys that must never land in audit context (OIDC tokens, secrets, group lists, claims).
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'access_token',
        'authorization_code',
        'claims',
        'client_secret',
        'code',
        'code_verifier',
        'groups',
        'id_token',
        'nonce',
        'password',
        'refresh_token',
        'secret',
        'token',
    ];

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $event,
        ?User $actor = null,
        ?Model $auditable = null,
        array $context = []
    ): void {
        AuditLog::create([
            'user_id' => $actor?->id,
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'context' => $this->redact($context),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function redact(array $context): array
    {
        $out = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $out[$key] = $this->redact($value);

                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }
}
