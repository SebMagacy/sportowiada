@if (filament()->isSidebarCollapsibleOnDesktop())
    <div
        class="catalog-sidebar-toggle"
        x-data="{
            expandLabel: @js(__('filament-panels::layout.actions.sidebar.expand.label')),
            collapseLabel: @js(__('filament-panels::layout.actions.sidebar.collapse.label'))
        }"
    >
        <button
            type="button"
            class="catalog-sidebar-toggle-button"
            aria-controls="fi-main-sidebar"
            x-bind:aria-expanded="$store.sidebar.isOpen"
            x-bind:aria-label="$store.sidebar.isOpen ? collapseLabel : expandLabel"
            x-bind:title="$store.sidebar.isOpen ? collapseLabel : expandLabel"
            x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
        >
            <span class="catalog-sidebar-toggle-symbol" aria-hidden="true"></span>

            <span class="catalog-sidebar-toggle-label">
                {{ __('panel.sidebar.toggle') }}
            </span>
        </button>
    </div>
@endif