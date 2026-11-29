<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'FAMILY VALENTIN SULCA — Plataforma Navideña Familiar' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .pub-desktop-label { display: none; }
        .pub-mobile-label { display: inline; }
        @media (min-width: 640px) {
            .pub-desktop-label { display: inline; }
            .pub-mobile-label { display: none; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#101A18] bg-christmas-gradient text-white antialiased selection:bg-[#D4AF37] selection:text-[#101A18] relative overflow-x-hidden flex flex-col" style="display: flex; flex-direction: column; min-height: 100dvh;">
    <!-- Festive Top Light Garland (non-overlapping dedicated strip) -->
    <div class="pointer-events-none relative z-30 flex justify-around px-3 py-1.5 overflow-hidden" style="background: rgba(11, 38, 31, 0.25);">
        @for ($i = 0; $i < 16; $i++)
            <span
                class="christmas-bulb w-2 h-3 rounded-full shadow-lg"
                style="
                    background-color: {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$i % 4] }};
                    box-shadow: 0 0 10px {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$i % 4] }};
                    animation-delay: {{ ($i * 0.18) }}s;
                "
            ></span>
        @endfor
    </div>

    <!-- Heavy Multi-Layer Animated Snowfall (on top of everything) -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-40 overflow-hidden">
        @php
            $snowSymbols = ['❄', '❅', '❆', '•', '✦'];
        @endphp
        @for ($s = 0; $s < 90; $s++)
            @php
                $size = 8 + ($s % 6) * 3;
                $opacity = $s % 3 === 0 ? 0.78 : ($s % 2 === 0 ? 0.52 : 0.32);
                $duration = 5.2 + ($s % 9) * 1.1;
                $delay = ($s * 0.31);
                $left = ($s * 6.7 + ($s % 4) * 1.9) % 100;
            @endphp
            <div
                class="snowflake absolute text-white select-none"
                style="
                    left: {{ $left }}%;
                    font-size: {{ $size }}px;
                    opacity: {{ $opacity }};
                    text-shadow: 0 0 10px rgba(255, 255, 255, 0.7);
                    animation-duration: {{ $duration }}s;
                    animation-delay: -{{ $delay }}s;
                "
            >{{ $snowSymbols[$s % 5] }}</div>
        @endfor
    </div>

    <!-- Top Navigation Bar -->
    <header class="relative z-20 border-b border-[#D4AF37]/20" style="background: rgba(16, 26, 24, 0.22); backdrop-filter: blur(4px);">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-3 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 group min-w-0">
                <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-gradient-to-br from-[#A82032] to-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center shadow-lg shadow-[#A82032]/30 group-hover:scale-105 transition shrink-0">
                    <span class="text-base sm:text-xl">🎄</span>
                </div>
                <div class="min-w-0">
                    <span class="block text-sm sm:text-lg font-bold tracking-tight text-white truncate">FAMILIA VALENTÍN SULCA</span>
                </div>
            </a>

            <nav class="flex items-center shrink-0">
                <a
                    href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}"
                    title="{{ auth()->check() ? 'Ir al Panel Admin' : 'Acceso Administrador' }}"
                    aria-label="{{ auth()->check() ? 'Ir al Panel Admin' : 'Acceso Administrador' }}"
                    style="width: 36px; height: 36px;"
                    class="inline-flex items-center justify-center rounded-full bg-[#101A18]/50 border border-[#D4AF37]/40 text-[#D4AF37] hover:bg-[#D4AF37] hover:text-[#101A18] transition text-base font-bold shrink-0"
                >
                    →
                </a>
            </nav>
        </div>
    </header>

    <main class="relative z-10 flex-1" style="flex: 1 1 auto;">
        @if (session('status'))
            <div class="max-w-4xl mx-auto mt-6 px-4">
                <div class="rounded-xl bg-[#123D32]/90 border border-[#D4AF37] px-4 py-3 text-sm text-white shadow-lg flex items-center gap-3">
                    <span class="text-[#D4AF37] text-lg">✨</span>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="relative z-10 mt-auto border-t border-[#D4AF37]/20 py-4 sm:py-5 text-center text-[11px] sm:text-xs text-white/75" style="background: rgba(11, 38, 31, 0.75); backdrop-filter: blur(6px);">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-center">
            <p>© {{ date('Y') }} <strong class="text-[#D4AF37]">FAMILIA VALENTÍN SULCA</strong></p>
        </div>
    </footer>
</body>
</html>
