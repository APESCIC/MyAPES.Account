<?php

namespace Plugins\Tickets\Contracts;

interface ChatTicketWriter
{
    /**
     * @param  array{user_id: int|null, name: string|null, email: string|null, subject: string, transcript: string, origin: string|null}  $chat
     */
    public function createFromChat(array $chat): int;
}
