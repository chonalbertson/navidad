@extends('layouts.public')

@section('content')
@php
    $targetIso = $upcomingEvent?->celebration_date
        ? $upcomingEvent->celebration_date->copy()->setTimezone('America/Lima')->toIso8601String()
        : \Carbon\Carbon::create((int) date('Y'), 12, 25, 0, 0, 0, 'America/Lima')->toIso8601String();
@endphp

<style>
    @keyframes tree-blink {
        0%, 100% {
            opacity: 0.08;
            transform: scale(0.75);
            box-shadow: 0 0 2px currentColor;
        }
        45%, 60% {
            opacity: 1;
            transform: scale(1.3);
            box-shadow: 0 0 12px 4px currentColor, 0 0 24px 8px rgba(255, 244, 194, 0.45);
        }
    }
    @keyframes sparkle-burst {
        0% { opacity: 1; transform: translate(0, 0) scale(0.6); }
        100% { opacity: 0; transform: translate(var(--tx, 0px), var(--ty, -45px)) scale(1.3); }
    }
    @keyframes sky-twinkle {
        0%, 100% { opacity: 0.2; transform: scale(0.8); }
        50% { opacity: 0.9; transform: scale(1.2); }
    }
    .tree-blink-bulb {
        position: absolute;
        border-radius: 9999px;
        animation: tree-blink 1.9s ease-in-out infinite;
        cursor: pointer;
        transition: transform 0.15s ease;
    }
    .tree-blink-bulb:hover {
        transform: scale(1.65);
    }
    .tree-mode-party .tree-blink-bulb {
        animation-duration: 0.65s !important;
    }
    .tree-mode-calm .tree-blink-bulb {
        animation-duration: 3.2s !important;
    }
    .sky-star {
        animation: sky-twinkle ease-in-out infinite;
    }
    .christmas-sparkle {
        position: fixed;
        pointer-events: none;
        z-index: 60;
        animation: sparkle-burst 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .countdown-horizontal {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.4rem;
    }
    .countdown-num {
        font-size: clamp(1.2rem, 5vw, 2.35rem);
        line-height: 1.1;
    }
    @media (min-width: 640px) {
        .countdown-horizontal {
            gap: 1.15rem;
        }
    }

    /* Aurora boreal suave de fondo */
    @keyframes aurora-drift {
        0%, 100% { transform: translate3d(-6%, -2%, 0) scale(1); opacity: 0.28; }
        50% { transform: translate3d(6%, 4%, 0) scale(1.18); opacity: 0.55; }
    }
    .aurora {
        position: absolute;
        inset: -25%;
        border-radius: 45%;
        filter: blur(60px);
        mix-blend-mode: screen;
        pointer-events: none;
    }
    .aurora-a {
        background:
            radial-gradient(ellipse at 30% 22%, rgba(34, 197, 94, 0.55), transparent 62%),
            radial-gradient(ellipse at 72% 30%, rgba(243, 211, 107, 0.32), transparent 60%);
        animation: aurora-drift 18s ease-in-out infinite;
    }
    .aurora-b {
        background:
            radial-gradient(ellipse at 62% 12%, rgba(56, 189, 248, 0.28), transparent 58%),
            radial-gradient(ellipse at 22% 42%, rgba(232, 121, 249, 0.18), transparent 62%);
        animation: aurora-drift 26s ease-in-out infinite reverse;
    }

    /* Estrellas fugaces */
    @keyframes shooting-star {
        0% { opacity: 0; transform: rotate(215deg) translateX(0) scaleX(0.4); }
        2% { opacity: 1; }
        18% { opacity: 1; transform: rotate(215deg) translateX(320px) scaleX(1); }
        20%, 100% { opacity: 0; transform: rotate(215deg) translateX(380px) scaleX(1); }
    }
    .shooting-star {
        position: absolute;
        width: 120px;
        height: 2px;
        border-radius: 9999px;
        background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.85) 75%, #FFF7D6 100%);
        box-shadow: 0 0 12px 2px rgba(243, 211, 107, 0.55);
        transform-origin: right center;
        animation: shooting-star 9s ease-in infinite;
    }

    /* Trineo de Papá Noel cruzando el cielo */
    @keyframes sleigh-fly {
        0% { transform: translate3d(0, 0, 0) rotate(-4deg); opacity: 0; }
        6% { opacity: 1; }
        50% { transform: translate3d(60vw, -3vh, 0) rotate(2deg); }
        94% { opacity: 1; }
        100% { transform: translate3d(125vw, 3vh, 0) rotate(5deg); opacity: 0; }
    }
    .sleigh {
        position: fixed;
        top: 15%;
        left: -22vw;
        z-index: 1;
        font-size: clamp(26px, 5.5vw, 48px);
        line-height: 1;
        pointer-events: none;
        filter: drop-shadow(0 0 14px rgba(243, 211, 107, 0.55));
        animation: sleigh-fly 24s linear infinite;
        animation-delay: 5s;
    }
    .sleigh::after {
        content: '';
        position: absolute;
        top: 55%;
        right: 100%;
        width: 90px;
        height: 3px;
        border-radius: 9999px;
        background: linear-gradient(90deg, transparent, rgba(243, 211, 107, 0.85));
        filter: blur(1px);
    }

    /* Adornos flotantes */
    @keyframes ornament-float {
        0%, 100% { transform: translateY(0) rotate(-6deg); }
        50% { transform: translateY(-22px) rotate(6deg); }
    }
    .floating-ornament {
        position: fixed;
        z-index: 1;
        opacity: 0.5;
        pointer-events: none;
        animation: ornament-float ease-in-out infinite;
        filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.45));
    }

    /* Banco de nieve inferior */
    .snow-bank {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 72px;
        pointer-events: none;
        z-index: 1;
        background:
            radial-gradient(ellipse 60% 100% at 18% 100%, rgba(255, 255, 255, 0.18), transparent 70%),
            radial-gradient(ellipse 55% 100% at 48% 100%, rgba(255, 255, 255, 0.22), transparent 70%),
            radial-gradient(ellipse 60% 100% at 82% 100%, rgba(255, 255, 255, 0.16), transparent 70%),
            linear-gradient(to top, rgba(255, 255, 255, 0.14), transparent 75%);
        filter: blur(2px);
    }

    /* Pulso y destello del contador */
    @keyframes card-pulse {
        0%, 100% { box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35), 0 0 22px rgba(212, 175, 55, 0.12); }
        50% { box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35), 0 0 38px rgba(212, 175, 55, 0.32); }
    }
    .countdown-card {
        animation: card-pulse 4.5s ease-in-out infinite;
    }
    @keyframes card-shimmer {
        0% { background-position: 150% 0; }
        60%, 100% { background-position: -60% 0; }
    }
    .countdown-card::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: linear-gradient(115deg, transparent 34%, rgba(255, 255, 255, 0.16) 48%, transparent 62%);
        background-size: 240% 100%;
        animation: card-shimmer 6.5s ease-in-out infinite;
    }

    /* Estela de copos al mover el cursor */
    @keyframes cursor-drift {
        0% { opacity: 0.9; transform: translate(-50%, -50%) scale(1) rotate(0deg); }
        100% { opacity: 0; transform: translate(-50%, -170%) scale(0.25) rotate(120deg); }
    }
    .cursor-snow {
        position: fixed;
        z-index: 55;
        pointer-events: none;
        color: rgba(255, 255, 255, 0.92);
        text-shadow: 0 0 8px rgba(243, 211, 107, 0.75);
        animation: cursor-drift 0.85s ease-out forwards;
    }

    @media (prefers-reduced-motion: reduce) {
        .aurora,
        .shooting-star,
        .sleigh,
        .floating-ornament,
        .countdown-card,
        .countdown-card::after {
            animation: none !important;
        }
        .shooting-star,
        .sleigh {
            display: none;
        }
    }
</style>

<section class="relative overflow-hidden py-5 sm:py-12 px-3 sm:px-6 lg:px-8 min-h-[calc(100dvh-9rem)] flex flex-col justify-center">
    <!-- Full-Screen Christmas Tree PNG Backdrop (covers entire mobile viewport) -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 flex items-center justify-center overflow-hidden">
        <img
            src="{{ asset('images/christmas-tree-bg.png') }}"
            alt="Árbol de Navidad"
            class="w-full h-full object-cover object-center sm:object-contain"
        >
        <div
            class="absolute inset-0"
            style="background: radial-gradient(circle at 50% 45%, rgba(10, 20, 17, 0.08) 0%, rgba(10, 20, 17, 0.35) 72%, rgba(10, 20, 17, 0.65) 100%);"
        ></div>
    </div>

    <!-- Twinkling Night Sky Stars -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
        @for ($st = 0; $st < 16; $st++)
            <span
                class="sky-star absolute text-[#F3D36B] select-none"
                style="
                    left: {{ ($st * 19 + 5) % 96 }}%;
                    top: {{ ($st * 13 + 4) % 78 }}%;
                    font-size: {{ 8 + ($st % 3) * 4 }}px;
                    animation-duration: {{ 2.2 + ($st % 4) * 0.9 }}s;
                    animation-delay: -{{ ($st * 0.4) }}s;
                "
            >✦</span>
        @endfor
    </div>

    <!-- Aurora Boreal Suave -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 h-[58vh] z-0 overflow-hidden">
        <div class="aurora aurora-a"></div>
        <div class="aurora aurora-b"></div>
    </div>

    <!-- Estrellas Fugaces -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        @for ($ss = 0; $ss < 4; $ss++)
            <span
                class="shooting-star"
                style="
                    top: {{ 8 + $ss * 11 }}%;
                    left: {{ 58 + ($ss % 2) * 20 }}%;
                    animation-delay: {{ 3 + $ss * 6.2 }}s;
                "
            ></span>
        @endfor
    </div>

    <!-- Trineo de Papá Noel volando -->
    <div aria-hidden="true" class="sleigh select-none">🎅🛷</div>

    <!-- Adornos flotantes -->
    <div aria-hidden="true" class="hidden sm:block">
        @php
            $floatingOrnaments = [
                ['🎁', 6, 62, 26, 7.5, 0.0],
                ['🔔', 90, 38, 24, 9.0, 1.4],
                ['⭐', 12, 30, 20, 8.2, 2.6],
                ['🎄', 82, 74, 28, 10.5, 0.8],
                ['❄', 20, 84, 22, 7.0, 3.2],
            ];
        @endphp
        @foreach ($floatingOrnaments as [$oIcon, $oLeft, $oTop, $oSize, $oDuration, $oDelay])
            <span
                class="floating-ornament"
                style="
                    left: {{ $oLeft }}%;
                    top: {{ $oTop }}%;
                    font-size: {{ $oSize }}px;
                    animation-duration: {{ $oDuration }}s;
                    animation-delay: -{{ $oDelay }}s;
                "
            >{{ $oIcon }}</span>
        @endforeach
    </div>

    <!-- Banco de nieve inferior -->
    <div aria-hidden="true" class="snow-bank"></div>

    <!-- Interactive Blinking Lights Overlay (prenden y apagan sobre el árbol) -->
    <div id="interactive-tree-wrapper" class="pointer-events-none fixed inset-0 z-0 flex justify-center">
        <div class="relative w-full max-w-[460px] h-full">
            @php
                // [left%, top%, color, sizePx, delaySec]
                $treeLights = [
                    [51, 5, '#FFF7D6', 11, 0.0],
                    [49, 13, '#F3D36B', 8, 0.4],
                    [54, 15, '#FFF7D6', 8, 0.9],
                    [45, 22, '#F3D36B', 9, 0.2],
                    [56, 23, '#FFF7D6', 8, 1.1],
                    [41, 29, '#FFF7D6', 9, 0.6],
                    [50, 30, '#F3D36B', 9, 1.3],
                    [60, 31, '#FF8FA3', 8, 0.3],
                    [37, 38, '#F3D36B', 9, 0.8],
                    [47, 39, '#FFF7D6', 10, 1.5],
                    [58, 40, '#F3D36B', 9, 0.1],
                    [65, 42, '#FFF7D6', 8, 0.7],
                    [33, 47, '#FFF7D6', 9, 1.2],
                    [44, 49, '#F3D36B', 10, 0.5],
                    [54, 48, '#FFF7D6', 9, 1.4],
                    [67, 50, '#F3D36B', 9, 0.2],
                    [29, 57, '#F3D36B', 10, 0.9],
                    [40, 59, '#FFF7D6', 9, 0.3],
                    [52, 58, '#FF8FA3', 9, 1.1],
                    [63, 60, '#FFF7D6', 10, 0.6],
                    [73, 61, '#F3D36B', 9, 1.4],
                    [25, 68, '#FFF7D6', 10, 0.4],
                    [37, 69, '#F3D36B', 10, 1.0],
                    [49, 70, '#FFF7D6', 10, 0.2],
                    [61, 71, '#F3D36B', 10, 0.8],
                    [75, 72, '#FFF7D6', 9, 1.3],
                    [20, 78, '#F3D36B', 10, 0.5],
                    [8, 86, '#FFF7D6', 11, 0.7],
                ];
            @endphp
            @foreach ($treeLights as [$lx, $ly, $lColor, $lSize, $lDelay])
                <span
                    class="tree-blink-bulb pointer-events-auto"
                    style="
                        left: {{ $lx }}%;
                        top: {{ $ly }}%;
                        width: {{ $lSize }}px;
                        height: {{ $lSize }}px;
                        background-color: {{ $lColor }};
                        color: {{ $lColor }};
                        animation-delay: {{ $lDelay }}s;
                    "
                    onclick="window.sparkleAtPoint(event, '{{ $lColor }}')"
                    title="¡Destello navideño!"
                ></span>
            @endforeach
        </div>
    </div>

    <div class="relative z-10 text-center w-full max-w-4xl mx-auto space-y-4 sm:space-y-5">
        <h1 class="text-2xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight drop-shadow-[0_4px_20px_rgba(0,0,0,0.65)]">
            <span class="block text-white">Intercambio Navideño</span>
            <span class="block text-gold-gradient mt-0.5">2026</span>
        </h1>

        <!-- Primary Action Buttons -->
        <div class="pt-1 sm:pt-3 flex items-center justify-center">
            <a
                href="{{ route('participate') }}"
                class="w-full max-w-xs sm:max-w-none sm:w-auto px-6 sm:px-8 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border-2 border-[#D4AF37] text-white font-extrabold text-sm sm:text-base shadow-2xl shadow-[#A82032]/40 hover:scale-105 transition flex items-center justify-center gap-2.5 sm:gap-3"
                onclick="window.triggerChristmasMagic(event)"
            >
                <span class="text-xl sm:text-2xl">🎁</span>
                <span>INGRESA TU DNI</span>
            </a>
        </div>
    </div>

    <!-- Live Horizontal Transparent Countdown Card -->
    <div
        class="countdown-card relative z-10 mt-6 sm:mt-12 w-full max-w-xl lg:max-w-3xl mx-auto rounded-2xl sm:rounded-3xl p-3.5 sm:p-6 shadow-2xl text-center"
        style="background: rgba(10, 20, 17, 0.28); backdrop-filter: blur(4px); border: 1px solid rgba(212, 175, 55, 0.45);"
    >
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 mb-3">
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.16em] sm:tracking-[0.2em] text-[#F3D36B] font-bold drop-shadow">
                ⏳ {{ $upcomingEvent->name ?? 'Nochebuena Familiar' }}
            </p>
            <button
                type="button"
                id="tree-lights-mode-btn"
                onclick="window.cycleTreeLightsMode(event)"
                class="px-3 py-1 rounded-full border border-[#D4AF37]/50 text-[11px] font-bold text-[#F3D36B] hover:border-[#D4AF37] transition"
                style="background: rgba(10, 20, 17, 0.45);"
            >
                ✨ Luces: Clásico
            </button>
        </div>

        <div id="landing-countdown" data-target="{{ $targetIso }}" class="countdown-horizontal mt-2 sm:mt-3">
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-days" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Días</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-hours" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Horas</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-minutes" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Min</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-seconds" class="countdown-num block font-extrabold text-[#FF6B7F] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Seg</span>
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        const container = document.getElementById('landing-countdown');
        if (container) {
            const targetTime = new Date(container.dataset.target).getTime();

            function updateTimer() {
                const now = Date.now();
                const diff = Math.max(0, targetTime - now);
                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
                const minutes = Math.floor((diff / (1000 * 60)) % 60);
                const seconds = Math.floor((diff / 1000) % 60);

                document.getElementById('cd-days').textContent = String(days).padStart(2, '0');
                document.getElementById('cd-hours').textContent = String(hours).padStart(2, '0');
                document.getElementById('cd-minutes').textContent = String(minutes).padStart(2, '0');
                document.getElementById('cd-seconds').textContent = String(seconds).padStart(2, '0');
            }

            updateTimer();
            setInterval(updateTimer, 1000);
        }

        const lightModes = [
            { key: 'classic', label: '✨ Luces: Clásico', className: '' },
            { key: 'party', label: '🎉 Luces: Fiesta', className: 'tree-mode-party' },
            { key: 'calm', label: '🕯️ Luces: Nochebuena', className: 'tree-mode-calm' },
        ];
        let currentModeIndex = 0;

        window.sparkleAtPoint = function (event, color) {
            const x = event?.clientX ?? (window.innerWidth / 2);
            const y = event?.clientY ?? (window.innerHeight / 3);
            const symbols = ['✦', '❄', '✨', '★'];

            for (let i = 0; i < 8; i++) {
                const el = document.createElement('span');
                el.className = 'christmas-sparkle';
                el.textContent = symbols[i % symbols.length];
                el.style.left = `${x}px`;
                el.style.top = `${y}px`;
                el.style.color = color || '#F3D36B';
                el.style.fontSize = `${12 + (i % 3) * 4}px`;
                const angle = (Math.PI * 2 * i) / 8;
                const dist = 28 + Math.random() * 34;
                el.style.setProperty('--tx', `${Math.round(Math.cos(angle) * dist)}px`);
                el.style.setProperty('--ty', `${Math.round(Math.sin(angle) * dist)}px`);
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 950);
            }
        };

        window.triggerChristmasMagic = function (event) {
            const colors = ['#F3D36B', '#E11D48', '#34D399', '#FFFFFF'];
            colors.forEach((c, idx) => {
                setTimeout(() => window.sparkleAtPoint(event, c), idx * 70);
            });
        };

        window.cycleTreeLightsMode = function (event) {
            const wrapper = document.getElementById('interactive-tree-wrapper');
            const btn = document.getElementById('tree-lights-mode-btn');
            currentModeIndex = (currentModeIndex + 1) % lightModes.length;
            const mode = lightModes[currentModeIndex];

            if (wrapper) {
                wrapper.classList.remove('tree-mode-party', 'tree-mode-calm');
                if (mode.className) {
                    wrapper.classList.add(mode.className);
                }
            }
            if (btn) {
                btn.textContent = mode.label;
            }
            window.triggerChristmasMagic(event);
        };

        // Estela de copos al mover el cursor (solo dispositivos con ratón)
        if (window.matchMedia('(pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            let lastTrail = 0;
            document.addEventListener('mousemove', (event) => {
                const now = Date.now();
                if (now - lastTrail < 75) {
                    return;
                }
                lastTrail = now;

                const el = document.createElement('span');
                el.className = 'cursor-snow';
                el.textContent = Math.random() > 0.5 ? '❄' : '✦';
                el.style.left = `${event.clientX}px`;
                el.style.top = `${event.clientY}px`;
                el.style.fontSize = `${9 + Math.random() * 7}px`;
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 900);
            }, { passive: true });
        }

        // Destello de bienvenida al cargar la página
        window.addEventListener('load', () => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            setTimeout(() => {
                window.triggerChristmasMagic({
                    clientX: window.innerWidth / 2,
                    clientY: window.innerHeight * 0.28,
                });
            }, 700);
        });

        // Destellos automáticos sobre luces aleatorias del árbol
        setInterval(() => {
            if (document.hidden || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            const bulbs = document.querySelectorAll('.tree-blink-bulb');
            if (!bulbs.length) {
                return;
            }
            const bulb = bulbs[Math.floor(Math.random() * bulbs.length)];
            const rect = bulb.getBoundingClientRect();
            window.sparkleAtPoint(
                { clientX: rect.left + rect.width / 2, clientY: rect.top + rect.height / 2 },
                '#F3D36B'
            );
        }, 9000);
    })();
</script>
@endsection
