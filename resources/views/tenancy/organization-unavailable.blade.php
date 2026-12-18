@php
    /** @var \App\Models\Organization $organization */
    /** @var array<\App\Models\Organization> $otherOrganizations */
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $organization->name }} · {{ $organization->status->getLabel() }} · {{ config('platform.name') }}</title>
    <link rel="icon" href="{{ asset(config('platform.favicon')) }}">
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-6 px-6 py-12">
        @if (config('platform.logo'))
            <img src="{{ asset(config('platform.logo')) }}" alt="{{ config('platform.name') }}" class="h-8">
        @endif

        <section class="w-full rounded-xl bg-white p-8 shadow-sm ring-1 ring-slate-950/5">
            <p class="text-sm font-medium text-amber-600">Organização {{ mb_strtolower($organization->status->getLabel()) }}</p>
            <h1 class="mt-1 text-xl font-semibold">{{ $organization->name }}</h1>
            <p class="mt-4 text-slate-600">{{ $organization->status->getUnavailableMessage() }}</p>

            @if (count($otherOrganizations) > 0)
                <div class="mt-6">
                    <p class="text-sm font-medium">Você também tem acesso a:</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($otherOrganizations as $other)
                            <li>
                                <a href="{{ filament()->getUrl($other) }}" class="text-blue-600 hover:underline">{{ $other->name }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $logoutUrl }}" class="mt-8">
                @csrf
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Sair
                </button>
            </form>
        </section>
    </main>
</body>
</html>
