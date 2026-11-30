<?php

namespace App\Services\Admin;

use App\Core\Accounts\AuditLog;
use Illuminate\Support\Collection;

/**
 * Recent audit entries for a form hub detail page (#994).
 */
final class FormHubHistoryService
{
    /**
     * @return Collection<int, AuditLog>
     */
    public function forForm(string $formKey, int $limit = 25): Collection
    {
        $embedId = str_starts_with($formKey, 'tickets.embed.')
            ? (int) substr($formKey, strlen('tickets.embed.'))
            : null;

        return AuditLog::query()
            ->latest('id')
            ->limit(500)
            ->get()
            ->filter(static function (AuditLog $row) use ($formKey, $embedId): bool {
                $context = $row->context ?? [];
                if (($context['source_form_key'] ?? null) === $formKey) {
                    return true;
                }
                if (($context['form_key'] ?? null) === $formKey) {
                    return true;
                }
                if ($embedId !== null && (int) ($context['ticket_embed_form_id'] ?? 0) === $embedId) {
                    return true;
                }

                return str_starts_with((string) ($row->event ?? ''), 'admin.forms.')
                    && (($context['ticket_embed_form_id'] ?? null) === $embedId);
            })
            ->take($limit)
            ->values();
    }
}