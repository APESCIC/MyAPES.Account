<?php

namespace App\Services\Admin;

use App\Core\Accounts\AuditLog;
use Illuminate\Support\Collection;

/**
 * Recent audit entries for a form hub detail page (#999).
 */
final class FormHubHistoryService
{
    private const LIMIT = 50;

    /**
     * @return Collection<int, AuditLog>
     */
    public function forForm(string $formKey, int $limit = self::LIMIT): Collection
    {
        $embedId = str_starts_with($formKey, 'tickets.embed.')
            ? (int) substr($formKey, strlen('tickets.embed.'))
            : null;
        $recruitmentFormId = str_starts_with($formKey, 'recruitment.form.')
            ? (int) substr($formKey, strlen('recruitment.form.'))
            : null;

        return AuditLog::query()
            ->with('user:id,name')
            ->where(function ($query) use ($formKey, $embedId, $recruitmentFormId): void {
                $query->where('event', 'like', 'admin.forms.%')
                    ->where(function ($inner) use ($formKey, $embedId, $recruitmentFormId): void {
                        $inner->where('context->form_key', $formKey)
                            ->orWhere('context->source_form_key', $formKey);
                        if ($embedId !== null) {
                            $inner->orWhere('context->ticket_embed_form_id', $embedId);
                        }
                        if ($recruitmentFormId !== null) {
                            $inner->orWhere('context->recruitment_form_id', $recruitmentFormId);
                        }
                    });
            })
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}