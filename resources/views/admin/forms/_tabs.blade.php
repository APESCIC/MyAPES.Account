<nav class="admin-subnav" aria-label="{{ __('admin.forms.tabs.label') }}">
    @foreach ($tabs as $tabKey)
        <a
            href="{{ route('admin.forms.show', ['form' => $form->key, 'tab' => $tabKey]) }}"
            @if ($tab === $tabKey) aria-current="page" @endif
            class="forms-hub-tab"
        >{{ __("admin.forms.tabs.{$tabKey}") }}</a>
    @endforeach
</nav>