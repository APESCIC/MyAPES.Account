<div
    class="kb-insert-article"
    data-kb-insert-article
    data-kb-search-url="{{ $searchUrl }}"
    data-kb-suggest-url="{{ $suggestUrl }}"
    data-kb-suggest-query="{{ $suggestQuery }}"
>
    <button type="button" class="button-secondary" data-kb-insert-trigger>{{ __('knowledge_base::ui.staff.insert_article') }}</button>

    <div class="kb-insert-popover" data-kb-insert-popover hidden>
        <label for="kb-insert-search">{{ __('knowledge_base::ui.staff.search_articles') }}</label>
        <input id="kb-insert-search" type="search" data-kb-insert-search autocomplete="off">
        <ul data-kb-insert-results role="listbox" aria-label="{{ __('knowledge_base::ui.staff.search_articles') }}"></ul>
        <p class="muted" data-kb-insert-empty hidden>{{ __('knowledge_base::ui.staff.no_articles') }}</p>
    </div>

    <aside class="kb-suggested" data-kb-suggested aria-labelledby="kb-suggested-heading">
        <h3 id="kb-suggested-heading">{{ __('knowledge_base::ui.staff.suggested_heading') }}</h3>
        <ul data-kb-suggested-list></ul>
    </aside>
</div>