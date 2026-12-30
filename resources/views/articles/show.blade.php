<x-site-layout :title="$article->title">
    <article class="mx-auto max-w-3xl">
        <h1 class="text-3xl font-semibold wrap-break-word">{{ $article->title }}</h1>
        <x-article-meta :article="$article" class="mt-3" />

        <div class="prose prose-invert mt-6 max-w-none wrap-break-word">
            {!! $article->renderRichContent('content') !!}
        </div>
    </article>
</x-site-layout>
