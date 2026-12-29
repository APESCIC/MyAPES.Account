@extends('layouts.app')

@section('title', __('knowledge_base::plugin.name').' | '.__('workspace.app_name'))

@section('content')
    <div data-kb-admin>
        <header class="page-heading">
            <div>
                <p class="eyebrow">{{ __('knowledge_base::plugin.name') }}</p>
                <h1>{{ __('knowledge_base::ui.admin.heading') }}</h1>
                <p>{{ __('knowledge_base::ui.admin.intro') }}</p>
            </div>
            <p class="actions">
                <a class="button" href="{{ route('admin.knowledge-base.articles.create') }}">{{ __('knowledge_base::ui.admin.new_article') }}</a>
            </p>
        </header>

        <div class="kb-admin-layout">
            <aside class="panel kb-categories" aria-labelledby="kb-categories-heading">
                <h2 id="kb-categories-heading">{{ __('knowledge_base::ui.admin.categories') }}</h2>
                <nav aria-label="{{ __('knowledge_base::ui.admin.categories') }}">
                    <ul class="kb-category-list">
                        <li>
                            <a href="{{ route('admin.knowledge-base.index', request()->except('category')) }}"
                               @if(($filters['category'] ?? '') === '') aria-current="page" @endif>
                                {{ __('knowledge_base::ui.admin.all_categories') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.knowledge-base.index', array_merge(request()->except('category'), ['category' => 'none'])) }}"
                               @if(($filters['category'] ?? '') === 'none') aria-current="page" @endif>
                                {{ __('knowledge_base::ui.admin.uncategorised') }}
                            </a>
                        </li>
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ route('admin.knowledge-base.index', array_merge(request()->except('category'), ['category' => $category->id])) }}"
                                   @if((string) ($filters['category'] ?? '') === (string) $category->id) aria-current="page" @endif>
                                    {{ $category->name }}
                                    <span class="muted">({{ $category->articles_count }})</span>
                                </a>
                                <form method="post" action="{{ route('admin.knowledge-base.categories.move', $category) }}" class="kb-inline-actions">
                                    @csrf
                                    <button type="submit" name="direction" value="up" class="button-link" title="{{ __('knowledge_base::ui.admin.move_up') }}">↑</button>
                                    <button type="submit" name="direction" value="down" class="button-link" title="{{ __('knowledge_base::ui.admin.move_down') }}">↓</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <details class="kb-new-category">
                    <summary>{{ __('knowledge_base::ui.admin.add_category') }}</summary>
                    <form method="post" action="{{ route('admin.knowledge-base.categories.store') }}" class="stacked-form">
                        @csrf
                        <label for="kb-new-category-name">{{ __('knowledge_base::ui.admin.fields.category_name') }}</label>
                        <input id="kb-new-category-name" name="name" type="text" maxlength="120" required>
                        <label for="kb-new-category-description">{{ __('knowledge_base::ui.admin.fields.category_description') }}</label>
                        <input id="kb-new-category-description" name="description" type="text" maxlength="255">
                        <button type="submit">{{ __('knowledge_base::ui.admin.save_category') }}</button>
                    </form>
                </details>
            </aside>

            <h2 id="kb-status-summary" class="sr-only">{{ __('knowledge_base::ui.admin.status_summary') }}</h2>
            <p class="kb-status-chips" aria-labelledby="kb-status-summary">
                @foreach ($statuses as $status)
                    <span>{{ __("knowledge_base::ui.statuses.{$status}") }}: {{ (int) ($statusCounts[$status] ?? 0) }}</span>
                @endforeach
            </p>

            <form method="get" action="{{ route('admin.knowledge-base.index') }}" class="panel kb-filters">
                @if (($filters['category'] ?? '') !== '')
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                @endif
                <label for="kb-q">{{ __('knowledge_base::ui.admin.filters.search') }}</label>
                <input id="kb-q" name="q" type="search" value="{{ $filters['q'] }}">

                <label for="kb-status">{{ __('knowledge_base::ui.admin.filters.status') }}</label>
                <select id="kb-status" name="status">
                    <option value="">{{ __('knowledge_base::ui.admin.filters.any') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __("knowledge_base::ui.statuses.{$status}") }}</option>
                    @endforeach
                </select>

                <label for="kb-service">{{ __('knowledge_base::ui.admin.filters.service') }}</label>
                <select id="kb-service" name="service">
                    <option value="">{{ __('knowledge_base::ui.admin.filters.any') }}</option>
                    @foreach ($services as $service)
                        <option value="{{ $service }}" @selected($filters['service'] === $service)>{{ __("knowledge_base::ui.services.{$service}") }}</option>
                    @endforeach
                </select>

                <div class="actions">
                    <button type="submit">{{ __('admin.access.apply_filters') }}</button>
                    <a class="button-link" href="{{ route('admin.knowledge-base.index') }}">{{ __('admin.access.clear_filters') }}</a>
                </div>
            </form>

            <section class="panel" aria-labelledby="kb-articles-heading">
                <h2 id="kb-articles-heading">{{ __('knowledge_base::ui.admin.articles') }}</h2>
                @if ($articles->isEmpty())
                    <p class="muted">{{ __('knowledge_base::ui.admin.empty') }}</p>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('knowledge_base::ui.admin.fields.title') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.fields.category') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.fields.status') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.fields.service') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.stats_views') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.stats_helpful') }}</th>
                                <th scope="col">{{ __('knowledge_base::ui.admin.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($articles as $article)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.knowledge-base.articles.edit', $article) }}">{{ $article->title }}</a>
                                    </td>
                                    <td>{{ $article->category?->name ?? __('knowledge_base::ui.admin.uncategorised') }}</td>
                                    <td>{{ $article->statusLabel() }}</td>
                                    <td>{{ $article->serviceLabel() }}</td>
                                    @php($stat = $articleStats[$article->id] ?? ['views' => 0, 'helpful_percent' => null])
                                    <td>{{ (int) $stat['views'] }}</td>
                                    <td>{{ $stat['helpful_percent'] === null ? '—' : $stat['helpful_percent'].'%' }}</td>
                                    <td class="actions">
                                        <a href="{{ route('admin.knowledge-base.articles.edit', $article) }}">{{ __('knowledge_base::ui.admin.edit') }}</a>
                                        <form method="post" action="{{ route('admin.knowledge-base.articles.move', $article) }}" class="kb-inline-actions">
                                            @csrf
                                            <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
                                            <button type="submit" name="direction" value="up" class="button-link" title="{{ __('knowledge_base::ui.admin.move_up') }}">↑</button>
                                            <button type="submit" name="direction" value="down" class="button-link" title="{{ __('knowledge_base::ui.admin.move_down') }}">↓</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>
    </div>
@endsection