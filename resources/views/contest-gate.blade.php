<!doctype html>
<html lang="{{ \App\Support\InterfaceLocale::htmlLang() }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(!empty($cspNonce))
        <meta property="csp-nonce" nonce="{{ $cspNonce }}">
    @endif
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.ico') }}">
    <title>{{ config('app.name', 'MicroHelium') }} - {{ $contest->name ?? __('Competição') }}</title>
    @include('partials.theme-init')
    @include('partials.i18n-catalog')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full arena-grid text-white antialiased" style="background-color: var(--arena-bg);">
    <div id="app" class="min-h-screen flex flex-col items-center justify-center px-4 py-10">
        <main class="w-full max-w-xl text-center space-y-6">
            <div class="contest-gate-stage">
                <pato-stage></pato-stage>
            </div>

            <div class="rounded-2xl border border-white/10 bg-[#07142b]/80 backdrop-blur-sm p-6 space-y-4 shadow-xl">
                @if(!empty($contest?->name))
                    <p class="eyebrow text-sky-300">{{ $contest->name }}</p>
                @endif

                @if($state === 'upcoming')
                    <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('A competição ainda não começou') }}</h1>
                    <p class="text-sm text-slate-300">
                        {{ __('Aguarde o início da prova. Esta página será atualizada automaticamente quando a competição começar.') }}
                    </p>
                    <div class="pt-2">
                        <contest-timer
                            data-contest='@json($contestClock ?? null)'
                            data-controlled="true"
                            data-reload-on-transition="true"
                        ></contest-timer>
                    </div>
                @else
                    <h1 class="text-2xl font-bold tracking-tight text-white">{{ __('Competição encerrada') }}</h1>
                    <p class="text-base text-slate-300">
                        {{ __('Estamos computando os resultados e logo logo vocês saberão o resultado') }}
                    </p>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="pt-2">
                    @csrf
                    <button type="submit" class="button-secondary">
                        {{ __('Sair') }}
                    </button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
