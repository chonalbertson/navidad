@extends('layouts.participant')

@section('content')
@php
    $celebrationIso = $event->celebration_date
        ? $event->celebration_date->copy()->setTimezone('America/Lima')->toIso8601String()
        : \Carbon\Carbon::create((int) date('Y'), 12, 25, 0, 0, 0, 'America/Lima')->toIso8601String();
    $minBudget = number_format((float) $event->min_budget, 2);
    $maxBudget = number_format((float) $event->max_budget, 2);
@endphp

<style>
    @keyframes gift-stage-glow {
        0%, 100% { opacity: 0.40; transform: scale(0.92); }
        50% { opacity: 0.85; transform: scale(1.08); }
    }
    .gift-aura {
        position: absolute;
        left: 50%;
        top: 55%;
        width: 340px;
        height: 340px;
        margin: -170px 0 0 -170px;
        border-radius: 9999px;
        pointer-events: none;
        background: radial-gradient(circle, rgba(243, 211, 107, 0.5) 0%, rgba(212, 175, 55, 0.2) 42%, transparent 70%);
        filter: blur(18px);
        animation: gift-stage-glow 4.5s ease-in-out infinite;
    }

    @keyframes magic-halo-spin {
        0% { transform: translate(-50%, -50%) rotate(0deg); }
        100% { transform: translate(-50%, -50%) rotate(360deg); }
    }
    .magic-halo {
        position: absolute;
        left: 50%;
        top: 58%;
        width: 280px;
        height: 280px;
        border-radius: 50%;
        pointer-events: none;
        opacity: 0.5;
        filter: blur(3px);
        background: conic-gradient(from 0deg, transparent 0%, rgba(243, 211, 107, 0.85) 12%, transparent 25%, transparent 55%, rgba(243, 211, 107, 0.7) 70%, transparent 85%);
        animation: magic-halo-spin 9s linear infinite;
    }

    @keyframes ambient-sparkle {
        0%, 100% { opacity: 0; transform: translateY(0) scale(0.4) rotate(0deg); }
        35%, 65% { opacity: 1; transform: translateY(-14px) scale(1) rotate(22deg); }
    }
    .ambient-sparkle {
        position: absolute;
        color: #F3D36B;
        pointer-events: none;
        text-shadow: 0 0 10px rgba(243, 211, 107, 0.9);
        animation: ambient-sparkle ease-in-out infinite;
    }

    @keyframes bokeh-float {
        0%, 100% { transform: translate3d(0, 0, 0); opacity: 0.22; }
        50% { transform: translate3d(10px, -18px, 0); opacity: 0.5; }
    }
    .bokeh {
        position: absolute;
        border-radius: 9999px;
        pointer-events: none;
        filter: blur(2px);
        animation: bokeh-float ease-in-out infinite;
    }

    @keyframes gift-float-bob {
        0%, 100% { transform: translateY(0) rotate(-1deg); }
        50% { transform: translateY(-10px) rotate(1deg); }
    }
    .gift-float {
        animation: gift-float-bob 4s ease-in-out infinite;
        filter: drop-shadow(0 22px 30px rgba(0, 0, 0, 0.45));
    }

    @keyframes gift-shine-sweep {
        0%, 100% { transform: translateX(-130%) skewX(-18deg); opacity: 0; }
        45% { opacity: 0.6; }
        60% { transform: translateX(160%) skewX(-18deg); opacity: 0; }
    }
    .gift-shine::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, 0.55) 50%, transparent 65%);
        animation: gift-shine-sweep 4.6s ease-in-out infinite;
    }

    @keyframes gift-btn-pulse {
        0%, 100% { box-shadow: 0 18px 40px rgba(212, 175, 55, 0.35), 0 0 0 rgba(243, 211, 107, 0); }
        50% { box-shadow: 0 18px 48px rgba(212, 175, 55, 0.55), 0 0 30px rgba(243, 211, 107, 0.55); }
    }
    @keyframes gift-btn-sheen {
        0% { left: -60%; }
        55%, 100% { left: 130%; }
    }
    .gift-reveal-btn {
        position: relative;
        overflow: hidden;
        animation: gift-btn-pulse 2.6s ease-in-out infinite;
    }
    .gift-reveal-btn::after {
        content: '';
        position: absolute;
        top: 0;
        left: -60%;
        width: 45%;
        height: 100%;
        pointer-events: none;
        background: linear-gradient(100deg, transparent, rgba(255, 255, 255, 0.85), transparent);
        transform: skewX(-20deg);
        animation: gift-btn-sheen 3.2s ease-in-out infinite;
    }

    @keyframes reveal-card-pop {
        0% { opacity: 0; transform: translateY(26px) scale(0.94); }
        60% { opacity: 1; transform: translateY(-4px) scale(1.01); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .reveal-pop {
        animation: reveal-card-pop 0.85s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    @keyframes reveal-name-glow {
        0%, 100% { text-shadow: 0 0 10px rgba(212, 175, 55, 0.35); }
        50% { text-shadow: 0 0 26px rgba(243, 211, 107, 0.95), 0 0 48px rgba(243, 211, 107, 0.45); }
    }
    .reveal-name {
        animation: reveal-name-glow 2.8s ease-in-out infinite;
    }

    @keyframes reveal-photo-glow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(212, 175, 55, 0.5), 0 0 18px rgba(212, 175, 55, 0.35); }
        50% { box-shadow: 0 0 0 8px rgba(212, 175, 55, 0.08), 0 0 36px rgba(243, 211, 107, 0.8); }
    }
    .reveal-photo {
        animation: reveal-photo-glow 3s ease-in-out infinite;
    }

    @keyframes reveal-item-in {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    #recipient-wishlist-list > div {
        animation: reveal-item-in 0.6s ease-out both;
    }
    #recipient-wishlist-list > div:nth-child(2) { animation-delay: 0.08s; }
    #recipient-wishlist-list > div:nth-child(3) { animation-delay: 0.16s; }
    #recipient-wishlist-list > div:nth-child(4) { animation-delay: 0.24s; }

    @keyframes reveal-flash {
        0% { opacity: 0; transform: scale(0.4); }
        25% { opacity: 0.9; }
        100% { opacity: 0; transform: scale(2.2); }
    }
    .reveal-flash-el {
        position: fixed;
        left: 50%;
        top: 50%;
        width: 60vmax;
        height: 60vmax;
        margin: -30vmax 0 0 -30vmax;
        border-radius: 50%;
        pointer-events: none;
        z-index: 65;
        background: radial-gradient(circle, rgba(255, 248, 214, 0.9), rgba(243, 211, 107, 0.35) 40%, transparent 70%);
        animation: reveal-flash 1s ease-out forwards;
    }

    @media (prefers-reduced-motion: reduce) {
        .gift-aura,
        .magic-halo,
        .ambient-sparkle,
        .bokeh,
        .gift-float,
        .gift-shine::after,
        .gift-reveal-btn,
        .gift-reveal-btn::after,
        .reveal-pop,
        .reveal-name,
        .reveal-photo,
        #recipient-wishlist-list > div {
            animation: none !important;
        }
        .magic-halo,
        .ambient-sparkle,
        .bokeh {
            display: none;
        }
    }
</style>

<div class="space-y-8">
    <!-- Event Header & Live Countdown -->
    <div class="card-christmas rounded-3xl p-6 sm:p-8 shadow-2xl text-center space-y-5">
        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#A82032]/30 border border-[#D4AF37]/50 text-[#D4AF37] text-xs font-bold uppercase tracking-widest">
            <span>🎄</span>
            <span>{{ $event->name }}</span>
        </div>

        <h1 class="text-2xl sm:text-4xl font-extrabold text-white">
            Bienvenida a la Experiencia Navideña, <span class="text-[#D4AF37]">{{ $member->first_name }}</span>
        </h1>

        @if ($event->description)
            <p class="text-sm text-white/80 max-w-2xl mx-auto">{{ $event->description }}</p>
        @endif

        <!-- Budget Banner in Peruvian Soles (S/) -->
        <div class="inline-flex flex-wrap items-center justify-center gap-3 px-5 py-2.5 rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/40 text-sm">
            <span class="text-[#D4AF37] font-bold">💰 Presupuesto Oficial:</span>
            <span class="font-extrabold text-white">S/ {{ $minBudget }} — S/ {{ $maxBudget }}</span>
            <span class="text-xs text-white/60">({{ $event->currency ?: 'PEN' }})</span>
        </div>

        <!-- Live Countdown in America/Lima -->
        <div id="gift-countdown" data-target="{{ $celebrationIso }}" class="grid grid-cols-4 gap-3 sm:gap-5 max-w-xl mx-auto pt-2">
            <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-3 sm:p-4">
                <span id="gift-cd-days" class="block text-2xl sm:text-3xl font-extrabold text-[#D4AF37]">00</span>
                <span class="text-[10px] sm:text-xs uppercase tracking-wider text-white/70">Días</span>
            </div>
            <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-3 sm:p-4">
                <span id="gift-cd-hours" class="block text-2xl sm:text-3xl font-extrabold text-[#D4AF37]">00</span>
                <span class="text-[10px] sm:text-xs uppercase tracking-wider text-white/70">Horas</span>
            </div>
            <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-3 sm:p-4">
                <span id="gift-cd-minutes" class="block text-2xl sm:text-3xl font-extrabold text-[#D4AF37]">00</span>
                <span class="text-[10px] sm:text-xs uppercase tracking-wider text-white/70">Minutos</span>
            </div>
            <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-3 sm:p-4">
                <span id="gift-cd-seconds" class="block text-2xl sm:text-3xl font-extrabold text-[#A82032]">00</span>
                <span class="text-[10px] sm:text-xs uppercase tracking-wider text-white/70">Segundos</span>
            </div>
        </div>
    </div>

    <!-- Interactive Gift Box & Secret Reveal Section -->
    @if (! $activeDrawExists)
        <div class="card-christmas rounded-3xl p-8 text-center space-y-4">
            <div class="text-5xl">🎅</div>
            <h2 class="text-xl sm:text-2xl font-bold text-[#D4AF37]">El Sorteo Navideño aún está preparándose</h2>
            <p class="text-sm text-white/75 max-w-lg mx-auto">
                El administrador familiar pronto ejecutará el sorteo inteligente. Mientras tanto, puedes ir armando tu
                <a href="{{ route('participant.my-wishlist') }}" class="text-[#D4AF37] underline font-bold">Lista de Deseos</a>
                para que tu futuro Amigo Secreto sepa qué regalarte.
            </p>
        </div>
    @else
        <!-- Sealed 3D Gift Box Stage (Shown when not yet revealed) -->
        <div
            id="sealed-gift-stage"
            class="{{ $hasRevealed ? 'hidden' : '' }} card-christmas rounded-3xl p-8 sm:p-12 text-center space-y-8 relative overflow-hidden"
        >
            <!-- Decoración mágica del cofre -->
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <span class="bokeh" style="left: 8%; top: 18%; width: 90px; height: 90px; background: rgba(168, 32, 50, 0.5); animation-duration: 9s;"></span>
                <span class="bokeh" style="right: 6%; top: 30%; width: 70px; height: 70px; background: rgba(34, 197, 94, 0.35); animation-duration: 11s; animation-delay: -3s;"></span>
                <span class="bokeh" style="left: 18%; bottom: 14%; width: 60px; height: 60px; background: rgba(212, 175, 55, 0.4); animation-duration: 13s; animation-delay: -6s;"></span>
                <span class="bokeh" style="right: 20%; bottom: 20%; width: 46px; height: 46px; background: rgba(56, 189, 248, 0.3); animation-duration: 10s; animation-delay: -2s;"></span>

                <!-- Guirnalda superior -->
                <div class="absolute inset-x-0 top-0 flex justify-around px-2 py-1.5">
                    @for ($g = 0; $g < 16; $g++)
                        <span
                            class="christmas-bulb w-1.5 h-2.5 rounded-full"
                            style="
                                background-color: {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$g % 4] }};
                                box-shadow: 0 0 8px {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$g % 4] }};
                                animation-delay: {{ ($g * 0.16) }}s;
                            "
                        ></span>
                    @endfor
                </div>

                <!-- Nieve dentro de la tarjeta -->
                @for ($gs = 0; $gs < 14; $gs++)
                    <span
                        class="snowflake absolute text-white/25 select-none"
                        style="
                            left: {{ ($gs * 7.3 + 3) % 96 }}%;
                            font-size: {{ 9 + ($gs % 4) * 3 }}px;
                            animation-duration: {{ 8 + ($gs % 5) * 2 }}s;
                            animation-delay: -{{ ($gs * 1.2) }}s;
                        "
                    >❄</span>
                @endfor
            </div>

            <div class="relative space-y-2">
                <span class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">✨ El Sorteo Ya Está Listo ✨</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Tu Regalo Secreto te Espera</h2>
                <p class="text-sm text-white/75 max-w-lg mx-auto">
                    Presiona el botón mágico para abrir el cofre navideño y descubrir en estricto secreto a qué integrante de la familia tendrás la misión de sorprender este año.
                </p>
            </div>

            <!-- Interactive 3D/CSS Christmas Gift Box -->
            <div class="py-8 flex flex-col items-center justify-center relative">
                <!-- Aura dorada y halo mágico -->
                <div aria-hidden="true" class="gift-aura"></div>
                <div aria-hidden="true" class="magic-halo"></div>

                <!-- Destellos ambientales alrededor del cofre -->
                @php
                    $giftSparkles = [
                        [12, 30, 12, 3.4, 0.0],
                        [86, 26, 14, 4.1, 0.8],
                        [8, 68, 10, 3.8, 1.6],
                        [92, 60, 11, 4.4, 2.2],
                        [22, 82, 9, 3.2, 1.1],
                        [78, 84, 12, 4.0, 2.8],
                        [48, 8, 10, 3.6, 0.5],
                    ];
                @endphp
                @foreach ($giftSparkles as [$spLeft, $spTop, $spSize, $spDuration, $spDelay])
                    <span
                        aria-hidden="true"
                        class="ambient-sparkle select-none"
                        style="
                            left: {{ $spLeft }}%;
                            top: {{ $spTop }}%;
                            font-size: {{ $spSize }}px;
                            animation-duration: {{ $spDuration }}s;
                            animation-delay: -{{ $spDelay }}s;
                        "
                    >✦</span>
                @endforeach

                <!-- Golden Particle Burst Container -->
                <div id="golden-particles" class="pointer-events-none absolute inset-0 flex items-center justify-center"></div>

                <div id="gift-box-wrapper" class="relative z-10 w-44 h-44 sm:w-52 sm:h-52 flex flex-col items-center justify-end select-none">
                    <div class="gift-float flex flex-col items-center justify-end">
                        <!-- Gift Lid + Golden Bow -->
                        <div id="gift-box-lid" class="relative z-20 w-48 sm:w-56 h-12 rounded-xl bg-gradient-to-r from-[#A82032] via-[#C92A3E] to-[#A82032] border-2 border-[#D4AF37] shadow-xl flex items-center justify-center">
                            <!-- Top Ribbon Bow -->
                            <div class="absolute -top-6 flex items-center justify-center">
                                <span class="w-8 h-6 rounded-full border-4 border-[#D4AF37] bg-[#A82032] -rotate-12 -mr-1"></span>
                                <span class="w-4 h-4 rounded-full bg-[#D4AF37] z-10 shadow"></span>
                                <span class="w-8 h-6 rounded-full border-4 border-[#D4AF37] bg-[#A82032] rotate-12 -ml-1"></span>
                            </div>
                            <div class="w-7 h-full bg-[#D4AF37] shadow-inner"></div>
                        </div>

                        <!-- Gift Box Base -->
                        <div class="gift-shine relative z-10 w-44 sm:w-52 h-36 rounded-b-2xl bg-gradient-to-b from-[#A82032] to-[#7A1321] border-2 border-t-0 border-[#D4AF37] shadow-2xl flex items-center justify-center overflow-hidden">
                            <!-- Vertical & Horizontal Golden Ribbons -->
                            <div class="w-7 h-full bg-[#D4AF37] shadow-inner"></div>
                            <div class="absolute inset-x-0 h-6 bg-[#D4AF37] shadow-inner"></div>
                            <span class="relative z-20 text-3xl drop-shadow">🎄</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Authenticated Reveal Action Form / Button -->
            <form id="reveal-gift-form" action="{{ route('participant.my-gift.reveal') }}" method="POST" class="relative max-w-md mx-auto">
                @csrf
                <button
                    type="submit"
                    id="reveal-gift-btn"
                    class="gift-reveal-btn w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-[#D4AF37] via-[#F3D36B] to-[#D4AF37] text-[#101A18] font-extrabold text-base sm:text-lg tracking-wide shadow-2xl shadow-[#D4AF37]/40 hover:scale-105 active:scale-95 transition flex items-center justify-center gap-3 cursor-pointer"
                >
                    <span class="text-2xl">🎁</span>
                    <span id="reveal-btn-text">DESCUBRIR A QUIÉN DEBO REGALAR</span>
                </button>
            </form>
        </div>

        <!-- Revealed Mission Card (Populated either when $hasRevealed is true OR dynamically after POST /my-gift/reveal) -->
        <div
            id="revealed-gift-stage"
            class="{{ $hasRevealed && $revealedRecipient ? '' : 'hidden' }} reveal-pop card-christmas rounded-3xl p-6 sm:p-10 shadow-2xl border-2 border-[#D4AF37] space-y-8 relative overflow-hidden"
        >
            <!-- Destellos de celebración del resultado -->
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <span class="bokeh" style="left: 10%; top: 12%; width: 110px; height: 110px; background: rgba(212, 175, 55, 0.35); animation-duration: 10s;"></span>
                <span class="bokeh" style="right: 8%; bottom: 16%; width: 90px; height: 90px; background: rgba(168, 32, 50, 0.4); animation-duration: 12s; animation-delay: -4s;"></span>
                <span class="bokeh" style="left: 24%; bottom: 6%; width: 70px; height: 70px; background: rgba(34, 197, 94, 0.3); animation-duration: 14s; animation-delay: -7s;"></span>
            </div>

            <div class="relative text-center space-y-2">
                <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-[#D4AF37] text-[#101A18] font-extrabold text-xs uppercase tracking-widest shadow">
                    ✨ Misión Navideña Activada ✨
                </div>
                <h2 id="reveal-headline" class="text-3xl sm:text-5xl font-extrabold text-[#D4AF37] tracking-tight reveal-name">
                    ¡FELICIDADES!
                </h2>
                <p id="reveal-subheadline" class="text-base sm:text-xl font-medium text-white/90">
                    Este año tienes una misión especial.
                </p>
                <p id="reveal-intro" class="text-sm uppercase tracking-[0.25em] text-[#D4AF37] font-bold pt-2">
                    Tu amigo secreto es...
                </p>
            </div>

            <!-- Recipient Spotlight Card -->
            <div class="relative max-w-xl mx-auto rounded-3xl bg-[#101A18]/90 border-2 border-[#D4AF37] p-6 sm:p-8 text-center space-y-4 shadow-2xl">
                <div class="reveal-photo w-28 h-28 mx-auto rounded-full border-4 border-[#D4AF37] overflow-hidden shadow-xl bg-[#123D32] flex items-center justify-center">
                    <img
                        id="recipient-photo"
                        src="{{ ($hasRevealed && $revealedRecipient) ? route('media.member-photo', ['family' => $participant->family_id, 'member' => $revealedRecipient->id]) : '' }}"
                        alt="Foto Amigo Secreto"
                        class="w-full h-full object-cover {{ ($hasRevealed && $revealedRecipient) ? '' : 'hidden' }}"
                    >
                </div>

                <div>
                    <h3 id="recipient-name" class="reveal-name text-2xl sm:text-4xl font-extrabold text-white">
                        {{ ($hasRevealed && $revealedRecipient) ? $revealedRecipient->full_name : '' }}
                    </h3>
                    <p id="recipient-nickname" class="text-sm text-[#D4AF37] font-medium mt-1">
                        @if ($hasRevealed && $revealedRecipient && $revealedRecipient->nickname)
                            “{{ $revealedRecipient->nickname }}”
                        @endif
                    </p>
                </div>

                <p id="recipient-bio" class="text-sm text-white/80 leading-relaxed max-w-md mx-auto">
                    {{ ($hasRevealed && $revealedRecipient) ? ($revealedRecipient->bio ?: 'Integrante especial de nuestra familia.') : '' }}
                </p>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <span class="px-4 py-1.5 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-xs font-bold text-[#D4AF37]">
                        💰 Presupuesto sugerido: S/ {{ $minBudget }} a S/ {{ $maxBudget }}
                    </span>
                </div>
            </div>

            <!-- Assigned Recipient's Wishlist Section -->
            <div class="max-w-2xl mx-auto space-y-4">
                <div class="flex items-center justify-between border-b border-[#D4AF37]/30 pb-2">
                    <h4 class="text-lg font-bold text-[#D4AF37] flex items-center gap-2">
                        <span>⭐</span>
                        <span>Lista de Deseos de tu Amigo Secreto</span>
                    </h4>
                    <a href="{{ route('participant.my-messages') }}" class="text-xs font-bold text-white bg-[#A82032] px-3 py-1.5 rounded-lg border border-[#D4AF37]/50 hover:brightness-110 transition">
                        💌 Enviar Mensaje Anónimo
                    </a>
                </div>

                <div id="recipient-wishlist-list" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if ($hasRevealed && $revealedRecipient)
                        @forelse ($recipientWishlistItems as $item)
                            <div class="rounded-2xl bg-[#101A18]/80 border border-[#D4AF37]/30 p-4 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <h5 class="font-bold text-white text-sm">{{ $item->name }}</h5>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $item->priority === 'high' ? 'bg-[#A82032] text-white' : ($item->priority === 'medium' ? 'bg-[#D4AF37]/20 text-[#D4AF37]' : 'bg-white/10 text-white/70') }}">
                                        {{ $item->priority === 'high' ? 'Alta' : ($item->priority === 'medium' ? 'Media' : 'Baja') }}
                                    </span>
                                </div>
                                @if ($item->description)
                                    <p class="text-xs text-white/75">{{ $item->description }}</p>
                                @endif
                                <div class="flex items-center justify-between pt-1 text-xs">
                                    @if ($item->estimated_price !== null)
                                        <span class="font-bold text-[#D4AF37]">S/ {{ number_format((float) $item->estimated_price, 2) }}</span>
                                    @else
                                        <span class="text-white/40">Precio libre</span>
                                    @endif
                                    @if ($item->reference_url)
                                        <a href="{{ $item->reference_url }}" target="_blank" rel="noopener noreferrer" class="text-[#D4AF37] underline">
                                            Ver referencia ↗
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full rounded-2xl bg-[#101A18]/60 border border-white/10 p-6 text-center text-xs text-white/70">
                                Tu Amigo Secreto aún no ha registrado deseos específicos. ¡Puedes escribirle un mensaje anónimo para pedirle pistas!
                            </div>
                        @endforelse
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    (function () {
        // Countdown timer
        const cdEl = document.getElementById('gift-countdown');
        if (cdEl) {
            const target = new Date(cdEl.dataset.target).getTime();
            const tick = () => {
                const diff = Math.max(0, target - Date.now());
                document.getElementById('gift-cd-days').textContent = String(Math.floor(diff / 86400000)).padStart(2, '0');
                document.getElementById('gift-cd-hours').textContent = String(Math.floor((diff / 3600000) % 24)).padStart(2, '0');
                document.getElementById('gift-cd-minutes').textContent = String(Math.floor((diff / 60000) % 60)).padStart(2, '0');
                document.getElementById('gift-cd-seconds').textContent = String(Math.floor((diff / 1000) % 60)).padStart(2, '0');
            };
            tick();
            setInterval(tick, 1000);
        }

        // Celebración visual al descubrir el amigo secreto
        window.celebrateGiftReveal = function () {
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!reduceMotion) {
                const flash = document.createElement('div');
                flash.className = 'reveal-flash-el';
                document.body.appendChild(flash);
                setTimeout(() => flash.remove(), 1100);
            }

            if (reduceMotion) {
                return;
            }

            const colors = ['#D4AF37', '#F3D36B', '#A82032', '#22C55E', '#FFFFFF', '#E11D48'];
            const layer = document.createElement('div');
            layer.style.cssText = 'position:fixed;inset:0;z-index:60;pointer-events:none;overflow:hidden;';
            document.body.appendChild(layer);

            for (let i = 0; i < 90; i++) {
                const piece = document.createElement('span');
                const width = 6 + Math.random() * 8;
                const height = width * (Math.random() > 0.5 ? 1 : 1.7);
                piece.style.cssText = `position:absolute;left:${Math.random() * 100}%;top:-12%;width:${width}px;height:${height}px;background:${colors[i % colors.length]};border-radius:${Math.random() > 0.5 ? '50%' : '2px'};opacity:0;`;
                layer.appendChild(piece);

                const drift = (Math.random() - 0.5) * 200;
                const spin = 360 + Math.random() * 540;
                piece.animate(
                    [
                        { transform: 'translate3d(0, 0, 0) rotate(0deg)', opacity: 1 },
                        { transform: `translate3d(${drift}px, ${window.innerHeight + 100}px, 0) rotate(${spin}deg)`, opacity: 0.85 },
                    ],
                    {
                        duration: 2400 + Math.random() * 2600,
                        delay: Math.random() * 700,
                        easing: 'cubic-bezier(0.2, 0.6, 0.3, 1)',
                        fill: 'both',
                    }
                );
            }

            setTimeout(() => layer.remove(), 6500);
        };

        // Interactive Gift Box Reveal Handler
        const form = document.getElementById('reveal-gift-form');
        if (!form) return;

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const btn = document.getElementById('reveal-gift-btn');
            const btnText = document.getElementById('reveal-btn-text');
            const boxWrapper = document.getElementById('gift-box-wrapper');
            const boxLid = document.getElementById('gift-box-lid');

            if (btn) btn.disabled = true;
            if (btnText) btnText.textContent = 'ABRIENDO TU REGALO SECRETO...';
            if (boxWrapper) boxWrapper.classList.add('animate-gift-shake');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                if (!response.ok) {
                    form.submit();
                    return;
                }

                const data = await response.json();

                // Play lid opening animation & golden burst before transitioning
                setTimeout(() => {
                    if (boxWrapper) boxWrapper.classList.remove('animate-gift-shake');
                    if (boxLid) boxLid.classList.add('animate-lid-fly');

                    // Spawn golden particles burst & celebratory chime
                    const particlesContainer = document.getElementById('golden-particles');
                    if (particlesContainer) {
                        for (let i = 0; i < 28; i++) {
                            const spark = document.createElement('span');
                            const angle = (Math.PI * 2 * i) / 28;
                            const distance = 70 + Math.random() * 90;
                            const tx = Math.cos(angle) * distance;
                            const ty = Math.sin(angle) * distance - 30;
                            spark.style.cssText = `position:absolute;width:8px;height:8px;border-radius:9999px;background:#D4AF37;box-shadow:0 0 12px #F3D36B;transition:all 650ms cubic-bezier(0.16,1,0.3,1);transform:translate(0,0) scale(1);opacity:1;`;
                            particlesContainer.appendChild(spark);
                            requestAnimationFrame(() => {
                                spark.style.transform = `translate(${tx}px, ${ty}px) scale(0.2)`;
                                spark.style.opacity = '0';
                            });
                        }
                    }

                    try {
                        const AudioCtx = window.AudioContext || window.webkitAudioContext;
                        if (AudioCtx) {
                            const ctx = new AudioCtx();
                            [523.25, 659.25, 783.99, 1046.50].forEach((freq, idx) => {
                                const osc = ctx.createOscillator();
                                const gain = ctx.createGain();
                                osc.type = 'triangle';
                                osc.frequency.value = freq;
                                gain.gain.setValueAtTime(0.06, ctx.currentTime + idx * 0.09);
                                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.09 + 0.35);
                                osc.connect(gain);
                                gain.connect(ctx.destination);
                                osc.start(ctx.currentTime + idx * 0.09);
                                osc.stop(ctx.currentTime + idx * 0.09 + 0.35);
                            });
                        }
                    } catch (audioErr) {}

                    setTimeout(() => {
                        document.getElementById('sealed-gift-stage')?.classList.add('hidden');
                        const revealedStage = document.getElementById('revealed-gift-stage');
                        if (revealedStage) {
                            revealedStage.classList.remove('hidden');
                        }
                        window.celebrateGiftReveal && window.celebrateGiftReveal();

                        if (data.recipient) {
                            const nameEl = document.getElementById('recipient-name');
                            if (nameEl) nameEl.textContent = data.recipient.full_name || '';

                            const nickEl = document.getElementById('recipient-nickname');
                            if (nickEl) {
                                nickEl.textContent = data.recipient.nickname ? `“${data.recipient.nickname}”` : '';
                            }

                            const bioEl = document.getElementById('recipient-bio');
                            if (bioEl) {
                                bioEl.textContent = data.recipient.bio || 'Integrante especial de nuestra familia.';
                            }

                            const photoEl = document.getElementById('recipient-photo');
                            if (photoEl && data.recipient.photo_url) {
                                photoEl.src = data.recipient.photo_url;
                                photoEl.classList.remove('hidden');
                            }
                        }

                        const listEl = document.getElementById('recipient-wishlist-list');
                        if (listEl && Array.isArray(data.wishlist_items)) {
                            if (data.wishlist_items.length === 0) {
                                listEl.innerHTML = '<div class="col-span-full rounded-2xl bg-[#101A18]/60 border border-white/10 p-6 text-center text-xs text-white/70">Tu Amigo Secreto aún no ha registrado deseos específicos. ¡Puedes escribirle un mensaje anónimo para pedirle pistas!</div>';
                            } else {
                                listEl.innerHTML = data.wishlist_items.map(item => `
                                    <div class="rounded-2xl bg-[#101A18]/80 border border-[#D4AF37]/30 p-4 space-y-2">
                                        <div class="flex items-start justify-between gap-2">
                                            <h5 class="font-bold text-white text-sm">${item.name}</h5>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#D4AF37]/20 text-[#D4AF37]">${item.priority}</span>
                                        </div>
                                        ${item.description ? `<p class="text-xs text-white/75">${item.description}</p>` : ''}
                                        <div class="flex items-center justify-between pt-1 text-xs">
                                            <span class="font-bold text-[#D4AF37]">${item.estimated_price ? 'S/ ' + item.estimated_price : 'Precio libre'}</span>
                                            ${item.reference_url ? `<a href="${item.reference_url}" target="_blank" rel="noopener noreferrer" class="text-[#D4AF37] underline">Ver referencia ↗</a>` : ''}
                                        </div>
                                    </div>
                                `).join('');
                            }
                        }
                    }, 700);
                }, 650);
            } catch (err) {
                form.submit();
            }
        });
    })();
</script>
@endsection
