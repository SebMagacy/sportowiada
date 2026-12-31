@props(['article', 'heading' => 'h2'])

@php
    $image = $article->getFirstMedia('intro_image');
    $text = $image ? $article->imageText($image) : null;
    $intro = $article->renderIntro();
@endphp

<article
    {{ $attributes->class(['grid grid-cols-1 gap-4', 'sm:grid-cols-[16rem_minmax(0,1fr)] sm:items-start' => $image]) }}>
    @if ($image)
        <figure>
            <img src="{{ $image->getUrl() }}" alt="{{ $text['alt'] }}" loading="lazy"
                class="aspect-video w-full rounded object-cover">
            @if (filled($text['caption']))
                <figcaption class="mt-1 text-xs text-zinc-400 wrap-anywhere">{{ $text['caption'] }}</figcaption>
            @endif
        </figure>
    @endif

    <div>
        <{{ $heading }} class="text-xl font-semibold wrap-break-word">
            <a href="{{ route('articles.show', $article->alias) }}" class="hover:underline">{{ $article->title }}</a>
            </{{ $heading }}>
            <x-article-meta :article="$article" class="mt-1" />
            @if (filled($intro))
                <div class="prose prose-invert mt-2 max-w-none wrap-break-word">
                    {!! $intro !!}
                </div>
            @endif
            @if ($article->hasReadMore())
                <a href="{{ route('articles.show', $article->alias) }}"
                    class="mt-3 inline-block font-semibold underline underline-offset-4">{{ __('articles.read_more') }}<span
                        class="sr-only">: {{ $article->title }}</span></a>
            @endif
    </div>
</article>
