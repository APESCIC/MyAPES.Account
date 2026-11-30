<?php

namespace Plugins\Tickets\Forms;

use App\Core\Forms\FormField;

/**
 * Canonical field list for the live Open a ticket form (#991).
 */
final class OpenTicketFieldCatalogue
{
    /**
     * Fields shown on the combined guest open-a-ticket form (the default public page).
     *
     * @return list<FormField>
     */
    public static function guestCombined(): array
    {
        return [
            new FormField('first_name', __('tickets::public.fields.first_name'), true),
            new FormField('last_name', __('tickets::public.fields.last_name'), true),
            new FormField('date_of_birth', __('tickets::public.fields.date_of_birth'), true),
            new FormField('email', __('tickets::public.fields.email'), true),
            new FormField('mobile_number', __('tickets::public.fields.mobile_number'), true),
            new FormField('address_line_1', __('tickets::public.fields.address_line_1'), true),
            new FormField('address_line_2', __('tickets::public.fields.address_line_2'), false),
            new FormField('town_city', __('tickets::public.fields.town_city'), true),
            new FormField('county', __('tickets::public.fields.county'), false),
            new FormField('postcode', __('tickets::public.fields.postcode'), true),
            new FormField('service', __('tickets::public.service_label'), true),
            new FormField('service_area', __('tickets::ui.index.blade.service_area'), true),
            new FormField(
                'sub_category',
                __('tickets::ui.index.blade.subcategory'),
                false,
                __('admin.forms.fields.conditional_cic_subcategory'),
            ),
            new FormField('priority', __('tickets::ui.index.blade.priority'), false),
            new FormField(
                'affected_website_key',
                __('tickets::ui.index.blade.affected_website'),
                false,
                __('admin.forms.fields.conditional_website'),
            ),
            new FormField('subject', __('tickets::ui.index.blade.subject'), true),
            new FormField('description', __('tickets::ui.index.blade.description'), true),
            new FormField('registration_consent', __('tickets::public.consent_legend'), true),
        ];
    }

    /**
     * @return list<FormField>
     */
    public static function signedIn(): array
    {
        $ticket = array_values(array_filter(
            self::guestCombined(),
            static fn (FormField $field): bool => ! in_array($field->name, [
                'first_name',
                'last_name',
                'date_of_birth',
                'email',
                'mobile_number',
                'address_line_1',
                'address_line_2',
                'town_city',
                'county',
                'postcode',
                'registration_consent',
            ], true),
        ));

        $ticket[] = new FormField(
            'attachments',
            __('admin.forms.fields.attachments'),
            false,
            __('admin.forms.fields.attachments_signed_in_only'),
        );

        return $ticket;
    }
}