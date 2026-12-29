@extends('layouts.app')

@section('title', ($article->exists ? __('knowledge_base::ui.admin.edit_article') : __('knowledge_base::ui.admin.new_article')).' | '.__('knowledge_base::plugin.name'))

@section('content')
    <div class="panel" data-kb-article-form>
        <header class="page-heading">
            <p class="eyebrow"><a href="{{ route('admin.knowledge-base.index') }}">{{ __('knowledge_base::plugin.name') }}</a></p>
            <h1>{{ $article->exists ? __('knowledge_base::ui.admin.edit_article') : __('knowledge_base::ui.admin.new_article') }}</h1>
        </header>

        @if ($article->exists && $article->isPublished())
            <p class="kb-public-link muted">
                {{ __('knowledge_base::ui.admin.public_url_copied') }}
                <code>{{ route('help-centre.articles.show', $article->slug) }}</code>
            </p>
        @endif

        @if ($article->exists)
            <p class="kb-article-meta muted">
                {{ __('knowledge_base::ui.admin.fields.status') }}: {{ $article->statusLabel() }}
                @if ($article->published_at)
                    · {{ __('knowledge_base::ui.admin.published_at', ['date' => $article->published_at->timezone(config('app.timezone'))->format('d/m/Y')]) }}
                @endif
            </p>
            <p class="actions kb-article-actions">
                @if ($article->status !== \Plugins\KnowledgeBase\Models\KnowledgeBaseArticle::STATUS_PUBLISHED)
                    <form method="post" action="{{ route('admin.knowledge-base.articles.publish', $article) }}" class="inline">
                        @csrf
                        <button type="submit">{{ __('knowledge_base::ui.admin.publish') }}</button>
                    </form>
                @endif
                @if ($article->status !== \Plugins\KnowledgeBase\Models\KnowledgeBaseArticle::STATUS_ARCHIVED)
                    <form method="post" action="{{ route('admin.knowledge-base.articles.archive', $article) }}" class="inline">
                        @csrf
                        <button type="submit" class="button-secondary">{{ __('knowledge_base::ui.admin.archive') }}</button>
                    </form>
                @endif
                @if ($article->status === \Plugins\KnowledgeBase\Models\KnowledgeBaseArticle::STATUS_ARCHIVED)
                    <form method="post" action="{{ route('admin.knowledge-base.articles.restore', $article) }}" class="inline">
                        @csrf
                        <button type="submit">{{ __('knowledge_base::ui.admin.restore_draft') }}</button>
                    </form>
                @endif
            </p>
        @endif

        <form method="post"
              action="{{ $article->exists ? route('admin.knowledge-base.articles.update', $article) : route('admin.knowledge-base.articles.store') }}"
              class="stacked-form">
            @csrf
            @if ($article->exists)
                @method('PUT')
            @endif

            <label for="kb-title">{{ __('knowledge_base::ui.admin.fields.title') }}</label>
            <input id="kb-title" name="title" type="text" maxlength="200" required value="{{ old('title', $article->title) }}">

            <label for="kb-summary">{{ __('knowledge_base::ui.admin.fields.summary') }}</label>
            <textarea id="kb-summary" name="summary" maxlength="300" rows="2">{{ old('summary', $article->summary) }}</textarea>

            <label for="kb-body">{{ __('knowledge_base::ui.admin.fields.body') }}</label>
            <x-rich-text-editor name="body" :value="old('body', $bodyForEditor ?? $article->body)" required />

            <label for="kb-keywords">{{ __('knowledge_base::ui.admin.fields.keywords') }}</label>
            <input id="kb-keywords" name="keywords" type="text" maxlength="500" value="{{ old('keywords', $article->keywords) }}">
            <p class="help">{{ __('knowledge_base::ui.admin.fields.keywords_help') }}</p>

            <label for="kb-service">{{ __('knowledge_base::ui.admin.fields.service') }}</label>
            <select id="kb-service" name="service" required>
                @foreach ($services as $service)
                    <option value="{{ $service }}" @selected(old('service', $article->service) === $service)>
                        {{ __("knowledge_base::ui.services.{$service}") }}
                    </option>
                @endforeach
            </select>

            <label for="kb-category">{{ __('knowledge_base::ui.admin.fields.category') }}</label>
            <select id="kb-category" name="knowledge_base_category_id">
                <option value="">{{ __('knowledge_base::ui.admin.uncategorised') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('knowledge_base_category_id', $article->knowledge_base_category_id) === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <label for="kb-sort">{{ __('knowledge_base::ui.admin.fields.sort_order') }}</label>
            <input id="kb-sort" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $article->sort_order) }}">

            <div class="actions">
                <button type="submit">{{ __('knowledge_base::ui.admin.save_article') }}</button>
                <a class="button-link" href="{{ route('admin.knowledge-base.index') }}">{{ __('knowledge_base::ui.admin.back_to_list') }}</a>
            </div>
        </form>

        @if ($article->exists && $article->body)
            <section class="kb-preview panel" aria-labelledby="kb-preview-heading">
                <h2 id="kb-preview-heading">{{ __('knowledge_base::ui.admin.preview') }}</h2>
                <x-rich-text :value="$article->body" />
            </section>
        @endif
    </div>
@endsection