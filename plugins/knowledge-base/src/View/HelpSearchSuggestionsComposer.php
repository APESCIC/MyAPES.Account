<?php

namespace Plugins\KnowledgeBase\View;

use Illuminate\View\View;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;

final class HelpSearchSuggestionsComposer
{
    public function compose(View $view): void
    {
        if (! app(KnowledgeBaseState::class)->enabled()) {
            return;
        }

        $view->with('kbHelpSearchSuggestionsUrl', route('help-centre.suggest'));
    }
}