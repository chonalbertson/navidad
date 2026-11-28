@extends('layouts.participant')

@section('content')
@php
    $celebrationIso = $event->celebration_date
        ? $event->celebration_date->copy()->setTimezone('America/Lima')->toIso8601String()
        : \Carbon\Carbon::create((int) date('Y'), 12, 25, 0, 0, 0, 'America/Lima')->toIso8601String();
    $minBudget = number_format((float) $event->min_budget, 2);
    $maxBudget = number_format((float) $event->max_budget, 2);
@endphp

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
            <div class="space-y-2">
                <span class="text-xs uppercase tracking-[0.25em] text-[#D4AF37] font-bold">✨ El Sorteo Ya Está Listo ✨</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white">Tu Regalo Secreto te Espera</h2>
                <p class="text-sm text-white/75 max-w-lg mx-auto">
                    Presiona el botón mágico para abrir el cofre navideño y descubrir en estricto secreto a qué integrante de la familia tendrás la misión de sorprender este año.
                </p>
            </div>

            <!-- Interactive 3D/CSS Christmas Gift Box -->
            <div class="py-8 flex flex-col items-center justify-center relative">
                <!-- Golden Particle Burst Container -->
                <div id="golden-particles" class="pointer-events-none absolute inset-0 flex items-center justify-center"></div>

                <div id="gift-box-wrapper" class="relative w-44 h-44 sm:w-52 sm:h-52 flex flex-col items-center justify-end select-none">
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
                    <div class="relative z-10 w-44 sm:w-52 h-36 rounded-b-2xl bg-gradient-to-b from-[#A82032] to-[#7A1321] border-2 border-t-0 border-[#D4AF37] shadow-2xl flex items-center justify-center overflow-hidden">
                        <!-- Vertical & Horizontal Golden Ribbons -->
                        <div class="w-7 h-full bg-[#D4AF37] shadow-inner"></div>
                        <div class="absolute inset-x-0 h-6 bg-[#D4AF37] shadow-inner"></div>
                        <span class="relative z-20 text-3xl drop-shadow">🎄</span>
                    </div>
                </div>
            </div>

            <!-- Authenticated Reveal Action Form / Button -->
            <form id="reveal-gift-form" action="{{ route('participant.my-gift.reveal') }}" method="POST" class="max-w-md mx-auto">
                @csrf
                <button
                    type="submit"
                    id="reveal-gift-btn"
                    class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-[#D4AF37] via-[#F3D36B] to-[#D4AF37] text-[#101A18] font-extrabold text-base sm:text-lg tracking-wide shadow-2xl shadow-[#D4AF37]/40 hover:scale-105 active:scale-95 transition flex items-center justify-center gap-3 cursor-pointer"
                >
                    <span class="text-2xl">🎁</span>
                    <span id="reveal-btn-text">DESCUBRIR A QUIÉN DEBO REGALAR</span>
                </button>
            </form>
        </div>

        <!-- Revealed Mission Card (Populated either when $hasRevealed is true OR dynamically after POST /my-gift/reveal) -->
        <div
            id="revealed-gift-stage"
            class="{{ $hasRevealed && $revealedRecipient ? '' : 'hidden' }} card-christmas rounded-3xl p-6 sm:p-10 shadow-2xl border-2 border-[#D4AF37] space-y-8"
        >
            <div class="text-center space-y-2">
                <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-[#D4AF37] text-[#101A18] font-extrabold text-xs uppercase tracking-widest shadow">
                    ✨ Misión Navideña Activada ✨
                </div>
                <h2 id="reveal-headline" class="text-3xl sm:text-5xl font-extrabold text-[#D4AF37] tracking-tight">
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
            <div class="max-w-xl mx-auto rounded-3xl bg-[#101A18]/90 border-2 border-[#D4AF37] p-6 sm:p-8 text-center space-y-4 shadow-2xl">
                <div class="w-28 h-28 mx-auto rounded-full border-4 border-[#D4AF37] overflow-hidden shadow-xl bg-[#123D32] flex items-center justify-center">
                    <img
                        id="recipient-photo"
                        src="{{ ($hasRevealed && $revealedRecipient) ? route('media.member-photo', ['family' => $participant->family_id, 'member' => $revealedRecipient->id]) : '' }}"
                        alt="Foto Amigo Secreto"
                        class="w-full h-full object-cover {{ ($hasRevealed && $revealedRecipient) ? '' : 'hidden' }}"
                    >
                </div>

                <div>
                    <h3 id="recipient-name" class="text-2xl sm:text-4xl font-extrabold text-white">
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
