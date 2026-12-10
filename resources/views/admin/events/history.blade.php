@extends('layouts.admin')

@section('content')
@php
    $statusLabels = [
        'draft' => 'Borrador',
        'open' => 'Abierto',
        'ready' => 'Listo para Sortear',
        'drawn' => 'Sorteado',
        'celebrating' => 'En Celebración',
        'finished' => 'Finalizado',
        'cancelled' => 'Cancelado',
    ];
    $currencySymbols = [
        'PEN' => 'S/',
        'USD' => '$',
        'EUR' => '€',
    ];
@endphp

<div class="space-y-8">
    <!-- Header -->
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">📜 Archivo Histórico y Comparativa Interanual • {{ $family->name }}</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Historial de Sorteos y Ediciones Familiares</h1>
            <p class="text-xs text-white/75 mt-1">
                Consulta todas las ediciones pasadas y actuales, revisa sus asignaciones con modo anti-spoiler y compara si algún participante repitió destinatario frente a la edición anterior.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($availableYears->isNotEmpty())
                <form action="{{ route('admin.events.history') }}" method="GET" class="flex items-center gap-2">
                    <select
                        name="year"
                        onchange="this.form.submit()"
                        class="rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-xs text-white focus:border-[#D4AF37] focus:outline-none"
                    >
                        <option value="">Todos los años</option>
                        @foreach ($availableYears as $yr)
                            <option value="{{ $yr }}" @selected((string) ($selectedYear ?? '') === (string) $yr)>Año {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
            @endif

            <button
                type="button"
                onclick="toggleHistorySpoilers()"
                class="px-3.5 py-2 rounded-xl bg-[#101A18] border border-[#D4AF37] text-[#D4AF37] font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition cursor-pointer"
            >
                👁️ Mostrar / Ocultar Destinatarios (Anti-Spoiler)
            </button>

            <a href="{{ route('admin.events') }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-white font-bold hover:border-[#D4AF37] transition">
                🎄 Ir a Eventos
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Total de Ediciones / Eventos</span>
            <p class="text-2xl font-extrabold text-white mt-1">{{ $summary['total_events'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Sorteos Completados</span>
            <p class="text-2xl font-extrabold text-emerald-400 mt-1">{{ $summary['completed_draws'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Participaciones Totales</span>
            <p class="text-2xl font-extrabold text-[#D4AF37] mt-1">{{ $summary['total_participations'] }}</p>
        </div>
        <div class="card-christmas rounded-2xl p-4">
            <span class="text-xs text-white/65">Repeticiones entre Ediciones</span>
            <p class="text-2xl font-extrabold {{ $summary['total_repeats'] > 0 ? 'text-amber-300' : 'text-emerald-400' }} mt-1">{{ $summary['total_repeats'] }}</p>
        </div>
    </div>

    <!-- Events / Years List -->
    <div class="space-y-6">
        @forelse ($events as $event)
            @php
                $eventYear = $eventYears[$event->id] ?? ($event->celebration_date?->format('Y') ?? $event->created_at?->format('Y'));
                $completedDraw = $event->activeDraw
                    ?? $event->draws->where('status', 'completed')->sortByDesc('version_number')->first();
                $comparison = $comparisons[$event->id] ?? [
                    'has_draw' => false,
                    'has_previous' => false,
                    'previous_event_name' => null,
                    'previous_event_year' => null,
                    'repeated_count' => 0,
                    'repeated_assignment_ids' => [],
                ];
                $eventCurrency = strtoupper((string) ($event->currency ?: 'PEN'));
                $currencySymbol = $currencySymbols[$eventCurrency] ?? $eventCurrency;
                $annulledCount = $event->draws->where('status', 'annulled')->count();
            @endphp

            <div class="card-christmas rounded-3xl p-6 space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-[#D4AF37] text-[#101A18]">
                                Año {{ $eventYear }}
                            </span>
                            <h2 class="text-xl font-extrabold text-white">{{ $event->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#123D32] border border-[#D4AF37]/60 text-[#D4AF37]">
                                {{ $statusLabels[$event->status] ?? $event->status }}
                            </span>
                            @if ($completedDraw)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-500/20 border border-emerald-400/50 text-emerald-300">
                                    ✓ Sorteo v#{{ $completedDraw->version_number }} Completado
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-white/10 border border-white/20 text-white/70">
                                    Sin sorteo completado
                                </span>
                            @endif
                            @if ($annulledCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#A82032]/30 border border-[#A82032] text-amber-200">
                                    {{ $annulledCount }} versión(es) anulada(s)
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-4 text-xs text-white/80">
                            <span>📅 <strong>Fecha:</strong> {{ $event->celebration_date?->format('d/m/Y H:i') ?? 'Sin fecha' }}</span>
                            <span>💰 <strong>Presupuesto:</strong> {{ $currencySymbol }} {{ number_format((float) $event->min_budget, 2) }} — {{ $currencySymbol }} {{ number_format((float) $event->max_budget, 2) }} ({{ $eventCurrency }})</span>
                            <span>👥 <strong>Participantes:</strong> {{ $event->confirmed_participants_count }} confirmados / {{ $event->participants_count }} inscritos</span>
                            @if ($completedDraw)
                                <span>🎲 <strong>Ejecutado:</strong> {{ $completedDraw->executed_at?->format('d/m/Y H:i') ?? '—' }} por {{ $completedDraw->executor?->name ?? 'Admin' }}</span>
                            @endif
                        </div>

                        <!-- Year-over-Year Comparison Badge -->
                        <div class="pt-1">
                            @if ($completedDraw && $comparison['has_previous'])
                                @if ($comparison['repeated_count'] === 0)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-emerald-300 text-xs font-bold">
                                        ✓ 0 destinatarios repetidos vs edición anterior ({{ $comparison['previous_event_name'] }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs font-bold">
                                        ⚠️ {{ $comparison['repeated_count'] }} destinatario(s) repetido(s) vs edición anterior ({{ $comparison['previous_event_name'] }})
                                    </span>
                                @endif
                            @elseif ($completedDraw)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#101A18] border border-[#D4AF37]/30 text-[#D4AF37] text-xs font-semibold">
                                    ✨ Primera edición con sorteo completado (sin edición previa para comparar)
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 text-xs shrink-0">
                        <a href="{{ route('admin.events.draw', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-white font-bold hover:border-[#D4AF37] transition">
                            🎲 Centro de Sorteo
                        </a>
                        @if ($completedDraw)
                            <a href="{{ route('admin.events.results', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold hover:bg-[#F3D36B] transition">
                                🏆 Resultados
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Collapsible Assignments Table -->
                @if ($completedDraw && $completedDraw->assignments->isNotEmpty())
                    <details class="rounded-2xl bg-[#101A18]/75 border border-[#D4AF37]/25 p-4 text-xs">
                        <summary class="cursor-pointer font-bold text-[#D4AF37] flex items-center justify-between gap-2 select-none">
                            <span>🎁 Ver tabla de asignaciones del sorteo ({{ $completedDraw->assignments->count() }} pares)</span>
                            <span class="text-[11px] text-white/60 font-normal">Haz clic para desplegar / contraer</span>
                        </summary>

                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-[#D4AF37]/30 text-[#D4AF37] uppercase">
                                        <th class="py-2.5 px-3">Amigo Secreto (Quien Regala)</th>
                                        <th class="py-2.5 px-3">Destinatario (Quien Recibe)</th>
                                        <th class="py-2.5 px-3">Revelación</th>
                                        <th class="py-2.5 px-3">Comparativa vs Edición Anterior</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/10">
                                    @foreach ($completedDraw->assignments as $assignment)
                                        @php
                                            $isRepeated = ! empty($comparison['repeated_assignment_ids'][$assignment->id]);
                                        @endphp
                                        <tr>
                                            <td class="py-2.5 px-3 font-bold text-white">
                                                {{ $assignment->giverMember?->full_name ?? 'Integrante #'.$assignment->giver_member_id }}
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <span class="history-spoiler-receiver blur-sm transition duration-200 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#0B261F] border border-[#D4AF37]/40 text-[#D4AF37] font-bold select-all">
                                                    🎁 {{ $assignment->receiverMember?->full_name ?? 'Integrante #'.$assignment->receiver_member_id }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @if ($assignment->is_revealed)
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold">✅ Revelado</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300">⏳ Pendiente</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @if (! $comparison['has_previous'])
                                                    <span class="text-white/55">—</span>
                                                @elseif ($isRepeated)
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/20 border border-amber-400/50 text-amber-300 font-bold">
                                                        🔁 Repetido vs edición anterior
                                                    </span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300">
                                                        🆕 Nuevo destinatario
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif
            </div>
        @empty
            <div class="card-christmas rounded-3xl p-8 text-center text-sm text-white/70">
                No hay eventos registrados {{ $selectedYear ? "para el año {$selectedYear}" : 'aún en esta familia' }}.
            </div>
        @endforelse
    </div>
</div>

<script>
    function toggleHistorySpoilers() {
        document.querySelectorAll('.history-spoiler-receiver').forEach(function (el) {
            el.classList.toggle('blur-sm');
        });
    }
</script>
@endsection
