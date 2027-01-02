<x-site-layout :title="$article->title">
    <article class="mx-auto max-w-3xl">
        <h1 class="text-3xl font-semibold wrap-break-word">{{ $article->title }}</h1>
        <x-article-meta :article="$article" class="mt-3" />
        @if ($image = $article->fullImage())
            @php($text = $article->imageText($image))

            <figure class="mt-6">
                <img src="{{ $image->getUrl() }}" alt="{{ $text['alt'] }}"
                    class="mx-auto h-auto max-h-[80vh] max-w-full rounded">
                @if (filled($text['caption']))
                    <figcaption class="mt-2 text-sm text-zinc-400 wrap-anywhere">{{ $text['caption'] }}</figcaption>
                @endif
            </figure>
        @endif
        <div class="prose prose-invert mt-6 max-w-none wrap-break-word">
            {!! $article->renderRichContent('content') !!}
        </div>
    </article>
</x-site-layout>
