<div x-data="{}" class="catalog-page-header">
    <template x-teleport="#catalog-page-heading">
        <h1 class="fi-header-heading">
            @php
                $navigationIcon = $this instanceof \Filament\Resources\Pages\EditRecord
                    ? \Filament\Support\Icons\Heroicon::OutlinedPencilSquare
                    : ($this instanceof \Filament\Resources\Pages\Page
                        ? $this::getResource()::getNavigationIcon()
                        : $this::getNavigationIcon());
            @endphp

            @if ($navigationIcon)
                <x-filament::icon
                    :icon="$navigationIcon"
                    class="catalog-heading-icon"
                    aria-hidden="true"
                />
            @endif

            <span>{{ $this->getHeading() }}</span>
        </h1>
    </template>

    <x-filament-panels::header
        :breadcrumbs="filament()->hasBreadcrumbs() ? $this->getBreadcrumbs() : []"
        :subheading="$this->getSubheading()"
    />

    <x-catalog-toolbar :actions="$this->getCachedHeaderActions()" />
</div>