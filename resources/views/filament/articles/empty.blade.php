<x-catalog-empty
    :icon="\Filament\Support\Icons\Heroicon::OutlinedNewspaper"
    :heading="__('articles.empty.heading')"
    :description="__('articles.empty.description')"
>
    @if ($canCreate)
        <x-filament::button
            tag="a"
            :href="$createUrl"
        >
            {{ __('articles.create_title') }}
        </x-filament::button>
    @endif
</x-catalog-empty>