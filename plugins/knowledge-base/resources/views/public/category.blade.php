@extends('layouts.app')

@section('title', $category->name.' | '.__('knowledge_base::plugin.name'))

@section('content')
    <div data-help-centre>
        <nav class="kb-breadcrumbs" aria-label="{{ __('knowledge_base::ui.public.breadcrumbs') }}">
            <a href="{{ route('help-centre.index', app(\Plugins\KnowledgeBase\Support\HelpCentreService::class)->appendService($service)) }}">{{ __('knowledge_base::plugin.name') }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $category->name }}</span>
        </nav>

        <header class="page-heading">
            <h1>{{ $category->name }}</h1>
            @if ($category->description)
                <p class="muted">{{ $category->description }}</p>
            @endif
        </header>

        <section class="panel">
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
        </section>
    </div>
@endsection