<?php

namespace Plugins\Tickets\Forms;

use App\Core\Forms\FormHubDetailsProvider;

final class TicketOpenFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return $formKey === 'tickets.open-a-ticket';
    }

    public function fields(string $formKey): array
    {
        return OpenTicketFieldCatalogue::guestCombined();
    }
}