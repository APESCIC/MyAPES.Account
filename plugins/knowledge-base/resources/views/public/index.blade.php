@extends('layouts.app')

@section('title', __('knowledge_base::ui.public.title').' | '.__('workspace.app_name'))
@section('meta_description', __('knowledge_base::ui.public.meta_description'))

@section('content')
    <div data-help-centre>
        <header class="page-heading">
            <p class="eyebrow">{{ __('knowledge_base::plugin.name') }}</p>
            <h1>{{ __('knowledge_base::ui.public.heading') }}</h1>
            <p class="muted">{{ __('knowledge_base::ui.public.intro') }}</p>
        </header>

        @include('knowledge_base::public._search-form', ['service' => $service, 'term' => ''])

        @if (! $hasArticles)
            <section class="panel">
                <p>{{ __('knowledge_base::ui.public.empty') }}</p>
            </section>
        @else
            @if ($categories->isNotEmpty())
                <section class="panel" aria-labelledby="kb-home-categories">
                    <h2 id="kb-home-categories">{{ __('knowledge_base::ui.public.categories') }}</h2>
                    <ul class="kb-card-list">
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ route('help-centre.categories.show', array_merge(['slug' => $category->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service))) }}">
                                    <strong>{{ $category->name }}</strong>
                                    @if ($category->description)
                                        <span class="muted">{{ $category->description }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($popular->isNotEmpty())
                <section class="panel" aria-labelledby="kb-home-popular">
                    <h2 id="kb-home-popular">{{ __('knowledge_base::ui.public.popular') }}</h2>
                    <ul>
                        @foreach ($popular as $article)
                            <li>
                                <a href="{{ route('help-centre.articles.show', array_merge(['slug' => $article->slug], app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service))) }}">
                                    {{ $article->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        <p class="panel muted">
            {{ __('knowledge_base::ui.public.still_need_help') }}
            @if (Route::has('tickets.public.index'))
                <a href="{{ route('tickets.public.index') }}">{{ __('knowledge_base::ui.public.open_ticket') }}</a>
            @endif
        </p>
    </div>
@endsection