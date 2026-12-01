<?php

namespace Tests\Feature\Forms\Concerns;

use App\Core\BotProtection\BotProtection;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmitToken;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Plugins\Tickets\Models\TicketEmbedForm;

trait InteractsWithEmbedForms
{
    protected function embedOrigin(): string
    {
        return 'https://www.apes.org.uk';
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeLiveEmbed(array $overrides = []): TicketEmbedForm
    {
        return TicketEmbedForm::query()->create(array_merge([
            'name' => 'Website form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => [$this->embedOrigin(), 'https://www.example.org'],
            'honeypot_enabled' => true,
            'min_fill_enabled' => true,
            'policy_version' => '2026-11',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function embedPayload(TicketEmbedForm $form, string $origin, array $overrides = []): array
    {
        $payload = array_merge([
            'parent_origin' => $origin,
            'first_name' => 'Guest',
            'last_name' => 'User',
            'date_of_birth' => '14/03/1990',
            'email' => 'guest@example.com',
            'mobile_number' => '+447700900123',
            'address_line_1' => '10 High Street',
            'town_city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'service' => 'shelter-rescue',
            'service_area' => 'adoption',
            'priority' => 'medium',
            'subject' => 'Need help',
            'description' => 'Please call me about adoption.',
            'registration_consent' => '1',
            BotProtection::HONEYPOT_FIELD => '',
            BotProtection::STARTED_FIELD => Crypt::encryptString((string) now()->subSeconds(5)->getTimestamp()),
        ], $overrides);

        if (! array_key_exists('embed_token', $overrides)) {
            $payload['embed_token'] = EmbedSessionToken::mint($form, $origin);
        }

        if (! array_key_exists('embed_submit_token', $overrides)) {
            $payload['embed_submit_token'] = EmbedSubmitToken::mint($form, $origin);
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function postEmbed(TicketEmbedForm $form, array $payload, ?string $originHeader = null): TestResponse
    {
        return $this->withHeader('Origin', $originHeader ?? (string) ($payload['parent_origin'] ?? $this->embedOrigin()))
            ->post(route('embed.forms.store', $form->public_key), $payload);
    }
}
