<?php

namespace App\Services\Admin;

use App\Core\Accounts\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Forms hub audit entries with actor capacity (#999).
 */
final class FormHubAudit
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly FormHubAuthorization $authorization,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $event,
        ?User $actor,
        array $context = [],
        ?Model $auditable = null,
    ): void {
        $this->audit->record($event, $actor, $auditable, [
            'actor_capacity' => $this->authorization->auditActorCapacity($actor),
            ...$this->redact($context),
        ]);
    }

    /**
     * One embedding change, with before and after, and no keys or secrets (#1015).
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $context
     */
    public function recordChange(
        string $event,
        ?User $actor,
        array $before,
        array $after,
        array $context = [],
        ?Model $auditable = null,
    ): void {
        $this->record($event, $actor, [
            'before' => $before,
            'after' => $after,
            ...$context,
        ], $auditable);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function redact(array $payload): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            if (is_string($key) && $this->isSecretKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $out[$key] = $this->redact($value);

                continue;
            }

            if (is_string($value) && (str_starts_with($value, 'tef_') || str_starts_with($value, 'ref_'))) {
                continue;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    private function isSecretKey(string $key): bool
    {
        $normalised = strtolower($key);

        return in_array($normalised, [
            'public_key',
            'previous_public_key',
            'signing_secret',
            'secret',
            'token',
            'password',
            'embed_token',
            'embed_submit_token',
            'preview_token',
        ], true) || str_contains($normalised, 'secret') || str_contains($normalised, 'password');
    }
}