@props(['article'])

@php
    $publishedAt = $article->publishedAt()->setTimezone('Europe/Warsaw');
@endphp

<p {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 text-sm text-zinc-400 wrap-anywhere') }}>
    <time datetime="{{ $publishedAt->toDateString() }}">{{ $publishedAt->isoFormat('LL') }}</time>
    <span>{{ $article->category->name }}</span>
    @if ($article->creator)
        <span>{{ $article->creator->full_name }}</span>
    @endif
</p>
