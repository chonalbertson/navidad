@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <!-- Hero Welcome Banner -->
    <div class="card-christmas rounded-3xl p-6 sm:p-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div class="space-y-2">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#A82032]/30 border border-[#D4AF37]/50 text-[#D4AF37] text-xs font-bold uppercase tracking-widest">
                🎄 Centro de Control SaaS • {{ $family->name }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white">
                Panel General de <span class="text-[#D4AF37]">FAMILY VALENTIN SULCA</span>
            </h1>
            <p class="text-xs sm:text-sm text-white/75 max-w-2xl">
                Administra tu árbol genealógico, configura eventos navideños, valida la factibilidad matemática de restricciones y comparte códigos secretos por WhatsApp.
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.family-tree') }}" class="px-4 py-2.5 rounded-xl bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-bold text-xs hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                🌳 Abrir Constructor de Árbol
            </a>
            <a href="{{ route('admin.events') }}" class="px-4 py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-xs hover:brightness-110 transition">
                🎁 Gestionar Eventos y Sorteos
            </a>
        </div>
    </div>

    <!-- KPI Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Familias Registradas</span>
            <p class="text-3xl font-extrabold text-[#D4AF37]">{{ $kpis['total_families'] }}</p>
            <span class="text-[11px] text-white/50">Aislamiento multi-tenant activo</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Integrantes Familiares</span>
            <p class="text-3xl font-extrabold text-white">{{ $kpis['total_members'] }}</p>
            <span class="text-[11px] text-[#D4AF37]">{{ $kpis['total_relationships'] }} vínculos registrados</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Eventos Activos</span>
            <p class="text-3xl font-extrabold text-[#D4AF37]">{{ $kpis['active_events'] }}</p>
            <span class="text-[11px] text-white/50">{{ $kpis['total_events'] }} eventos históricos</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Sorteos Ejecutados</span>
            <p class="text-3xl font-extrabold text-white">{{ $kpis['draws_completed'] }}</p>
            <span class="text-[11px] text-emerald-400">Verificados con SHA-256</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Participantes Confirmados</span>
            <p class="text-3xl font-extrabold text-emerald-400">{{ $kpis['confirmed_participants'] }}</p>
            <span class="text-[11px] text-white/50">Listos para el sorteo</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Participantes Pendientes</span>
            <p class="text-3xl font-extrabold text-amber-300">{{ $kpis['pending_participants'] }}</p>
            <span class="text-[11px] text-white/50">Por confirmar asistencia</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Revelaciones Completadas</span>
            <p class="text-3xl font-extrabold text-[#D4AF37]">{{ $kpis['revelations_completed'] }}</p>
            <span class="text-[11px] text-white/50">Regalos abiertos en el portal</span>
        </div>

        <div class="card-christmas rounded-2xl p-5 space-y-1">
            <span class="text-xs text-white/65">Pendientes por Revelar</span>
            <p class="text-3xl font-extrabold text-[#A82032]">{{ $kpis['revelations_pending'] }}</p>
            <span class="text-[11px] text-white/50">Aún no abren su cofre</span>
        </div>
    </div>

    <!-- Visual Charts & Analytics Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card-christmas rounded-3xl p-6 space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#D4AF37]">📊 Estadísticas de Participación y Revelación</h2>
                <span class="text-xs text-white/60">Métricas en tiempo real</span>
            </div>

            <div class="space-y-4 text-xs">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white">Tasa de Confirmación de Participantes</span>
                        <span class="font-extrabold text-emerald-400">{{ $kpis['confirmation_rate'] ?? 0 }}% ({{ $kpis['confirmed_participants'] }} confirmados)</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-[#101A18] border border-white/10 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-emerald-600 to-emerald-400 transition-all duration-500" style="width: {{ min(100, (float) ($kpis['confirmation_rate'] ?? 0)) }}%"></div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-white">Progreso de Revelación de Regalos Secretos</span>
                        <span class="font-extrabold text-[#D4AF37]">{{ $kpis['revelation_rate'] ?? 0 }}% ({{ $kpis['revelations_completed'] }} revelados)</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-[#101A18] border border-white/10 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-[#A82032] via-[#D4AF37] to-[#F3D36B] transition-all duration-500" style="width: {{ min(100, (float) ($kpis['revelation_rate'] ?? 0)) }}%"></div>
                    </div>
                </div>

                <div class="pt-2 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-[#101A18]/80 border border-[#D4AF37]/30 p-3 flex items-center justify-between">
                        <span class="text-white/70">⭐ Deseos en Listas</span>
                        <span class="text-base font-extrabold text-[#D4AF37]">{{ $kpis['wishlist_items'] ?? 0 }}</span>
                    </div>
                    <div class="rounded-xl bg-[#101A18]/80 border border-[#D4AF37]/30 p-3 flex items-center justify-between">
                        <span class="text-white/70">🧬 Vínculos Familiares</span>
                        <span class="text-base font-extrabold text-white">{{ $kpis['total_relationships'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#D4AF37]">🌳 Distribución Generacional del Árbol</h2>
                <a href="{{ route('admin.family-tree') }}" class="text-xs text-[#D4AF37] hover:underline">Ver Árbol →</a>
            </div>

            @php
                $genLabels = [
                    -1 => 'Gen -1 • Abuelos / Patriarcas',
                    0 => 'Gen 0 • Padres y Tíos',
                    1 => 'Gen +1 • Hijos y Primos',
                    2 => 'Gen +2 • Nietos',
                ];
                $generations = $kpis['generations'] ?? [];
                $maxGenCount = max(1, ! empty($generations) ? max($generations) : 1);
            @endphp

            <div class="space-y-3 text-xs">
                @foreach ($genLabels as $genLevel => $genName)
                    @php
                        $count = (int) ($generations[$genLevel] ?? 0);
                        $pct = round(($count / $maxGenCount) * 100);
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-white/85 font-medium">{{ $genName }}</span>
                            <span class="font-bold text-[#D4AF37]">{{ $count }} integrantes</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-[#101A18] border border-white/10 overflow-hidden">
                            <div class="h-full bg-[#D4AF37] rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Active Events & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card-christmas rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#D4AF37]">🎄 Eventos de la Familia</h2>
                <a href="{{ route('admin.events') }}" class="text-xs font-bold text-[#D4AF37] hover:underline">+ Nuevo Evento</a>
            </div>

            <div class="space-y-3">
                @forelse ($events as $event)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-white text-sm">{{ $event->name }}</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#123D32] border border-[#D4AF37]/40 text-[#D4AF37]">
                                    {{ $event->status }}
                                </span>
                            </div>
                            <p class="text-xs text-white/65 mt-1">
                                📅 {{ $event->celebration_date?->format('d/m/Y H:i') }} • 💰 S/ {{ number_format((float) $event->min_budget, 2) }} - S/ {{ number_format((float) $event->max_budget, 2) }} • 👥 {{ $event->participants_count }} participantes
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-xs">
                            <a href="{{ route('admin.events.participants', $event) }}" class="px-2.5 py-1.5 rounded-lg bg-[#123D32] text-white hover:bg-[#D4AF37] hover:text-[#101A18] transition font-medium">
                                Participantes y Códigos
                            </a>
                            <a href="{{ route('admin.events.restrictions', $event) }}" class="px-2.5 py-1.5 rounded-lg bg-[#123D32] text-white hover:bg-[#D4AF37] hover:text-[#101A18] transition font-medium">
                                Restricciones
                            </a>
                            <a href="{{ route('admin.events.draw', $event) }}" class="px-2.5 py-1.5 rounded-lg bg-[#A82032] text-white hover:brightness-110 transition font-bold">
                                Sorteo
                            </a>
                            <a href="{{ route('admin.events.results', $event) }}" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] hover:bg-[#D4AF37]/20 transition font-medium">
                                Resultados
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#101A18]/60 border border-white/10 p-6 text-center text-xs text-white/65">
                        Aún no hay eventos creados en esta familia. <a href="{{ route('admin.events') }}" class="text-[#D4AF37] underline font-bold">Crea el primer evento navideño aquí</a>.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Recent Audit Trail -->
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#D4AF37]">🔒 Auditoría Reciente</h2>
                <a href="{{ route('admin.settings', ['tab' => 'audit']) }}" class="text-xs text-[#D4AF37] hover:underline">Ver todo</a>
            </div>

            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @forelse ($recentAuditLogs as $log)
                    <div class="rounded-xl bg-[#101A18]/80 border border-white/10 p-3 text-xs space-y-0.5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-[#D4AF37]">{{ $log->action }}</span>
                            <span class="text-[10px] text-white/50">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                        <p class="text-[11px] text-white/65">
                            Por: {{ $log->user?->name ?? 'Participante / Sistema' }} ({{ $log->ip_address ?? '127.0.0.1' }})
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-white/50">Sin registros recientes.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
