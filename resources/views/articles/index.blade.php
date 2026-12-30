<x-site-layout :title="__('articles.title')">
    <h1 class="text-3xl font-semibold">{{ __('articles.title') }}</h1>

    <div class="my-6 grid gap-8">
        @forelse ($articles as $article)
            <article>
                <h2 class="text-xl font-semibold wrap-break-word">
                    <a href="{{ route('articles.show', $article->alias) }}"
                        class="hover:underline">{{ $article->title }}</a>
                </h2>
                <x-article-meta :article="$article" class="mt-1" />
                <div class="prose prose-invert mt-2 max-w-none wrap-break-word">
                    {!! $article->renderIntro() !!}
                </div>
            </article>
        @empty
            <p>{{ __('site.articles_empty') }}</p>
        @endforelse
    </div>

    {{ $articles->links() }}
</x-site-layout>
