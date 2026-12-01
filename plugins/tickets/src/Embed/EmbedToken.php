<?php

namespace Plugins\Tickets\Embed;

use App\Core\Embed\EmbedSessionToken;
use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Ticket embed session token. Delegates to the Core embed engine so v0.69.0
 * callers keep the same mint, parse and validFor API.
 */
final class EmbedToken
{
    public const TTL_SECONDS = EmbedSessionToken::TTL_SECONDS;

    public static function mint(TicketEmbedForm $form, string $origin): string
    {
        return EmbedSessionToken::mint($form, $origin);
    }

    /**
     * @return array{form_id: int, public_key: string, origin: string, exp: int}|null
     */
    public static function parse(?string $token): ?array
    {
        return EmbedSessionToken::parse($token);
    }

    public static function validFor(TicketEmbedForm $form, ?string $token, ?string $origin): bool
    {
        return EmbedSessionToken::validFor($form, $token, $origin);
    }
}
