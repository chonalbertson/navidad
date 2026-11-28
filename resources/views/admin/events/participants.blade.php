@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <!-- Event Sub-Navigation Header -->
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🙋‍♂️ Participantes y Códigos Secretos • {{ $event->name }}</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Gestión de Participantes y Códigos <code class="text-[#D4AF37]">FVS-XXXX-XXXX</code></h1>
            <p class="text-xs text-white/75 mt-1">
                Incorpora integrantes al evento, genera sus códigos personales secretos y compártelos por WhatsApp.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('admin.events.restrictions', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/50 text-white font-bold hover:border-[#D4AF37]">
                🛡️ Configurar Restricciones →
            </a>
            <a href="{{ route('admin.events.draw', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold hover:brightness-110">
                🎲 Ir al Centro de Sorteo →
            </a>
        </div>
    </div>

    <!-- Participation & Reveal KPIs -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Total Inscritos</span>
            <p class="text-2xl font-extrabold text-white">{{ $stats['total'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Confirmados</span>
            <p class="text-2xl font-extrabold text-emerald-400">{{ $stats['confirmed'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Pendientes</span>
            <p class="text-2xl font-extrabold text-amber-300">{{ $stats['pending'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Regalo Revelado</span>
            <p class="text-2xl font-extrabold text-[#D4AF37]">{{ $stats['revealed'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Sin Revelar</span>
            <p class="text-2xl font-extrabold text-[#A82032]">{{ $stats['unrevealed'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Add Participants Form -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37]">➕ Incorporar Integrantes</h2>

            @if ($event->activeDraw)
                <div class="rounded-2xl bg-[#A82032]/30 border border-[#A82032] p-4 text-xs text-white space-y-2">
                    <p class="font-bold text-[#F3D36B]">🔒 Sorteo Cerrado Activo</p>
                    <p>El evento ya tiene un sorteo ejecutado. Para agregar o quitar participantes debes anular primero el sorteo vigente en el Centro de Sorteo.</p>
                </div>
            @elseif ($availableMembers->isEmpty())
                <div class="rounded-2xl bg-[#101A18]/80 border border-white/10 p-4 text-xs text-white/75">
                    Todos los integrantes de la familia ya están inscritos en este evento.
                    <a href="{{ route('admin.members') }}" class="text-[#D4AF37] underline font-bold block mt-2">+ Crear más integrantes familiares</a>
                </div>
            @else
                <form action="{{ route('admin.events.participants.store', $event) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @foreach ($availableMembers as $member)
                            <label class="flex items-center gap-3 p-2.5 rounded-xl bg-[#101A18]/85 border border-[#D4AF37]/30 cursor-pointer hover:border-[#D4AF37]">
                                <input type="checkbox" name="member_ids[]" value="{{ $member->id }}" checked class="rounded border-[#D4AF37] bg-[#101A18] text-[#A82032]">
                                <span class="font-semibold text-white">{{ $member->full_name }}</span>
                                <span class="ml-auto text-[10px] text-[#D4AF37]">Gen {{ $member->generation_level }}</span>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                        Incorporar Seleccionados y Generar Códigos
                    </button>
                </form>
            @endif

            <!-- Bulk Generate Codes -->
            <form action="{{ route('admin.events.participants.store', $event) }}" method="POST" class="pt-3 border-t border-[#D4AF37]/20">
                @csrf
                <input type="hidden" name="action" value="generate_all_codes">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#123D32] border border-[#D4AF37]/50 text-[#D4AF37] font-bold text-xs hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                    🔑 Generar Códigos Faltantes
                </button>
            </form>
        </div>

        <!-- Participants & Secret Codes Table -->
        <div id="codigos-secretos" class="lg:col-span-2 card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-white">Lista de Participantes y Códigos Personales ({{ $participants->count() }})</h2>

            <div class="space-y-3">
                @forelse ($participants as $participant)
                    @php
                        $plainCode = $decryptedCodes[$participant->id] ?? null;
                        $waUrl = $whatsappShareUrls[$participant->id] ?? null;
                    @endphp
                    <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <img
                                src="{{ route('media.member-photo', ['family' => $family->id, 'member' => $participant->family_member_id]) }}"
                                alt="{{ $participant->member?->full_name }}"
                                class="w-12 h-12 rounded-full object-cover border-2 border-[#D4AF37]"
                            >
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-white text-sm">{{ $participant->member?->full_name }}</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $participant->status === 'confirmed' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300' }}">
                                        {{ $participant->status === 'confirmed' ? 'Confirmado' : $participant->status }}
                                    </span>
                                    @if ($participant->has_revealed)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#D4AF37]/20 text-[#D4AF37] border border-[#D4AF37]/40">
                                            🎁 Reveló ({{ $participant->reveal_count }}x)
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] bg-white/10 text-white/60">
                                            ⏳ Aún no revela
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                                    @if ($plainCode)
                                        <span class="font-mono font-extrabold text-sm tracking-wider px-2.5 py-0.5 rounded bg-[#123D32] border border-[#D4AF37] text-[#D4AF37]">
                                            {{ $plainCode }}
                                        </span>
                                    @else
                                        <span class="text-white/45 italic">Sin código activo</span>
                                    @endif
                                    <span class="text-[11px] text-white/55">
                                        Deseos: {{ $participant->wishlist?->items?->count() ?? 0 }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Participant Actions -->
                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            @if ($participant->status !== 'confirmed' && ! $event->activeDraw)
                                <form action="{{ route('admin.events.participants.confirm', [$event, $participant]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">
                                        ✓ Confirmar
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('admin.events.participants.generate-code', [$event, $participant]) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#123D32] border border-[#D4AF37]/50 text-[#D4AF37] font-semibold hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                                    🔄 {{ $plainCode ? 'Regenerar Código' : 'Generar Código' }}
                                </button>
                            </form>

                            @if ($plainCode)
                                <form action="{{ route('admin.events.participants.revoke-code', [$event, $participant]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-black/50 border border-white/20 text-white/75 hover:text-white">
                                        Revocar
                                    </button>
                                </form>
                            @endif

                            @if ($waUrl)
                                <a
                                    href="{{ $waUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600/90 hover:bg-emerald-500 text-white font-bold"
                                >
                                    📲 WhatsApp Directo
                                </a>
                            @endif

                            <form action="{{ route('admin.events.participants.notify-whatsapp', [$event, $participant]) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-emerald-400/40 text-emerald-300 font-medium" title="Registrar envío por WhatsApp Cloud API">
                                    API
                                </button>
                            </form>

                            @if (! $event->activeDraw)
                                <form action="{{ route('admin.events.participants.destroy', [$event, $participant]) }}" method="POST" onsubmit="return confirm('¿Retirar a este participante del evento?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#A82032]/30 hover:bg-[#A82032] text-white font-semibold">
                                        Quitar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#101A18]/60 border border-white/10 p-8 text-center text-sm text-white/65">
                        Aún no hay participantes en este evento. Usa el panel izquierdo para incorporar a los integrantes familiares.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
