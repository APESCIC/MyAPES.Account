<?php

namespace Plugins\Tickets\Support;

use Illuminate\Support\Facades\DB;
use Plugins\Tickets\Contracts\ChatTicketWriter;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\TicketCategoryResolver;
use Plugins\Tickets\TicketServiceConfiguration;
use RuntimeException;

final class ChatTicketWriterService implements ChatTicketWriter
{
    public function __construct(
        private readonly TicketServiceConfiguration $ticketServices,
        private readonly TicketCategoryResolver $categories,
    ) {}

    public function createFromChat(array $chat): int
    {
        [$serviceArea, $subCategory] = $this->defaultCategory();

        return DB::transaction(function () use ($chat, $serviceArea, $subCategory): int {
            $ticket = SupportTicket::query()->create([
                'service_area' => $serviceArea,
                'sub_category' => $subCategory,
                'affected_website_key' => null,
                'subject' => $chat['subject'],
                'priority' => 'medium',
                'description' => $chat['transcript'],
                'sub_core_key' => 'apes-cic',
                'user_id' => $chat['user_id'],
                'guest_name' => $chat['user_id'] === null ? $chat['name'] : null,
                'guest_email' => $chat['user_id'] === null && is_string($chat['email'])
                    ? strtolower(trim($chat['email']))
                    : null,
                'embed_source_origin' => $chat['origin'],
                'status' => 'open',
            ]);

            if ($chat['user_id'] !== null) {
                $ticket->messages()->create([
                    'user_id' => $chat['user_id'],
                    'message' => 'Ticket created.',
                    'is_staff_note' => false,
                ]);

                $ticket->messages()->create([
                    'user_id' => $chat['user_id'],
                    'message' => $chat['transcript'],
                    'is_staff_note' => false,
                ]);
            }

            return (int) $ticket->id;
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function defaultCategory(): array
    {
        $service = $this->ticketServices->for('apes-cic');

        foreach ($this->categories->serviceAreas('apes-cic') as $area) {
            if (($area['key'] ?? '') !== 'other') {
                continue;
            }

            foreach ($area['subcategories'] ?? [] as $sub) {
                $subKey = (string) ($sub['key'] ?? '');
                if ($subKey === 'general_support' && ! ($sub['archived'] ?? false)) {
                    return ['other', 'general_support'];
                }
            }
        }

        foreach ($this->categories->serviceAreas('apes-cic') as $area) {
            $areaKey = (string) ($area['key'] ?? '');
            if ($areaKey === '' || ! in_array($areaKey, $service->serviceAreas, true)) {
                continue;
            }

            foreach ($area['subcategories'] ?? [] as $sub) {
                $subKey = (string) ($sub['key'] ?? '');
                if ($subKey === '' || ($sub['archived'] ?? false) || ($sub['requires_website'] ?? false)) {
                    continue;
                }

                return [$areaKey, $subKey];
            }
        }

        throw new RuntimeException('No APES CIC ticket category is available for live chat.');
    }
}
