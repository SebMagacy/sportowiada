@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title === null ? 'Sportowiada' : $title . ' – Sportowiada' }}</title>
    @fonts
    @vite('resources/css/app.css')
</head>

<body class="min-h-screen bg-zinc-950 font-sans text-zinc-100">
    <a href="#content"
        class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:rounded focus:bg-zinc-100 focus:px-4 focus:py-2 focus:text-zinc-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400">
        {{ __('site.skip_to_content') }}
    </a>

    <header
        class="border-b border-zinc-800 **:focus-visible:rounded-sm **:focus-visible:outline-2 **:focus-visible:outline-offset-4 **:focus-visible:outline-amber-400">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-4 py-4">
            <nav aria-label="{{ __('site.navigation') }}" class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif
                    class="text-xl font-semibold underline-offset-8 hover:underline aria-[current=page]:underline aria-[current=page]:decoration-2">Sportowiada</a>
                <a href="{{ route('articles.index') }}" @if (request()->routeIs('articles.*')) aria-current="page" @endif
                    class="underline-offset-8 hover:underline aria-[current=page]:font-semibold aria-[current=page]:underline aria-[current=page]:decoration-2">{{ __('articles.title') }}</a>
            </nav>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                @auth
                    <span>{{ __('site.logged_in_as', ['name' => auth()->user()->full_name]) }}</span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer hover:underline">{{ __('site.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('filament.panel.auth.login') }}" class="hover:underline">{{ __('site.login') }}</a>
                    <a href="{{ route('filament.panel.auth.register') }}"
                        class="hover:underline">{{ __('site.register') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="content" tabindex="-1"
        class="mx-auto max-w-6xl px-4 py-8 outline-none **:focus-visible:rounded-sm **:focus-visible:outline-2 **:focus-visible:outline-offset-4 **:focus-visible:outline-amber-400">
        {{ $slot }}
    </main>
</body>

</html>
