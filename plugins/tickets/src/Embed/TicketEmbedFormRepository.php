<?php

namespace Plugins\Tickets\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormRepository;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Hub keys tickets.embed.{id} and public keys tef_*.
 */
final class TicketEmbedFormRepository implements EmbedFormRepository
{
    public function findByFormKey(string $formKey): ?EmbeddableForm
    {
        if ($formKey === 'tickets.open-a-ticket') {
            return TicketEmbedForm::openTicketEmbed();
        }

        if (! str_starts_with($formKey, 'tickets.embed.')) {
            return null;
        }

        $id = (int) substr($formKey, strlen('tickets.embed.'));

        return $id > 0 ? TicketEmbedForm::query()->find($id) : null;
    }

    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        if (! str_starts_with($publicKey, 'tef_')) {
            return null;
        }

        return TicketEmbedForm::query()->where('public_key', $publicKey)->first();
    }
}
