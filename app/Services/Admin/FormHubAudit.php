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
            ...$context,
        ]);
    }
}