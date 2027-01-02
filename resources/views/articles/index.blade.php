<x-site-layout :title="__('articles.title')">
    <h1 class="text-3xl font-semibold">{{ __('articles.title') }}</h1>

    <div class="my-6 grid grid-cols-1 gap-8">
        @forelse ($articles as $article)
            <x-article-card :article="$article" />
        @empty
            <p>{{ __('site.articles_empty') }}</p>
        @endforelse
    </div>

    {{ $articles->links() }}
</x-site-layout>
