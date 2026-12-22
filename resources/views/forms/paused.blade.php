@extends('layouts.app')

@section('title', $name.' | '.__('workspace.app_name'))

@section('content')
    <div class="panel">
        <h1>{{ $name }}</h1>
        <p>{{ __('admin.forms.paused_public') }}</p>
    </div>
@endsection
