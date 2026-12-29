@extends('layouts.app')

@section('title', $article->title.' | '.__('knowledge_base::plugin.name'))

@section('content')
    <article data-help-centre>
        <nav class="kb-breadcrumbs" aria-label="{{ __('knowledge_base::ui.public.breadcrumbs') }}">
            <a href="{{ route('help-centre.index', app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service)) }}">{{ __('knowledge_base::plugin.name') }}</a>
            @if ($article->category)
                <span aria-hidden="true">/</span>
                <a href="{{ route('help-centre.categories.show', array_merge(['slug' => $article->category->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service))) }}">
                    {{ $article->category->name }}
                </a>
            @endif
            <span aria-hidden="true">/</span>
            <span>{{ $article->title }}</span>
        </nav>

        <header class="page-heading">
            <h1>{{ $article->title }}</h1>
            <p class="muted">
                {{ __('knowledge_base::ui.public.updated', ['date' => $article->updated_at->timezone(config('app.timezone'))->format('d/m/Y')]) }}
                · {{ __('knowledge_base::ui.public.reading_time', ['minutes' => $article->readingMinutes()]) }}
            </p>
        </header>

        <div class="panel">
            <x-rich-text :value="$article->body" />
        </div>

        <section class="panel" aria-labelledby="kb-feedback-heading">
            <h2 id="kb-feedback-heading">{{ __('knowledge_base::ui.public.feedback_heading') }}</h2>
            @if ($feedbackGiven ?? false)
                <p class="muted">{{ __('knowledge_base::ui.public.feedback_thanks') }}</p>
            @else
                <form method="post" action="{{ route('help-centre.articles.feedback', array_merge(['slug' => $article->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service ?? null))) }}">
                    @csrf
                    <p>{{ __('knowledge_base::ui.public.feedback_prompt') }}</p>
                    <div class="actions">
                        <button type="submit" name="helpful" value="yes">{{ __('knowledge_base::ui.public.feedback_yes') }}</button>
                        <button type="submit" name="helpful" value="no" class="button-secondary">{{ __('knowledge_base::ui.public.feedback_no') }}</button>
                    </div>
                </form>
            @endif
        </section>

        @if ($related->isNotEmpty())
            <section class="panel" aria-labelledby="kb-related">
                <h2 id="kb-related">{{ __('knowledge_base::ui.public.related') }}</h2>
                <ul>
                    @foreach ($related as $relatedArticle)
                        <li>
                            <a href="{{ route('help-centre.articles.show', array_merge(['slug' => $relatedArticle->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service))) }}">
                                {{ $relatedArticle->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p class="panel muted">
            {{ __('knowledge_base::ui.public.still_need_help') }}
            @if (Route::has('tickets.public.index'))
                <a href="{{ route('tickets.public.index') }}">{{ __('knowledge_base::ui.public.open_ticket') }}</a>
            @endif
        </p>
    </article>
@endsection