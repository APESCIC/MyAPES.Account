<?php

namespace Plugins\Tickets;

use Illuminate\Http\Request;

/**
 * Session draft of guest open-a-ticket fields so sign-in can return with values kept (#965).
 */
final class GuestOpenTicketDraft
{
    public const SESSION_KEY = 'guest_open_ticket_draft';

    /**
     * Field names stored in the session draft (no passwords).
     *
     * @var list<string>
     */
    public const FIELDS = [
        'service',
        'service_area',
        'sub_category',
        'affected_website_key',
        'priority',
        'subject',
        'description',
        'first_name',
        'last_name',
        'date_of_birth',
        'address_line_1',
        'address_line_2',
        'town_city',
        'county',
        'postcode',
        'mobile_number',
        'email',
        'registration_consent',
    ];

    /**
     * @return array<string, mixed>
     */
    public function get(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);

        return is_array($raw) ? $raw : [];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function put(Request $request, array $input): void
    {
        $draft = [];
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $input)) {
                continue;
            }
            $value = $input[$field];
            if (is_string($value) || is_int($value) || is_bool($value) || $value === null) {
                $draft[$field] = $value;
            }
        }

        $request->session()->put(self::SESSION_KEY, $draft);
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Prefer old() input, then session draft, then an optional default.
     */
    public function value(Request $request, string $field, mixed $default = null): mixed
    {
        if ($request->old($field) !== null) {
            return $request->old($field);
        }

        $draft = $this->get($request);

        return $draft[$field] ?? $default;
    }
}
