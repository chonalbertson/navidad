<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Secreto Navideño — FAMILY VALENTIN SULCA' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#101A18] bg-christmas-gradient text-white antialiased selection:bg-[#D4AF37] selection:text-[#101A18] relative overflow-x-hidden">
    <!-- Festive Top Light Garland -->
    <div class="pointer-events-none fixed top-0 inset-x-0 z-50 flex justify-around px-4 py-1.5 overflow-hidden">
        @for ($i = 0; $i < 20; $i++)
            <span
                class="christmas-bulb w-2.5 h-3.5 rounded-full shadow-lg"
                style="
                    background-color: {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$i % 4] }};
                    box-shadow: 0 0 12px {{ ['#A82032', '#D4AF37', '#22C55E', '#FFFFFF'][$i % 4] }};
                    animation-delay: {{ ($i * 0.15) }}s;
                "
            ></span>
        @endfor
    </div>

    <!-- Animated Snowflakes (Respects prefers-reduced-motion) -->
    <div id="snow-container" aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        @for ($s = 0; $s < 22; $s++)
            <div
                class="snowflake absolute text-white/30 select-none"
                style="
                    left: {{ ($s * 4.5) % 100 }}%;
                    font-size: {{ 10 + ($s % 4) * 4 }}px;
                    animation-duration: {{ 9 + ($s % 6) * 2 }}s;
                    animation-delay: -{{ ($s * 1.1) }}s;
                "
            >❄</div>
        @endfor
    </div>

    <!-- Participant Portal Navigation -->
    <header class="relative z-20 border-b border-[#D4AF37]/30 bg-[#123D32]/85 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                @if (isset($member) && $member->photo_path)
                    <img
                        src="{{ route('media.member-photo', ['family' => $member->family_id, 'member' => $member->id]) }}"
                        alt="{{ $member->full_name }}"
                        class="w-11 h-11 rounded-full object-cover border-2 border-[#D4AF37] shadow-md"
                    >
                @else
                    <div class="w-11 h-11 rounded-full bg-[#A82032] border-2 border-[#D4AF37] flex items-center justify-center font-bold text-white shadow-md">
                        {{ isset($member) ? mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1)) : '🎄' }}
                    </div>
                @endif
                <div>
                    <span class="block text-[11px] uppercase tracking-widest text-[#D4AF37] font-semibold">
                        {{ $event->name ?? 'Intercambio Familiar' }}
                    </span>
                    <span class="block text-base font-bold text-white">
                        Hola, {{ $member->first_name ?? 'Participante' }} ✨
                    </span>
                </div>
            </div>

            <nav class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <a href="{{ route('participant.my-gift') }}" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('participant.my-gift*') ? 'bg-[#A82032] text-white border border-[#D4AF37] shadow-md' : 'text-white/85 hover:bg-white/10' }}">
                    🎁 Mi Regalo
                </a>
                <a href="{{ route('participant.my-wishlist') }}" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('participant.my-wishlist*') ? 'bg-[#A82032] text-white border border-[#D4AF37] shadow-md' : 'text-white/85 hover:bg-white/10' }}">
                    ⭐ Lista de Deseos
                </a>
                <a href="{{ route('participant.my-messages') }}" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('participant.my-messages*') ? 'bg-[#A82032] text-white border border-[#D4AF37] shadow-md' : 'text-white/85 hover:bg-white/10' }}">
                    💌 Mensajes Secretos
                </a>
                <a href="{{ route('participant.my-profile') }}" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('participant.my-profile*') ? 'bg-[#A82032] text-white border border-[#D4AF37] shadow-md' : 'text-white/85 hover:bg-white/10' }}">
                    👤 Mi Perfil
                </a>

                <!-- Optional Chime Music Toggle -->
                <button
                    type="button"
                    id="music-toggle-btn"
                    onclick="window.toggleChristmasMelody && window.toggleChristmasMelody()"
                    class="px-2.5 py-2 rounded-xl text-xs font-medium bg-[#101A18]/70 border border-[#D4AF37]/40 text-[#D4AF37] hover:bg-[#D4AF37]/20 transition"
                    title="Activar/Desactivar melodía navideña"
                >
                    🎵 <span id="music-toggle-label">Música Off</span>
                </button>

                <form action="{{ route('participant.logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-black/40 border border-white/15 text-white/80 hover:text-white hover:border-[#A82032] transition">
                        Salir
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl bg-[#123D32]/90 border border-[#D4AF37] px-4 py-3 text-sm text-white shadow-lg flex items-center gap-3">
                <span class="text-[#D4AF37] text-lg">✨</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-[#A82032]/30 border border-[#A82032] px-4 py-3 text-sm text-white shadow-lg space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    <script>
        (function () {
            let audioCtx = null;
            let playing = false;
            let timerId = null;

            const notes = [
                { f: 659.25, d: 0.28 }, { f: 659.25, d: 0.28 }, { f: 659.25, d: 0.55 },
                { f: 659.25, d: 0.28 }, { f: 659.25, d: 0.28 }, { f: 659.25, d: 0.55 },
                { f: 659.25, d: 0.28 }, { f: 783.99, d: 0.28 }, { f: 523.25, d: 0.42 },
                { f: 587.33, d: 0.18 }, { f: 659.25, d: 0.75 }
            ];

            function playLoop() {
                if (!playing) return;
                if (!audioCtx) {
                    const AudioContext = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContext) return;
                    audioCtx = new AudioContext();
                }
                let offset = audioCtx.currentTime + 0.05;
                notes.forEach((n) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(n.f, offset);
                    gain.gain.setValueAtTime(0.04, offset);
                    gain.gain.exponentialRampToValueAtTime(0.001, offset + n.d);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(offset);
                    osc.stop(offset + n.d);
                    offset += n.d + 0.06;
                });
                timerId = setTimeout(playLoop, 5200);
            }

            window.toggleChristmasMelody = function () {
                playing = !playing;
                const label = document.getElementById('music-toggle-label');
                if (label) {
                    label.textContent = playing ? 'Música On' : 'Música Off';
                }
                if (playing) {
                    playLoop();
                } else if (timerId) {
                    clearTimeout(timerId);
                }
            };
        })();
    </script>
</body>
</html>
