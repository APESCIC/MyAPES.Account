@props(['menu'])
@php
    $tops = $menu->topItems;
    $activeKey = $menu->activeTopItem()?->key;
@endphp
@if($menu->user !== null && $tops !== [])
    <nav
        class="sg-mobile-tabs"
        aria-label="{{ __('workspace.mobile.tabs') }}"
        data-workspace-mobile-tabs
        data-workspace-chrome="mobile"
    >
        @foreach($tops as $top)
            @php($panelId = 'workspace-mobile-sheet-'.\Illuminate\Support\Str::slug($top->key))
            <button
                type="button"
                class="sg-mobile-tabs__tab"
                data-workspace-mobile-tab="{{ $top->key }}"
                aria-controls="{{ $panelId }}"
                aria-expanded="false"
                aria-haspopup="dialog"
                aria-label="{{ __('workspace.mobile.open_menu', ['menu' => $top->title()]) }}"
                @if($activeKey === $top->key) data-active="true" @endif
            >
                <i data-lucide="{{ $top->icon }}" aria-hidden="true"></i>
                <span class="sg-mobile-tabs__label">{{ $top->shortLabel() }}</span>
            </button>
        @endforeach
    </nav>

    <div class="sg-mobile-sheet-overlay" data-workspace-mobile-sheet data-motion hidden>
        @foreach($tops as $top)
            @php($panelId = 'workspace-mobile-sheet-'.\Illuminate\Support\Str::slug($top->key))
            <div
                id="{{ $panelId }}"
                class="sg-mobile-sheet"
                role="dialog"
                aria-modal="true"
                aria-labelledby="{{ $panelId }}-title"
                data-workspace-mobile-panel="{{ $top->key }}"
                hidden
            >
                <div class="sg-mobile-sheet__header">
                    <h2 id="{{ $panelId }}-title" class="sg-mobile-sheet__title">{{ $top->title() }}</h2>
                    <button
                        type="button"
                        class="sg-icon-btn"
                        aria-label="{{ __('workspace.mobile.sheet_close') }}"
                        data-workspace-mobile-close
                    >
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="sg-mobile-sheet__body">
                    @foreach($top->groups as $group)
                        @php($headingId = $panelId.'-'.\Illuminate\Support\Str::slug($group->key))
                        <section class="sg-mobile-sheet__group" aria-labelledby="{{ $headingId }}">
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
            </div>
        @endforeach
    </div>
@endif
