<?php

namespace Plugins\Tickets\Forms;

use App\Core\Forms\FormHubDetailsProvider;

final class TicketEmbedFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return str_starts_with($formKey, 'tickets.embed.');
    }

    public function fields(string $formKey): array
    {
        return array_values(array_filter(
            OpenTicketFieldCatalogue::guestCombined(),
            static fn ($field) => $field->name !== 'registration_consent',
        ));
    }
}