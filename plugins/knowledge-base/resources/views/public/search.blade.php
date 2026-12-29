@extends('layouts.app')

@section('title', __('knowledge_base::ui.public.search_results').' | '.__('knowledge_base::plugin.name'))

@section('content')
    <div data-help-centre>
        <header class="page-heading">
            <p class="eyebrow"><a href="{{ route('help-centre.index', app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service)) }}">{{ __('knowledge_base::plugin.name') }}</a></p>
            <h1>{{ __('knowledge_base::ui.public.search_results') }}</h1>
        </header>

        @include('knowledge_base::public._search-form', ['service' => $service, 'term' => $term])

        <section class="panel" aria-labelledby="kb-search-results">
            <h2 id="kb-search-results" class="sr-only">{{ __('knowledge_base::ui.public.results') }}</h2>
            @if ($term === '')
                <p class="muted">{{ __('knowledge_base::ui.public.search_prompt') }}</p>
            @elseif ($articles->isEmpty())
                <p class="muted">{{ __('knowledge_base::ui.public.no_results') }}</p>
            @else
                <ul>
                    @foreach ($articles as $article)
                        <li>
                            <a href="{{ route('help-centre.articles.show', array_merge(['slug' => $article->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service))) }}">
                                {{ $article->title }}
                            </a>
                            <p class="muted">{{ $article->excerpt() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection