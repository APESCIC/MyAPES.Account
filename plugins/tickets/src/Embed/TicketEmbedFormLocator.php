<?php

namespace Plugins\Tickets\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\Contracts\EmbedFormLocator;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Resolves a ticket embed form from its public key.
 */
final class TicketEmbedFormLocator implements EmbedFormLocator
{
    public function findByPublicKey(string $publicKey): ?EmbeddableForm
    {
        return TicketEmbedForm::query()->where('public_key', $publicKey)->first();
    }
}
