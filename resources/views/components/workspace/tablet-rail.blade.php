@props(['menu'])
@php
    $tops = $menu->topItems;
    $activeKey = $menu->activeTopItem()?->key;
@endphp
@if($menu->user !== null && $tops !== [])
    <aside
        class="sg-tablet-rail"
        aria-label="{{ __('workspace.tablet.rail') }}"
        data-workspace-tablet-rail
        data-workspace-chrome="tablet"
        data-collapsed="false"
    >
        <div class="sg-tablet-rail__toolbar">
            <button
                type="button"
                class="sg-icon-btn sg-tablet-rail__toggle"
                data-workspace-tablet-toggle
                aria-expanded="true"
                aria-label="{{ __('workspace.tablet.collapse') }}"
                data-label-collapse="{{ __('workspace.tablet.collapse') }}"
                data-label-expand="{{ __('workspace.tablet.expand') }}"
            >
                <i data-lucide="panel-left-close" data-tablet-icon-collapse aria-hidden="true"></i>
                <i data-lucide="panel-left-open" data-tablet-icon-expand aria-hidden="true" hidden></i>
            </button>
        </div>

        <nav class="sg-tablet-rail__icons" aria-label="{{ __('workspace.tablet.rail') }}">
            @foreach($tops as $top)
                @php($panelId = 'workspace-tablet-panel-'.\Illuminate\Support\Str::slug($top->key))
                <button
                    type="button"
                    class="sg-tablet-rail__icon"
                    data-workspace-tablet-tab="{{ $top->key }}"
                    aria-controls="{{ $panelId }}"
                    aria-expanded="{{ $activeKey === $top->key ? 'true' : 'false' }}"
                    aria-label="{{ $top->title() }}"
                    title="{{ $top->title() }}"
                    @if($activeKey === $top->key) data-active="true" @endif
                >
                    <i data-lucide="{{ $top->icon }}" aria-hidden="true"></i>
                    <span class="sg-tablet-rail__short">{{ $top->shortLabel() }}</span>
                </button>
            @endforeach
        </nav>

        <div class="sg-tablet-rail__panels">
            @foreach($tops as $top)
                @php($panelId = 'workspace-tablet-panel-'.\Illuminate\Support\Str::slug($top->key))
                <div
                    id="{{ $panelId }}"
                    class="sg-tablet-rail__panel"
                    data-workspace-tablet-panel="{{ $top->key }}"
                    @if($activeKey !== $top->key) hidden @endif
                >
                    <p class="sg-tablet-rail__heading">{{ $top->title() }}</p>
                    @foreach($top->groups as $group)
                        @php($headingId = $panelId.'-'.\Illuminate\Support\Str::slug($group->key))
                        <section aria-labelledby="{{ $headingId }}">
                            <h3 id="{{ $headingId }}" class="sg-nav-heading">{{ $group->heading }}</h3>
                            <ul class="sg-nav-list">
                                @foreach($group->items as $item)
                                    <li>
                                        <a
                                            href="{{ $item->url }}"
                                            class="sg-nav-link"
                                            data-nav-key="{{ $item->key }}"
                                            @if($menu->isActive($item)) aria-current="page" @endif
                                        >
                                            <i data-lucide="{{ $item->icon }}" aria-hidden="true"></i>
                                            <span>{{ $item->label }}</span>
                                            @if(($item->badge ?? null) !== null && $item->badge > 0)
                                                <span class="sg-nav-badge" data-nav-badge="{{ $item->key }}">{{ $item->badge }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endforeach
        </div>
    </aside>
@endif
