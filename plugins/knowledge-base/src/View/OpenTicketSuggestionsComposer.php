<?php

namespace Plugins\KnowledgeBase\View;

use Illuminate\View\View;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;

final class OpenTicketSuggestionsComposer
{
    public function compose(View $view): void
    {
        if (! app(KnowledgeBaseState::class)->enabled()) {
            return;
        }

        $view->with('kbSubjectSuggestionsUrl', route('help-centre.suggest'));
    }
}