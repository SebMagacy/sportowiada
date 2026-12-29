<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('articles.title') }} – Sportowiada</title>
</head>
<body>
    <h1>{{ __('articles.title') }}</h1>

    @forelse ($articles as $article)
        <article>
            <h2><a href="{{ route('articles.show', $article->alias) }}">{{ $article->title }}</a></h2>
            {!! $article->renderIntro() !!}
        </article>
    @empty
        <p>{{ __('site.articles_empty') }}</p>
    @endforelse

    {{ $articles->links() }}
</body>
</html>
