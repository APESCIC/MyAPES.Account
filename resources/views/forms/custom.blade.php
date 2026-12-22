@extends('layouts.app')

@section('title', $form->name.' | '.__('workspace.app_name'))

@section('content')
    <div class="panel">
        <h1>{{ $form->name }}</h1>
        @if (session('status'))
            <p class="alert" role="status">{{ session('status') }}</p>
        @endif
        <form method="post" action="{{ route('custom-forms.submit', $form->public_key) }}" class="stacked-form">
            @csrf
            <x-bot-protection form="custom" />
            @foreach ($fields as $field)
                @include('forms.partials.custom-field', ['field' => $field, 'preview' => false])
            @endforeach
            @if ($consent !== '')
                <label class="inline-check">
                    <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                    {{ $consent }}
                </label>
                @error('consent')
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @enderror
            @endif
            <div class="actions">
                <button type="submit">{{ __('forms.custom.submit') }}</button>
            </div>
        </form>
    </div>
@endsection
