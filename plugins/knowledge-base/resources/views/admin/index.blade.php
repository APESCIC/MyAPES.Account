@extends('layouts.app')

@section('title', __('knowledge_base::plugin.name').' | '.__('workspace.app_name'))

@section('content')
    <div class="panel">
        <h1>{{ __('knowledge_base::plugin.name') }}</h1>
        <p class="muted">{{ __('knowledge_base::ui.admin.intro') }}</p>
        <ul>
            @foreach($articles as $article)
                <li>{{ $article->title }}</li>
            @endforeach
        </ul>
    </div>
@endsection
