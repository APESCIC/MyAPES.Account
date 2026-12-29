<?php

namespace Plugins\KnowledgeBase\View;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Plugins\KnowledgeBase\KnowledgeBaseAbilities;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;

final class TicketReplyKnowledgeBaseComposer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $user = auth()->user();

        if (! ($data['canCommentTicket'] ?? false)
            || ! ($data['canChooseVisibility'] ?? false)
            || ! $user instanceof User
            || ! Gate::forUser($user)->allows(KnowledgeBaseAbilities::VIEW)
            || ! app(KnowledgeBaseState::class)->enabled()) {
            return;
        }

        $ticket = $data['ticket'] ?? null;
        $suggestQuery = is_object($ticket) ? trim((string) ($ticket->subject ?? '')) : '';

        $view->with(
            'ticketKnowledgeBaseReplyTools',
            view('knowledge_base::staff.ticket-reply-tools', [
                'searchUrl' => route('knowledge-base.staff.articles.search'),
                'suggestUrl' => route('knowledge-base.staff.articles.suggest'),
                'suggestQuery' => $suggestQuery,
            ])->render(),
        );
    }
}