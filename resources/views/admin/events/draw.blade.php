@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🎲 Centro de Ejecución del Sorteo Inteligente • {{ $event->name }}</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Motor Criptográfico CSPRNG + Backtracking MRV</h1>
            <p class="text-xs text-white/75 mt-1">
                Garantiza una biyección perfecta sin auto-asignación ni violación de parentescos. Si una combinación es imposible, informa los conflictos exactos.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('admin.events.restrictions', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-white font-bold">
                ← Revisar Reglas
            </a>
            <a href="{{ route('admin.events.results', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold">
                🏆 Ver Resultados →
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    @php
        $confirmedCount = $participationStats['confirmed'] ?? ($feasibility['stats']['participants_count'] ?? 0);
        $totalParticipantsCount = $participationStats['total'] ?? ($feasibility['stats']['participants_count'] ?? 0);
        $assignedCount = $event->activeDraw?->participants_count ?? 0;
        $unassignedCount = $feasibility['stats']['unassigned_participants_count']
            ?? ($event->activeDraw ? 0 : ($feasibility['stats']['participants_count'] ?? 0));
        $activeRulesCount = $feasibility['stats']['active_rules_count'] ?? 0;
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Confirmados / Total</span>
            <p class="text-2xl font-extrabold text-white">{{ $confirmedCount }} <span class="text-sm font-semibold text-white/60">/ {{ $totalParticipantsCount }}</span></p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Asignaciones del Sorteo</span>
            <p class="text-2xl font-extrabold text-emerald-400">{{ $assignedCount }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Sin Asignación</span>
            <p class="text-2xl font-extrabold {{ $unassignedCount > 0 ? 'text-amber-300' : 'text-white' }}">{{ $unassignedCount }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Restricciones Activas</span>
            <p class="text-2xl font-extrabold text-[#F3D36B]">{{ $activeRulesCount }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Pares Permitidos / Densidad</span>
            <p class="text-xl font-extrabold text-[#D4AF37]">{{ $feasibility['stats']['allowed_pairs'] ?? 0 }} / {{ $feasibility['stats']['total_possible_pairs'] ?? 0 }}</p>
            <span class="text-[11px] text-emerald-400 font-semibold">Densidad: {{ round(($feasibility['stats']['density'] ?? 0) * 100, 1) }}%</span>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Estado del Sorteo</span>
            <p class="text-lg font-extrabold {{ $event->activeDraw ? 'text-[#D4AF37]' : 'text-white' }}">
                {{ $event->activeDraw ? 'Ejecutado (v'.$event->activeDraw->version_number.')' : 'Pendiente' }}
            </p>
        </div>
    </div>

    @if (! empty($feasibility['warnings']))
        <div class="card-christmas rounded-3xl p-6 border-2 border-amber-400/70 bg-amber-500/10 space-y-3">
            <h2 class="text-base font-extrabold text-amber-300">⚠️ Advertencias del Motor de Factibilidad</h2>
            <ul class="space-y-2 text-xs text-amber-100">
                @foreach ($feasibility['warnings'] as $warning)
                    <li class="rounded-xl bg-[#101A18]/85 border border-amber-400/40 p-3">
                        ⚠️ {{ is_array($warning) ? ($warning['message'] ?? implode(' ', $warning)) : $warning }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $conflicts = session('draw_conflicts', $feasibility['conflicts'] ?? []);
        $recommendations = session('draw_recommendations', $feasibility['recommendations'] ?? []);
    @endphp

    <!-- Conflict & Recommendation Diagnostics -->
    @if (! empty($conflicts))
        <div class="card-christmas rounded-3xl p-6 border-2 border-[#A82032] space-y-4">
            <h2 class="text-lg font-extrabold text-[#F3D36B]">⚠️ Reporte de Conflictos Matemáticos</h2>
            <div class="space-y-2 text-xs">
                @foreach ($conflicts as $c)
                    <div class="rounded-xl bg-[#101A18]/90 border border-[#A82032] p-3 text-white">
                        ❌ <strong>{{ $c['type'] ?? 'conflicto' }}:</strong> {{ $c['message'] ?? '' }}
                    </div>
                @endforeach
            </div>

            @if (! empty($recommendations))
                <div class="pt-2">
                    <h3 class="text-xs font-bold uppercase text-[#D4AF37] mb-1">💡 Soluciones Recomendadas:</h3>
                    <ul class="list-disc list-inside text-xs text-white/85 space-y-1">
                        @foreach ($recommendations as $rec)
                            <li>{{ $rec }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Execution or Active Draw Card -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card-christmas rounded-3xl p-6 sm:p-8 space-y-6">
            @if ($event->activeDraw)
                <div class="space-y-3">
                    <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400 text-emerald-300 text-xs font-bold uppercase">
                        ✓ Sorteo Activo Cerrado (Versión #{{ $event->activeDraw->version_number }})
                    </span>
                    <h2 class="text-2xl font-extrabold text-white">El Sorteo Ya Fue Ejecutado</h2>
                    <p class="text-xs text-white/75 leading-relaxed">
                        Ejecutado el <strong>{{ $event->activeDraw->executed_at?->format('d/m/Y H:i:s') }}</strong> con algoritmo
                        <code class="text-[#D4AF37]">{{ $event->activeDraw->algorithm_version }}</code>.
                    </p>
                    <div class="rounded-2xl bg-[#101A18] border border-[#D4AF37]/40 p-3.5 text-xs space-y-1">
                        <span class="block text-[10px] uppercase text-[#D4AF37] font-bold">Hash Criptográfico de Verificación (SHA-256)</span>
                        <code class="block font-mono text-[11px] text-white break-all">{{ $event->activeDraw->verification_hash }}</code>
                    </div>

                    <div class="pt-2 flex flex-wrap gap-3">
                        <a href="{{ route('admin.events.results', $event) }}" class="px-5 py-3 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs shadow-lg">
                            🏆 Ver Tabla de Resultados
                        </a>
                        <a href="{{ route('admin.events.participants', $event) }}" class="px-5 py-3 rounded-xl bg-[#123D32] border border-[#D4AF37] text-white font-bold text-xs">
                            📲 Compartir Códigos por WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Controlled Administrative Annulment Form -->
                <div class="pt-6 border-t border-[#D4AF37]/25 space-y-3">
                    <h3 class="text-sm font-bold text-[#F3D36B]">⚠️ Procedimiento Administrativo de Anulación</h3>
                    <p class="text-xs text-white/70">
                        Si necesitas incorporar un nuevo familiar o cambiar una regla, debes anular formalmente el sorteo actual especificando el motivo para la auditoría.
                    </p>
                    <form action="{{ route('admin.events.draw.annul', $event) }}" method="POST" class="space-y-3 text-xs" onsubmit="return confirm('¿Confirmas la anulación formal del sorteo vigente?')">
                        @csrf
                        <input type="hidden" name="draw_id" value="{{ $event->activeDraw->id }}">
                        <textarea
                            name="reason"
                            rows="2"
                            required
                            placeholder="Motivo obligatorio de anulación (ej. Se incorporó un primo adicional al intercambio)..."
                            class="w-full rounded-xl bg-[#101A18] border border-[#A82032] px-3.5 py-2 text-white"
                        ></textarea>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                            Anular Sorteo Vigente y Desbloquear Evento
                        </button>
                    </form>
                </div>
            @else
                <div class="space-y-4">
                    <h2 class="text-2xl font-extrabold text-white">Ejecutar Sorteo Inteligente</h2>
                    <p class="text-xs text-white/75 leading-relaxed">
                        Al presionar el botón, el motor resolverá una permutación criptográfica aleatoria que cumpla el 100% de las restricciones familiares configuradas y bloqueará la lista de participantes.
                    </p>

                    <form action="{{ route('admin.events.draw.execute', $event) }}" method="POST" class="space-y-4">
                        @csrf
                        <label class="flex items-center gap-2.5 text-xs text-white/85 cursor-pointer">
                            <input type="checkbox" name="notify_participants" value="1" class="rounded bg-[#101A18] border-[#D4AF37]">
                            <span>Registrar notificación de “Sorteo Listo” para los participantes confirmados</span>
                        </label>

                        <button
                            type="submit"
                            class="w-full py-4 rounded-2xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border-2 border-[#D4AF37] text-white font-extrabold text-base shadow-2xl hover:scale-[1.01] transition flex items-center justify-center gap-3 cursor-pointer"
                        >
                            <span class="text-2xl">🎲</span>
                            <span>EJECUTAR SORTEO DE AMIGO SECRETO AHORA</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Draw Versions & Audit History -->
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">📜 Historial de Versiones y Auditoría del Sorteo</h2>

            <div class="space-y-3">
                @forelse ($drawsHistory as $d)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-white">Sorteo Versión #{{ $d->version_number }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $d->status === 'completed' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-[#A82032]/30 text-amber-300' }}">
                                {{ $d->status === 'completed' ? 'Activo / Completado' : 'Anulado' }}
                            </span>
                        </div>
                        <p class="text-white/70">
                            Ejecutado: {{ $d->executed_at?->format('d/m/Y H:i:s') }} por {{ $d->executor?->name ?? 'Admin' }} ({{ $d->participants_count }} participantes)
                        </p>
                        <p class="font-mono text-[10px] text-[#D4AF37] truncate">Hash: {{ $d->verification_hash }}</p>
                        @if ($d->status === 'annulled')
                            <p class="text-[11px] text-amber-300 pt-1">
                                ⚠️ Anulado el {{ $d->annulled_at?->format('d/m/Y H:i') }}: “{{ $d->annulment_reason }}”
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-white/55">Aún no se ha ejecutado ningún sorteo en este evento.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
