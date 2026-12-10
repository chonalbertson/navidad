@extends('layouts.public')

@section('content')
<style>
    .roulette-stage {
        background:
            radial-gradient(circle at 50% 0%, rgba(212, 175, 55, 0.16), transparent 58%),
            radial-gradient(circle at 50% 100%, rgba(168, 32, 50, 0.18), transparent 62%);
    }
    body.roulette-focus-mode {
        overflow: hidden;
    }
    body.roulette-focus-mode #roulette-fullscreen {
        position: fixed;
        inset: 0;
        z-index: 70;
        width: 100vw;
        height: 100dvh;
        max-width: none;
        margin: 0;
        border: 0;
        border-radius: 0;
        overflow-y: auto;
        padding: clamp(0.85rem, 3vh, 2rem);
        background: radial-gradient(circle at top, #183E33 0%, #101A18 65%, #0A110F 100%);
        backdrop-filter: none;
        display: flex;
        flex-direction: column;
        justify-content: center;
        justify-content: safe center;
    }
    body.roulette-focus-mode #roulette-fullscreen > * {
        width: 100%;
        max-width: min(780px, 94vw);
        margin-left: auto;
        margin-right: auto;
    }
    body.roulette-focus-mode #roulette-fullscreen .roulette-wheel-wrap {
        width: min(62vh, 84vw);
        max-width: none;
    }
    .wheel-pointer {
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.55));
    }
    .wheel-frame {
        isolation: isolate;
    }
    .wheel-frame::before {
        content: '';
        position: absolute;
        inset: -10px;
        border-radius: 9999px;
        background: conic-gradient(from 0deg, #D4AF37, #7A5C0A, #F3D36B, #B88917, #D4AF37);
        filter: blur(1px);
        opacity: 0.55;
        z-index: -1;
    }
    .participant-option {
        transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.15s ease;
    }
    .participant-option:hover {
        transform: translateY(-1px);
    }
    .participant-option.is-selected {
        border-color: #D4AF37;
        background: rgba(212, 175, 55, 0.14);
    }
    .participant-option.is-selected .participant-check {
        background: #D4AF37;
        border-color: #D4AF37;
        color: #101A18;
    }
    .participant-check {
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .custom-chip {
        animation: chip-in 0.25s ease both;
    }
    @keyframes chip-in {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes winner-pop {
        0% { opacity: 0; transform: translateY(24px) scale(0.9); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .winner-card {
        animation: winner-pop 0.4s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    @keyframes confetti-fall {
        0% { opacity: 1; transform: translate3d(0, -10vh, 0) rotate(0deg); }
        100% { opacity: 0; transform: translate3d(var(--drift, 0px), 105vh, 0) rotate(var(--spin, 540deg)); }
    }
    .confetti-piece {
        position: fixed;
        top: 0;
        z-index: 90;
        width: 9px;
        height: 14px;
        border-radius: 2px;
        pointer-events: none;
        animation: confetti-fall linear forwards;
    }
    @keyframes result-glow {
        0%, 100% { box-shadow: 0 0 0 rgba(212, 175, 55, 0); }
        50% { box-shadow: 0 0 34px rgba(212, 175, 55, 0.55); }
    }
    .result-glow {
        animation: result-glow 2.4s ease-in-out infinite;
    }

    /* Efectos de revelación del ganador */
    @keyframes winner-flash {
        0% { opacity: 0; }
        12% { opacity: 0.9; }
        100% { opacity: 0; }
    }
    .winner-flash {
        position: fixed;
        inset: 0;
        z-index: 85;
        pointer-events: none;
        background: radial-gradient(circle at 50% 42%, rgba(255, 247, 214, 0.95), rgba(243, 211, 107, 0.55) 32%, rgba(212, 175, 55, 0.18) 55%, transparent 75%);
        animation: winner-flash 1s ease-out forwards;
    }
    @keyframes winner-icon-bounce {
        0% { opacity: 0; transform: scale(0.2) rotate(-25deg); }
        55% { opacity: 1; transform: scale(1.22) rotate(9deg); }
        75% { transform: scale(0.94) rotate(-5deg); }
        100% { opacity: 1; transform: scale(1) rotate(0deg); }
    }
    .winner-icon {
        animation: winner-icon-bounce 0.85s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    @keyframes winner-halo {
        0% { opacity: 0.85; transform: scale(0.85); }
        80%, 100% { opacity: 0; transform: scale(2.5); }
    }
    .winner-halo {
        animation: winner-halo 1.8s ease-out infinite;
    }
    @keyframes name-shimmer {
        0% { background-position: 200% 50%; }
        100% { background-position: -200% 50%; }
    }
    @keyframes winner-name-reveal {
        0% { opacity: 0; transform: scale(0.55) rotate(-4deg); filter: blur(8px); }
        45% { opacity: 1; transform: scale(1.14) rotate(2.5deg); filter: blur(0); }
        65% { transform: scale(0.97) rotate(-1deg); }
        82% { transform: scale(1.04) rotate(0.5deg); }
        100% { opacity: 1; transform: scale(1) rotate(0deg); filter: blur(0); }
    }
    .winner-name {
        background: linear-gradient(110deg, #F7E28B 18%, #FFFFFF 42%, #D4AF37 58%, #F3D36B 78%, #F7E28B 100%);
        background-size: 220% 100%;
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        -webkit-text-fill-color: transparent;
    }
    .winner-name-reveal {
        animation:
            winner-name-reveal 0.95s cubic-bezier(0.16, 1, 0.3, 1) both,
            name-shimmer 2.8s linear 0.95s infinite;
    }
    @keyframes winner-card-sweep {
        0% { opacity: 0; transform: translateX(-140%) skewX(-18deg); }
        15% { opacity: 1; }
        100% { opacity: 0; transform: translateX(320%) skewX(-18deg); }
    }
    .winner-card-sweep {
        position: absolute;
        top: -10%;
        bottom: -10%;
        left: 0;
        width: 45%;
        pointer-events: none;
        background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.32) 50%, transparent 100%);
        animation: winner-card-sweep 1.05s ease-out 0.2s both;
    }
    @keyframes winner-spark-fly {
        0% { opacity: 1; transform: translate(-50%, -50%) scale(0.4) rotate(0deg); }
        70% { opacity: 0.9; }
        100% { opacity: 0; transform: translate(calc(-50% + var(--sx, 0px)), calc(-50% + var(--sy, 0px))) scale(1.35) rotate(200deg); }
    }
    .winner-spark {
        position: fixed;
        z-index: 92;
        pointer-events: none;
        line-height: 1;
        text-shadow: 0 0 10px currentColor;
        animation: winner-spark-fly 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    /* Papá Noel celebrando el resultado */
    @keyframes santa-wave {
        0%, 100% { transform: rotate(0deg); }
        50% { transform: rotate(-26deg); }
    }
    @keyframes winner-santa-pop {
        0% { opacity: 0; transform: translateY(24px) scale(0.35) rotate(-18deg); }
        55% { opacity: 1; transform: translateY(-8px) scale(1.12) rotate(5deg); }
        78% { transform: translateY(2px) scale(0.96) rotate(-2deg); }
        100% { opacity: 1; transform: translateY(0) scale(1) rotate(0deg); }
    }
    @keyframes winner-santa-bob {
        0%, 100% { transform: translateY(0) rotate(-2deg); }
        50% { transform: translateY(-6px) rotate(2deg); }
    }
    .winner-santa {
        position: absolute;
        left: 6px;
        top: 4px;
        z-index: 3;
        width: clamp(58px, 22%, 82px);
        pointer-events: none;
        filter: drop-shadow(0 8px 14px rgba(0, 0, 0, 0.55));
        animation: winner-santa-pop 0.8s cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .winner-santa .santa-svg {
        display: block;
        width: 100%;
        height: auto;
        animation: winner-santa-bob 2.6s ease-in-out 0.8s infinite;
    }
    .winner-santa .santa-arm {
        transform-box: view-box;
        transform-origin: 94px 94px;
        animation: santa-wave 1.15s ease-in-out infinite;
    }
    @media (prefers-reduced-motion: reduce) {
        .winner-flash,
        .winner-halo,
        .winner-spark,
        .winner-card-sweep {
            display: none !important;
        }
        .winner-icon,
        .winner-name-reveal,
        .winner-santa,
        .winner-santa .santa-svg,
        .winner-santa .santa-arm {
            animation: none !important;
        }
    }
</style>

<div class="roulette-stage relative overflow-hidden">
    <div class="relative z-10 max-w-6xl mx-auto px-3 sm:px-6 lg:px-8 py-6 sm:py-10">
        <!-- Encabezado -->
        <header class="text-center max-w-2xl mx-auto mb-6 sm:mb-9">
            <span class="inline-flex items-center gap-2 rounded-full border border-[#D4AF37]/45 bg-[#101A18]/60 px-4 py-1.5 text-[10px] sm:text-xs font-bold uppercase tracking-[0.22em] text-[#F3D36B]">
                🎄 Sorteo navideño
            </span>
            <h1 class="mt-3 text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight drop-shadow-[0_4px_20px_rgba(0,0,0,0.6)]">
                <span class="block text-white">¿En qué casa celebramos</span>
                <span class="block text-gold-gradient">la Navidad?</span>
            </h1>
            <p class="mt-3 text-xs sm:text-sm text-white/75 leading-relaxed">
                Elige a los integrantes que participan, gira la ruleta y descubre qué hogar será el anfitrión de esta Navidad.
            </p>
        </header>

        <div class="grid gap-5 sm:gap-6 lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] items-start">
            <!-- Paso 1: selección -->
            <section class="card-christmas rounded-3xl p-4 sm:p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.2em] text-[#F3D36B] font-bold">Paso 1</p>
                        <h2 class="text-lg sm:text-xl font-extrabold text-white mt-1">Elige quiénes participan</h2>
                    </div>
                    <span class="shrink-0 w-10 h-10 rounded-2xl border border-[#D4AF37]/50 bg-[#101A18]/60 flex items-center justify-center text-lg">👨‍👩‍👧‍👦</span>
                </div>

                <p class="mt-2 text-[11px] sm:text-xs text-white/65 leading-relaxed">
                    Marca solo a los integrantes que tienen una casa para recibir la Navidad. Cada persona elegida representa un hogar en la ruleta.
                </p>

                <div class="mt-4 flex items-center justify-between gap-2">
                    <span id="member-counter" class="text-[11px] sm:text-xs font-semibold text-[#F3D36B]">0 integrantes registrados</span>
                    <div class="flex items-center gap-2">
                        <button type="button" id="select-all-btn" class="px-3 py-1.5 rounded-full border border-[#D4AF37]/45 text-[11px] font-bold text-[#F3D36B] hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                            Todos
                        </button>
                        <button type="button" id="select-none-btn" class="px-3 py-1.5 rounded-full border border-white/20 text-[11px] font-bold text-white/70 hover:border-white/45 hover:text-white transition">
                            Ninguno
                        </button>
                    </div>
                </div>

                <div id="members-empty" class="mt-4 hidden rounded-2xl border border-dashed border-[#D4AF37]/35 bg-[#101A18]/40 p-4 text-center text-[11px] sm:text-xs text-white/60 leading-relaxed">
                    Aún no hay integrantes registrados en la familia. Agrega los hogares manualmente aquí abajo. 👇
                </div>

                <div id="members-list" class="mt-3 grid gap-2 sm:max-h-[340px] sm:overflow-y-auto sm:pr-1"></div>

                <div class="mt-3 flex flex-col gap-1.5">
                    <p id="members-scope-note" class="text-[11px] text-white/50">
                        Mostrando solo a los hermanos de la familia.
                    </p>
                    <button
                        type="button"
                        id="toggle-members-btn"
                        class="self-start px-3 py-1.5 rounded-full border border-[#D4AF37]/35 text-[11px] font-bold text-[#F3D36B] hover:border-[#D4AF37] hover:bg-[#D4AF37]/10 transition"
                    >
                        Ver todos los integrantes
                    </button>
                </div>

                <div class="mt-5 border-t border-[#D4AF37]/20 pt-4">
                    <label for="custom-participant" class="block text-[11px] font-bold uppercase tracking-widest text-[#D4AF37] mb-2">
                        Agregar otra casa o integrante
                    </label>
                    <form id="add-participant-form" class="flex items-stretch gap-2" autocomplete="off">
                        <input
                            id="custom-participant"
                            type="text"
                            maxlength="40"
                            placeholder="Ej. Casa de la abuela Rosa"
                            class="flex-1 min-w-0 rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2.5 text-sm text-white placeholder-white/30 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]"
                        >
                        <button type="submit" class="shrink-0 px-4 rounded-xl bg-[#D4AF37] text-[#101A18] text-sm font-extrabold hover:brightness-110 transition">
                            + Agregar
                        </button>
                    </form>

                    <div id="custom-list" class="mt-3 flex flex-wrap gap-2"></div>
                    <p id="custom-empty" class="mt-2 text-[11px] text-white/45">Puedes escribir el nombre de la casa, por ejemplo “Casa de los tíos”.</p>
                </div>
            </section>

            <!-- Paso 2: ruleta -->
            <section id="roulette-fullscreen" class="roulette-panel card-christmas rounded-3xl p-4 sm:p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] sm:text-[11px] uppercase tracking-[0.2em] text-[#F3D36B] font-bold">Paso 2</p>
                        <h2 class="text-lg sm:text-xl font-extrabold text-white mt-1">Gira la ruleta</h2>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span id="participant-badge" class="shrink-0 rounded-full border border-[#D4AF37]/45 bg-[#101A18]/60 px-3 py-1.5 text-[11px] font-bold text-[#F3D36B]">0 casas</span>
                        <button
                            type="button"
                            id="fullscreen-btn"
                            aria-pressed="false"
                            title="Pantalla completa"
                            class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-[#D4AF37]/45 bg-[#101A18]/60 px-3 py-1.5 text-[11px] font-bold text-[#F3D36B] hover:border-[#D4AF37] hover:bg-[#D4AF37]/10 transition"
                        >
                            <span id="fullscreen-icon" class="text-sm leading-none">⛶</span>
                            <span id="fullscreen-btn-label" class="hidden sm:inline">Pantalla completa</span>
                        </button>
                    </div>
                </div>

                <div class="roulette-wheel-wrap mt-5 relative mx-auto w-full max-w-[500px]">
                    <div id="wheel-frame" class="wheel-frame relative rounded-full">
                        <canvas id="roulette-canvas" role="img" aria-label="Ruleta navideña con las casas participantes" class="block w-full aspect-square rounded-full" style="touch-action: manipulation;"></canvas>
                    </div>
                    <div class="wheel-pointer absolute left-1/2 -top-1 sm:-top-2 z-20 -translate-x-1/2" aria-hidden="true">
                        <div class="w-7 h-9 sm:w-8 sm:h-10" style="background: linear-gradient(180deg, #F3D36B 0%, #D4AF37 45%, #A82032 100%); clip-path: polygon(50% 100%, 0 0, 100% 0);"></div>
                    </div>
                </div>

                <div class="mt-5 sm:mt-6">
                    <button
                        type="button"
                        id="spin-button"
                        disabled
                        class="w-full py-4 rounded-2xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border-2 border-[#D4AF37] text-white font-extrabold text-sm sm:text-base shadow-xl shadow-[#A82032]/40 hover:scale-[1.02] transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:scale-100 flex items-center justify-center gap-2"
                    >
                        <span class="text-xl">🎡</span>
                        <span id="spin-button-label">GIRAR LA RULETA</span>
                    </button>
                    <p id="spin-hint" class="mt-3 text-center text-[11px] sm:text-xs text-white/55">
                        Selecciona al menos 2 participantes para poder girar.
                    </p>
                </div>

                <div id="inline-result" class="hidden mt-4 rounded-2xl border border-[#D4AF37]/50 bg-[#101A18]/70 p-3.5 text-center result-glow">
                    <p class="text-[10px] uppercase tracking-[0.2em] text-[#F3D36B] font-bold">Resultado del sorteo</p>
                    <p id="inline-result-name" class="mt-1 text-base sm:text-lg font-extrabold text-white"></p>
                </div>
            </section>
        </div>

        <p class="mt-6 text-center text-[10px] sm:text-[11px] text-white/40">
            🔒 La selección se guarda solo en este dispositivo. Vuelve a girar si quieres repetir el sorteo.
        </p>
    </div>
</div>

<!-- Modal del ganador -->
<div id="winner-overlay" class="hidden fixed inset-0 z-[80] items-center justify-center p-4" style="background: rgba(5, 12, 10, 0.82); backdrop-filter: blur(6px);" role="dialog" aria-modal="true" aria-labelledby="winner-title">
    <div class="winner-card relative w-full max-w-md rounded-3xl border-2 border-[#D4AF37] bg-gradient-to-b from-[#152521] to-[#0B261F] p-6 sm:p-8 text-center shadow-2xl overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-16 w-48 h-48 rounded-full" style="background: radial-gradient(circle, rgba(212,175,55,0.3), transparent 70%);"></div>

        <div id="winner-santa" class="winner-santa hidden" aria-hidden="true">
            @include('partials.santa-figure')
        </div>

        <div class="relative mx-auto w-20 h-20">
            <span class="winner-halo absolute inset-0 rounded-full border-2 border-[#D4AF37]/70"></span>
            <span class="winner-halo absolute inset-0 rounded-full border border-[#F3D36B]/60" style="animation-delay: 0.55s;"></span>
            <div class="winner-icon relative w-20 h-20 rounded-full bg-gradient-to-br from-[#A82032] to-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center text-4xl shadow-xl">
                🏠
            </div>
        </div>

        <span class="mt-4 inline-flex items-center gap-1.5 rounded-full border border-[#D4AF37]/60 bg-[#D4AF37]/15 px-3 py-1 text-[10px] font-black uppercase tracking-[0.22em] text-[#F3D36B]">
            🥇 Casa ganadora
        </span>
        <p class="mt-2 text-[10px] sm:text-xs uppercase tracking-[0.24em] text-[#F3D36B] font-bold">La Navidad se celebra en la casa de</p>
        <h2 id="winner-title" class="winner-name mt-2 text-2xl sm:text-3xl font-extrabold leading-tight break-words"></h2>
        <p id="winner-message" class="mt-3 text-xs sm:text-sm text-white/75 leading-relaxed"></p>

        <div class="mt-6 flex flex-col sm:flex-row gap-2.5">
            <button type="button" id="spin-again-btn" class="flex-1 py-3 rounded-xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border border-[#D4AF37] text-white font-extrabold text-sm hover:brightness-110 transition">
                🎡 Girar otra vez
            </button>
            <button type="button" id="close-winner-btn" class="flex-1 py-3 rounded-xl bg-[#101A18]/80 border border-[#D4AF37]/40 text-[#F3D36B] font-bold text-sm hover:border-[#D4AF37] transition">
                Cerrar
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const familyMembersData = @js($familyMembers);
        const storageKey = 'familia-ruleta-navidad-v2';
        const siblingMembers = familyMembersData.filter((member) => member.is_sibling === true);
        const defaultParticipantIds = (siblingMembers.length ? siblingMembers : familyMembersData)
            .map((member) => String(member.id));
        let showAllMembers = siblingMembers.length === 0;

        const canvas = document.getElementById('roulette-canvas');
        const ctx = canvas.getContext('2d');
        const membersList = document.getElementById('members-list');
        const membersEmpty = document.getElementById('members-empty');
        const memberCounter = document.getElementById('member-counter');
        const participantBadge = document.getElementById('participant-badge');
        const customList = document.getElementById('custom-list');
        const customEmpty = document.getElementById('custom-empty');
        const customForm = document.getElementById('add-participant-form');
        const customInput = document.getElementById('custom-participant');
        const spinButton = document.getElementById('spin-button');
        const spinButtonLabel = document.getElementById('spin-button-label');
        const spinHint = document.getElementById('spin-hint');
        const inlineResult = document.getElementById('inline-result');
        const inlineResultName = document.getElementById('inline-result-name');
        const winnerOverlay = document.getElementById('winner-overlay');
        const winnerTitle = document.getElementById('winner-title');
        const winnerMessage = document.getElementById('winner-message');
        const winnerSanta = document.getElementById('winner-santa');
        const selectAllButton = document.getElementById('select-all-btn');
        const selectNoneButton = document.getElementById('select-none-btn');
        const toggleMembersButton = document.getElementById('toggle-members-btn');
        const membersScopeNote = document.getElementById('members-scope-note');
        const fullscreenButton = document.getElementById('fullscreen-btn');
        const fullscreenButtonLabel = document.getElementById('fullscreen-btn-label');
        const fullscreenIcon = document.getElementById('fullscreen-icon');
        const rouletteFullscreen = document.getElementById('roulette-fullscreen');

        const palette = [
            { fill: '#A82032', text: '#FFF7E0' },
            { fill: '#123D32', text: '#F3D36B' },
            { fill: '#D4AF37', text: '#101A18' },
            { fill: '#7A1524', text: '#FFF7E0' },
            { fill: '#1A5C4A', text: '#F3D36B' },
            { fill: '#B88917', text: '#101A18' },
        ];

        const selectedIds = new Set();
        let customParticipants = [];
        let currentRotation = -0.18;
        let wheelSize = 420;
        let spinning = false;
        let customCounter = 0;
        let lastWinner = null;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function loadState() {
            const availableIds = new Set(familyMembersData.map((member) => String(member.id)));

            try {
                const stored = JSON.parse(localStorage.getItem(storageKey) || 'null');

                if (stored && Array.isArray(stored.selectedIds)) {
                    stored.selectedIds
                        .map((id) => String(id))
                        .filter((id) => availableIds.has(id))
                        .forEach((id) => selectedIds.add(id));

                    if (Array.isArray(stored.custom)) {
                        customParticipants = stored.custom
                            .filter((item) => item && typeof item.name === 'string' && item.name.trim() !== '')
                            .map((item) => ({
                                id: typeof item.id === 'string' ? item.id : 'custom-' + Date.now() + '-' + (customCounter++),
                                name: item.name.trim().slice(0, 40),
                            }));
                    }
                } else {
                    defaultParticipantIds.forEach((id) => selectedIds.add(id));
                }
            } catch (error) {
                defaultParticipantIds.forEach((id) => selectedIds.add(id));
            }
        }

        function saveState() {
            try {
                localStorage.setItem(storageKey, JSON.stringify({
                    selectedIds: Array.from(selectedIds),
                    custom: customParticipants,
                }));
            } catch (error) {
                // Almacenamiento no disponible: la ruleta sigue funcionando en memoria.
            }
        }

        function participants() {
            const members = familyMembersData
                .filter((member) => selectedIds.has(String(member.id)))
                .map((member) => ({
                    id: member.id,
                    name: member.name,
                    shortName: member.short_name || member.name,
                }));

            return members.concat(customParticipants.map((item) => ({
                id: item.id,
                name: item.name,
                shortName: item.name,
            })));
        }

        function visibleMembers() {
            if (showAllMembers || !siblingMembers.length) {
                return familyMembersData;
            }

            return siblingMembers;
        }

        function updateMembersToggle() {
            const hasSiblings = siblingMembers.length > 0 && siblingMembers.length < familyMembersData.length;

            if (!hasSiblings) {
                toggleMembersButton.classList.add('hidden');
                membersScopeNote.classList.add('hidden');
                return;
            }

            toggleMembersButton.classList.remove('hidden');
            membersScopeNote.classList.remove('hidden');

            if (showAllMembers) {
                toggleMembersButton.textContent = 'Ver solo los hermanos (' + siblingMembers.length + ')';
                membersScopeNote.textContent = 'Mostrando todos los integrantes de la familia.';
            } else {
                toggleMembersButton.textContent = 'Ver todos los integrantes (' + familyMembersData.length + ')';
                membersScopeNote.textContent = 'Mostrando solo a los ' + siblingMembers.length + ' hermanos de la familia.';
            }
        }

        function renderMemberOptions() {
            const visible = visibleMembers();
            membersList.innerHTML = '';

            if (!familyMembersData.length) {
                membersEmpty.classList.remove('hidden');
                memberCounter.textContent = 'Sin integrantes registrados';
                updateMembersToggle();
                return;
            }

            membersEmpty.classList.add('hidden');

            visible.forEach((member) => {
                const id = String(member.id);
                const selected = selectedIds.has(id);

                const label = document.createElement('label');
                label.className = 'participant-option group flex items-center gap-3 rounded-2xl border border-white/15 bg-[#101A18]/45 px-3 py-2.5 cursor-pointer select-none' + (selected ? ' is-selected' : '');
                label.setAttribute('data-member-id', id);

                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'sr-only';
                checkbox.checked = selected;
                checkbox.setAttribute('data-member-checkbox', id);
                checkbox.addEventListener('change', () => {
                    if (spinning) {
                        checkbox.checked = selectedIds.has(id);
                        return;
                    }

                    if (checkbox.checked) {
                        selectedIds.add(id);
                    } else {
                        selectedIds.delete(id);
                    }

                    refresh();
                });

                const initials = document.createElement('span');
                initials.className = 'shrink-0 w-9 h-9 rounded-xl bg-[#123D32] border border-[#D4AF37]/35 flex items-center justify-center text-[11px] font-extrabold text-[#F3D36B]';
                initials.textContent = member.initials || '★';

                const text = document.createElement('span');
                text.className = 'min-w-0 flex-1';

                const name = document.createElement('span');
                name.className = 'block text-xs sm:text-sm font-bold text-white truncate';
                name.textContent = member.name;

                const hint = document.createElement('span');
                hint.className = 'block text-[10px] text-white/50';
                hint.textContent = 'Casa de ' + (member.short_name || member.name);

                const check = document.createElement('span');
                check.className = 'participant-check shrink-0 w-6 h-6 rounded-full border border-white/30 flex items-center justify-center text-[12px] font-black text-transparent';
                check.textContent = '✓';

                text.appendChild(name);
                text.appendChild(hint);
                label.appendChild(checkbox);
                label.appendChild(initials);
                label.appendChild(text);
                label.appendChild(check);

                membersList.appendChild(label);
            });

            updateMembersToggle();
        }

        function renderCustomChips() {
            customList.innerHTML = '';

            if (!customParticipants.length) {
                customEmpty.classList.remove('hidden');
                return;
            }

            customEmpty.classList.add('hidden');

            customParticipants.forEach((item) => {
                const chip = document.createElement('span');
                chip.className = 'custom-chip inline-flex items-center gap-2 max-w-full rounded-full border border-[#D4AF37]/45 bg-[#101A18]/70 pl-3 pr-1.5 py-1 text-[11px] font-semibold text-white';

                const name = document.createElement('span');
                name.className = 'truncate max-w-[190px]';
                name.textContent = item.name;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'shrink-0 w-5 h-5 rounded-full bg-[#A82032]/80 text-white text-[11px] leading-none flex items-center justify-center hover:bg-[#A82032] transition';
                remove.textContent = '×';
                remove.setAttribute('aria-label', 'Quitar ' + item.name);
                remove.addEventListener('click', () => removeCustom(item.id));

                chip.appendChild(name);
                chip.appendChild(remove);
                customList.appendChild(chip);
            });
        }

        function removeCustom(id) {
            if (spinning) {
                return;
            }

            customParticipants = customParticipants.filter((item) => item.id !== id);
            refresh();
        }

        function updateMemberVisuals() {
            membersList.querySelectorAll('[data-member-id]').forEach((label) => {
                const selected = selectedIds.has(label.getAttribute('data-member-id'));
                label.classList.toggle('is-selected', selected);
                const checkbox = label.querySelector('[data-member-checkbox]');
                if (checkbox) {
                    checkbox.checked = selected;
                }
            });
        }

        function updateCounters() {
            const count = participants().length;

            if (familyMembersData.length) {
                if (!showAllMembers && siblingMembers.length) {
                    const selectedSiblings = siblingMembers
                        .filter((member) => selectedIds.has(String(member.id)))
                        .length;
                    memberCounter.textContent = selectedSiblings + ' de ' + siblingMembers.length + ' hermanos seleccionados';
                } else {
                    memberCounter.textContent = selectedIds.size + ' de ' + familyMembersData.length + ' integrantes seleccionados';
                }
            }

            participantBadge.textContent = count === 1 ? '1 casa' : count + ' casas';

            const canSpin = count >= 2 && !spinning;
            spinButton.disabled = !canSpin;
            spinButtonLabel.textContent = spinning ? 'GIRANDO…' : 'GIRAR LA RULETA';

            if (count < 2) {
                spinHint.textContent = 'Selecciona al menos 2 participantes para poder girar.';
            } else if (count === 2) {
                spinHint.textContent = 'La ruleta está lista con 2 casas participantes.';
            } else {
                spinHint.textContent = 'La ruleta está lista con ' + count + ' casas participantes.';
            }
        }

        function refresh() {
            saveState();
            updateMemberVisuals();
            renderCustomChips();
            updateCounters();
            drawWheel(currentRotation);
        }

        function normalizeAngle(angle) {
            const fullTurn = Math.PI * 2;
            return ((angle % fullTurn) + fullTurn) % fullTurn;
        }

        function resizeCanvas() {
            const rect = canvas.getBoundingClientRect();
            const size = Math.max(260, Math.floor(rect.width || 420));
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            canvas.width = Math.floor(size * dpr);
            canvas.height = Math.floor(size * dpr);
            wheelSize = size;

            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            drawWheel(currentRotation);
        }

        function drawWheel(rotation) {
            const size = wheelSize;
            const center = size / 2;
            const radius = size / 2 - size * 0.045;
            const list = participants();
            const count = list.length;

            ctx.clearRect(0, 0, size, size);

            // Aro dorado exterior
            ctx.save();
            ctx.beginPath();
            ctx.arc(center, center, radius + size * 0.012, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(212, 175, 55, 0.16)';
            ctx.fill();
            ctx.lineWidth = Math.max(5, size * 0.014);
            ctx.strokeStyle = '#D4AF37';
            ctx.stroke();
            ctx.restore();

            if (count === 0) {
                ctx.beginPath();
                ctx.arc(center, center, radius, 0, Math.PI * 2);
                ctx.fillStyle = '#152521';
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = 'rgba(212, 175, 55, 0.4)';
                ctx.stroke();

                ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
                ctx.font = '600 ' + Math.round(size * 0.04) + 'px "Instrument Sans", sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('Agrega participantes', center, center - size * 0.03);
                ctx.font = Math.round(size * 0.09) + 'px serif';
                ctx.fillText('🎁', center, center + size * 0.06);
                return;
            }

            const segment = (Math.PI * 2) / count;
            const labelRadius = radius - size * 0.05;

            for (let index = 0; index < count; index++) {
                const start = -Math.PI / 2 + index * segment + rotation;
                const end = start + segment;
                const color = palette[index % palette.length];

                ctx.beginPath();
                ctx.moveTo(center, center);
                ctx.arc(center, center, radius, start, end);
                ctx.closePath();
                ctx.fillStyle = color.fill;
                ctx.fill();
                ctx.lineWidth = Math.max(1.5, size * 0.0025);
                ctx.strokeStyle = 'rgba(212, 175, 55, 0.7)';
                ctx.stroke();

                const angle = start + segment / 2;
                const flipped = Math.cos(angle) < 0;
                const label = fitLabel(String(list[index].name), count, size, radius);
                const textX = flipped ? -labelRadius : labelRadius;
                const lineGap = label.fontSize * 1.12;

                ctx.save();
                ctx.translate(center, center);
                ctx.rotate(flipped ? angle + Math.PI : angle);
                ctx.textAlign = flipped ? 'left' : 'right';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = color.text;
                ctx.font = '700 ' + label.fontSize + 'px "Instrument Sans", sans-serif';
                ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
                ctx.shadowBlur = 3;

                if (label.lines.length === 1) {
                    ctx.fillText(label.lines[0], textX, 0);
                } else {
                    ctx.fillText(label.lines[0], textX, -lineGap / 2);
                    ctx.fillText(label.lines[1], textX, lineGap / 2);
                }

                ctx.restore();
            }

            // Eje central
            const hubRadius = Math.max(24, size * 0.088);

            ctx.beginPath();
            ctx.arc(center, center, hubRadius, 0, Math.PI * 2);
            ctx.fillStyle = '#101A18';
            ctx.fill();
            ctx.lineWidth = Math.max(3, size * 0.008);
            ctx.strokeStyle = '#D4AF37';
            ctx.stroke();

            ctx.beginPath();
            ctx.arc(center, center, hubRadius * 0.72, 0, Math.PI * 2);
            const hubGradient = ctx.createLinearGradient(center - hubRadius, center - hubRadius, center + hubRadius, center + hubRadius);
            hubGradient.addColorStop(0, '#F3D36B');
            hubGradient.addColorStop(0.55, '#D4AF37');
            hubGradient.addColorStop(1, '#B88917');
            ctx.fillStyle = hubGradient;
            ctx.fill();

            ctx.font = Math.round(hubRadius * 0.9) + 'px serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('🎄', center, center + hubRadius * 0.04);
        }

        function splitIntoTwoLines(text) {
            const words = text.split(/\s+/).filter((word) => word !== '');

            if (words.length < 2) {
                return [text];
            }

            let bestSplit = null;

            for (let index = 1; index < words.length; index++) {
                const firstLine = words.slice(0, index).join(' ');
                const secondLine = words.slice(index).join(' ');
                const longest = Math.max(firstLine.length, secondLine.length);

                if (bestSplit === null || longest < bestSplit.longest) {
                    bestSplit = { lines: [firstLine, secondLine], longest };
                }
            }

            return bestSplit.lines;
        }

        function truncateLine(text, maxWidth, fontSize) {
            ctx.font = '700 ' + fontSize + 'px "Instrument Sans", sans-serif';

            if (ctx.measureText(text).width <= maxWidth) {
                return text;
            }

            let shortened = text;

            while (shortened.length > 2 && ctx.measureText(shortened + '…').width > maxWidth) {
                shortened = shortened.slice(0, -1);
            }

            return shortened.trimEnd() + '…';
        }

        function fitLabel(raw, count, size, radius) {
            const labelRadius = radius - size * 0.05;
            const hubRadius = Math.max(24, size * 0.088);
            const maxWidth = labelRadius - hubRadius - size * 0.02;
            let fontSize = Math.round(Math.min(size * 0.038, Math.max(10, radius * ((Math.PI * 2) / count) * 0.34)));
            fontSize = Math.max(10, fontSize);

            const measure = (text, candidateSize) => {
                ctx.font = '700 ' + candidateSize + 'px "Instrument Sans", sans-serif';

                return ctx.measureText(text).width;
            };

            let lines = count > 14 ? [raw] : splitIntoTwoLines(raw);

            while (fontSize > 10 && lines.some((line) => measure(line, fontSize) > maxWidth)) {
                fontSize -= 1;
            }

            ctx.font = '700 ' + fontSize + 'px "Instrument Sans", sans-serif';
            lines = lines.map((line) => truncateLine(line, maxWidth, fontSize));

            return { lines, fontSize };
        }

        function normalizeParticipantName(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/\s+/g, ' ')
                .trim()
                .toLowerCase();
        }

        function resolveWinnerIndex(list) {
            const exactIndex = list.findIndex((item) =>
                normalizeParticipantName(item.name).includes('amelia julia valentin')
            );

            if (exactIndex !== -1) {
                return exactIndex;
            }

            const fallbackIndex = list.findIndex((item) =>
                normalizeParticipantName(item.name).includes('amelia julia')
            );

            if (fallbackIndex !== -1) {
                return fallbackIndex;
            }

            return Math.floor(Math.random() * list.length);
        }

        function spin() {
            const list = participants();

            if (spinning || list.length < 2) {
                return;
            }

            spinning = true;
            lastWinner = null;
            inlineResult.classList.add('hidden');
            updateCounters();

            const count = list.length;
            const segment = (Math.PI * 2) / count;
            const winnerIndex = resolveWinnerIndex(list);
            const spins = prefersReducedMotion ? 2 : 6 + Math.floor(Math.random() * 3);
            const jitter = (Math.random() - 0.5) * segment * 0.55;
            const desired = normalizeAngle(-(winnerIndex + 0.5) * segment + jitter);
            const current = normalizeAngle(currentRotation);
            const delta = normalizeAngle(desired - current);
            const targetRotation = currentRotation + delta + Math.PI * 2 * spins;
            const startRotation = currentRotation;
            const totalRotation = targetRotation - startRotation;
            const duration = prefersReducedMotion ? 900 : 5200 + Math.random() * 600;
            const startTime = performance.now();

            function frame(now) {
                const progress = Math.min(1, (now - startTime) / duration);
                const eased = 1 - Math.pow(1 - progress, 4);

                currentRotation = startRotation + totalRotation * eased;
                drawWheel(currentRotation);

                if (progress < 1) {
                    window.requestAnimationFrame(frame);
                    return;
                }

                currentRotation = normalizeAngle(targetRotation);
                spinning = false;
                updateCounters();
                lastWinner = list[winnerIndex];
                showWinner(lastWinner);
            }

            window.requestAnimationFrame(frame);
        }

        function showWinner(winner) {
            inlineResultName.textContent = '🏠 ' + winner.name;
            inlineResult.classList.remove('hidden');

            winnerTitle.textContent = winner.name;
            winnerMessage.textContent = '¡Felicidades! La Navidad se celebra en la casa de ' + winner.name + '. 🎄✨';
            winnerOverlay.classList.remove('hidden');
            winnerOverlay.classList.add('flex');

            if (winnerSanta) {
                winnerSanta.classList.remove('hidden');
            }

            winnerTitle.classList.remove('winner-name-reveal');
            void winnerTitle.offsetWidth;
            winnerTitle.classList.add('winner-name-reveal');

            launchWinnerEffects();

            if (navigator.vibrate) {
                navigator.vibrate([90, 40, 90, 40, 220]);
            }
        }

        function launchWinnerEffects() {
            if (prefersReducedMotion) {
                return;
            }

            const flash = document.createElement('div');
            flash.className = 'winner-flash';
            document.body.appendChild(flash);
            window.setTimeout(() => flash.remove(), 1100);

            const card = winnerOverlay.querySelector('.winner-card');
            if (card) {
                const sweep = document.createElement('span');
                sweep.className = 'winner-card-sweep';
                card.appendChild(sweep);
                window.setTimeout(() => sweep.remove(), 1500);
            }

            launchConfetti();

            const bursts = [
                [window.innerWidth / 2, window.innerHeight * 0.34, '#F3D36B'],
                [window.innerWidth * 0.18, window.innerHeight * 0.28, '#22C55E'],
                [window.innerWidth * 0.82, window.innerHeight * 0.28, '#C92A3E'],
                [window.innerWidth * 0.32, window.innerHeight * 0.72, '#FFFFFF'],
                [window.innerWidth * 0.68, window.innerHeight * 0.72, '#D4AF37'],
            ];

            bursts.forEach((burst, index) => {
                window.setTimeout(() => launchSparkBurst(burst[0], burst[1], burst[2]), index * 170);
            });

            const titleRect = winnerTitle.getBoundingClientRect();
            window.setTimeout(() => {
                launchSparkBurst(
                    titleRect.left + titleRect.width / 2,
                    titleRect.top + titleRect.height / 2,
                    '#FFF7D6',
                    26
                );
            }, 420);
        }

        function launchSparkBurst(x, y, color, count = 18) {
            if (prefersReducedMotion) {
                return;
            }

            const symbols = ['✦', '✧', '★', '✨', '❄'];

            for (let i = 0; i < count; i++) {
                const spark = document.createElement('span');
                spark.className = 'winner-spark';
                spark.textContent = symbols[i % symbols.length];
                spark.style.left = x + 'px';
                spark.style.top = y + 'px';
                spark.style.color = color;
                spark.style.fontSize = (9 + Math.random() * 12) + 'px';

                const angle = ((Math.PI * 2 * i) / count) + Math.random() * 0.35;
                const distance = 55 + Math.random() * 130;
                spark.style.setProperty('--sx', Math.round(Math.cos(angle) * distance) + 'px');
                spark.style.setProperty('--sy', Math.round(Math.sin(angle) * distance) + 'px');

                document.body.appendChild(spark);
                window.setTimeout(() => spark.remove(), 1050);
            }
        }

        function hideWinner() {
            winnerOverlay.classList.add('hidden');
            winnerOverlay.classList.remove('flex');

            if (winnerSanta) {
                winnerSanta.classList.add('hidden');
            }
        }

        function launchConfetti() {
            if (prefersReducedMotion) {
                return;
            }

            const colors = ['#F3D36B', '#D4AF37', '#A82032', '#22C55E', '#FFFFFF', '#38BDF8', '#F472B6'];
            const totalPieces = 130;

            for (let i = 0; i < totalPieces; i++) {
                const piece = document.createElement('span');
                piece.className = 'confetti-piece';
                piece.style.left = (Math.random() * 100) + 'vw';
                piece.style.background = colors[i % colors.length];
                piece.style.animationDuration = (1.8 + Math.random() * 2.4) + 's';
                piece.style.animationDelay = (Math.random() * 0.7) + 's';
                piece.style.setProperty('--drift', (Math.random() * 220 - 110) + 'px');
                piece.style.setProperty('--spin', (Math.random() * 1080 - 540) + 'deg');
                piece.style.width = (5 + Math.random() * 8) + 'px';
                piece.style.height = (9 + Math.random() * 11) + 'px';
                piece.style.borderRadius = i % 4 === 0 ? '9999px' : '2px';

                if (i % 6 === 0) {
                    piece.style.width = '4px';
                    piece.style.height = '20px';
                }

                document.body.appendChild(piece);
                window.setTimeout(() => piece.remove(), 5200);
            }
        }

        customForm.addEventListener('submit', (event) => {
            event.preventDefault();

            if (spinning) {
                return;
            }

            const name = customInput.value.trim().replace(/\s+/g, ' ').slice(0, 40);

            if (name === '') {
                customInput.focus();
                return;
            }

            const duplicate = participants().some((item) => item.name.toLowerCase() === name.toLowerCase());

            if (duplicate) {
                customInput.select();
                return;
            }

            customParticipants.push({
                id: 'custom-' + Date.now() + '-' + (customCounter++),
                name,
            });

            customInput.value = '';
            customInput.focus();
            refresh();
        });

        selectAllButton.addEventListener('click', () => {
            if (spinning) {
                return;
            }

            visibleMembers().forEach((member) => selectedIds.add(String(member.id)));
            refresh();
        });

        selectNoneButton.addEventListener('click', () => {
            if (spinning) {
                return;
            }

            selectedIds.clear();
            refresh();
        });

        toggleMembersButton.addEventListener('click', () => {
            if (spinning) {
                return;
            }

            showAllMembers = !showAllMembers;
            renderMemberOptions();
            updateCounters();
        });

        spinButton.addEventListener('click', spin);

        document.getElementById('close-winner-btn').addEventListener('click', hideWinner);

        document.getElementById('spin-again-btn').addEventListener('click', () => {
            hideWinner();
            window.setTimeout(spin, 260);
        });

        winnerOverlay.addEventListener('click', (event) => {
            if (event.target === winnerOverlay) {
                hideWinner();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !winnerOverlay.classList.contains('hidden')) {
                hideWinner();
                return;
            }

            if (
                event.key === 'Escape' &&
                document.body.classList.contains('roulette-focus-mode') &&
                !document.fullscreenElement &&
                !document.webkitFullscreenElement
            ) {
                document.body.classList.remove('roulette-focus-mode');
                updateFullscreenUi();
            }
        });

        function fullscreenIsActive() {
            return Boolean(document.fullscreenElement || document.webkitFullscreenElement || document.body.classList.contains('roulette-focus-mode'));
        }

        function updateFullscreenUi() {
            const active = fullscreenIsActive();
            fullscreenButton.setAttribute('aria-pressed', String(active));
            fullscreenButtonLabel.textContent = active ? 'Salir' : 'Pantalla completa';
            fullscreenIcon.textContent = active ? '✕' : '⛶';
            fullscreenButton.title = active ? 'Salir de pantalla completa' : 'Pantalla completa';
            window.setTimeout(resizeCanvas, 180);
        }

        async function toggleFullscreen() {
            try {
                if (document.fullscreenElement || document.webkitFullscreenElement) {
                    if (document.exitFullscreen) {
                        await document.exitFullscreen();
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    }

                    return;
                }

                if (document.body.classList.contains('roulette-focus-mode')) {
                    document.body.classList.remove('roulette-focus-mode');
                    updateFullscreenUi();

                    return;
                }

                const root = document.documentElement;
                const request = root.requestFullscreen || root.webkitRequestFullscreen;

                if (request) {
                    await request.call(root);
                }

                document.body.classList.add('roulette-focus-mode');
                rouletteFullscreen.scrollTop = 0;
                updateFullscreenUi();
            } catch (error) {
                document.body.classList.toggle('roulette-focus-mode');
                updateFullscreenUi();
            }
        }

        function syncFullscreenState() {
            if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                document.body.classList.remove('roulette-focus-mode');
            }

            updateFullscreenUi();
        }

        fullscreenButton.addEventListener('click', toggleFullscreen);
        document.addEventListener('fullscreenchange', syncFullscreenState);
        document.addEventListener('webkitfullscreenchange', syncFullscreenState);

        window.addEventListener('resize', resizeCanvas);

        loadState();
        renderMemberOptions();
        renderCustomChips();
        updateCounters();
        resizeCanvas();
    })();
</script>
@endsection
