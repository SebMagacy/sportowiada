<div class="flex w-full items-center justify-center gap-2 py-2">
    @foreach (['pl' => 'Polski', 'en' => 'English', 'de' => 'Deutsch'] as $locale => $language)
        @unless ($loop->first)
            <span aria-hidden="true" class="text-gray-400">|</span>
        @endunless

        <x-filament::button
            type="button"
            size="sm"
            :color="app()->getLocale() === $locale ? 'primary' : 'gray'"
            :aria-pressed="app()->getLocale() === $locale ? 'true' : 'false'"
            :aria-label="$language"
            :lang="$locale"
            :wire:click="$action(['locale' => $locale])->getLivewireClickHandler()"
            wire:loading.attr="disabled"
        >
            {{ strtoupper($locale) }}
        </x-filament::button>
    @endforeach
</div>