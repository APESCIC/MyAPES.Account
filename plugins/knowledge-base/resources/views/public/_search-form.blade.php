@php($helpCentre = app(\Plugins\KnowledgeBase\Support\HelpCentreService::class))
<form method="get" action="{{ route('help-centre.search', $helpCentre->appendService($service ?? null)) }}" class="kb-search-form" role="search">
    <label for="kb-search-q">{{ __('knowledge_base::ui.public.search_label') }}</label>
    <div class="actions">
        <input id="kb-search-q" name="q" type="search" value="{{ $term ?? '' }}" autocomplete="off">
        <button type="submit">{{ __('knowledge_base::ui.public.search') }}</button>
    </div>
</form>