<x-site-layout>
    <h1 class="text-3xl font-semibold">Sportowiada</h1>

    @if ($featured->isNotEmpty())
        <section aria-labelledby="featured" class="mt-8">
            <h2 id="featured" class="text-2xl font-semibold">{{ __('site.featured') }}</h2>
            <div class="mt-4 grid grid-cols-1 gap-8">
                @foreach ($featured as $article)
                    <x-article-card :article="$article" heading="h3" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($latest->isNotEmpty())
        <section aria-labelledby="latest" class="mt-10">
            <h2 id="latest" class="text-2xl font-semibold">{{ __('site.latest') }}</h2>
            <div class="mt-4 grid grid-cols-1 gap-8">
                @foreach ($latest as $article)
                    <x-article-card :article="$article" heading="h3" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($featured->isEmpty() && $latest->isEmpty())
        <p class="mt-6">{{ __('site.articles_empty') }}</p>
    @endif
</x-site-layout>
