@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🛡️ Motor de Reglas y Simulador Bipartito • {{ $event->name }}</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Restricciones Familiares y Matriz de Compatibilidad</h1>
            <p class="text-xs text-white/75 mt-1">
                Activa o desactiva reglas genealógicas, añade bloqueos individuales o excepciones autorizadas y verifica en tiempo real si el sorteo es matemáticamente factible.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('admin.events.participants', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-white font-bold">
                ← Participantes
            </a>
            <a href="{{ route('admin.events.draw', $event) }}" class="px-4 py-2 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                🎲 Ir a Ejecutar Sorteo →
            </a>
        </div>
    </div>

    <!-- Real-Time Feasibility Status Banner -->
    <div class="rounded-3xl p-6 border-2 {{ $feasibility['feasible'] ? 'bg-[#123D32]/90 border-emerald-400' : 'bg-[#A82032]/30 border-[#A82032]' }} flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-xl">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="text-2xl">{{ $feasibility['feasible'] ? '✅' : '⚠️' }}</span>
                <h2 class="text-lg sm:text-xl font-extrabold text-white">
                    {{ $feasibility['feasible']
                        ? 'Factibilidad Matemática Verificada: Existe al menos una biyección válida completa'
                        : 'Sorteo Bloqueado con las Reglas Actuales: Conflicto Combinatorio Detectado' }}
                </h2>
            </div>
            <p class="text-xs text-white/80">
                Participantes confirmados: <strong>{{ $feasibility['stats']['participants_count'] }}</strong> •
                Pares permitidos: <strong>{{ $feasibility['stats']['allowed_pairs'] }} / {{ $feasibility['stats']['total_possible_pairs'] }}</strong> •
                Emparejamiento máximo de Kuhn: <strong>{{ $feasibility['stats']['max_matching_size'] }} / {{ $feasibility['stats']['participants_count'] }}</strong>
                (Densidad: {{ ($feasibility['stats']['density'] ?? 0) * 100 }}%)
            </p>
        </div>

        @if ($feasibility['feasible'])
            <a href="{{ route('admin.events.draw', $event) }}" class="px-5 py-3 rounded-2xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs shadow-lg hover:bg-[#F3D36B] transition shrink-0">
                🚀 Proceder al Sorteo
            </a>
        @endif
    </div>

    <!-- Warnings Notice Box (if any) -->
    @if (! empty($feasibility['warnings']))
        <div class="card-christmas rounded-3xl p-6 border-2 border-amber-400/70 bg-amber-500/10 space-y-3">
            <h3 class="text-base font-bold text-amber-300">⚠️ Advertencias del Simulador de Restricciones</h3>
            <ul class="space-y-2 text-xs text-amber-100">
                @foreach ($feasibility['warnings'] as $warning)
                    <li class="p-3 rounded-xl bg-[#101A18]/85 border border-amber-400/40">
                        ⚠️ {{ is_array($warning) ? ($warning['message'] ?? implode(' ', $warning)) : $warning }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Conflicts & Recommendations Diagnostics (if any) -->
    @if (! empty($feasibility['conflicts']))
        <div class="card-christmas rounded-3xl p-6 border-2 border-[#A82032] space-y-4">
            <h3 class="text-base font-bold text-[#F3D36B]">🔍 Diagnóstico de Conflictos Detectados por el Motor</h3>
            <ul class="space-y-2 text-xs text-white/90">
                @foreach ($feasibility['conflicts'] as $conflict)
                    <li class="p-3 rounded-xl bg-[#101A18]/90 border border-[#A82032]/60">
                        ❌ <strong>[{{ $conflict['type'] }}]</strong> {{ $conflict['message'] }}
                    </li>
                @endforeach
            </ul>

            @if (! empty($feasibility['recommendations']))
                <div class="pt-2">
                    <h4 class="text-xs font-bold uppercase text-[#D4AF37] mb-1.5">💡 Recomendaciones Inteligentes:</h4>
                    <ul class="list-disc list-inside text-xs text-white/80 space-y-1">
                        @foreach ($feasibility['recommendations'] as $rec)
                            <li>{{ $rec }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 8 Family Rules Toggles -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37]">1. Reglas Generales de Parentesco</h2>
            <p class="text-xs text-white/70">
                Por defecto, <strong>Padres ↔ Hijos</strong>, <strong>Esposos / Parejas</strong>, <strong>Hermanos(as)</strong>, <strong>Abuelos ↔ Nietos</strong>, <strong>Tíos ↔ Sobrinos</strong> y <strong>Suegros / Cuñados</strong> están prohibidos. Ajusta las reglas según tu familia.
            </p>

            <form action="{{ route('admin.events.restrictions.sync', $event) }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <input type="hidden" name="action" value="sync">

                @php
                    $rulesLabels = [
                        'forbid_parent_child' => ['label' => 'Prohibir Padres ↔ Hijos (Regla Principal)', 'desc' => 'Impide que padres regalen a sus hijos y viceversa.'],
                        'forbid_spouses' => ['label' => 'Prohibir entre Esposos / Parejas (Regla Principal)', 'desc' => 'Impide que cónyuges o parejas se regalen entre sí.'],
                        'forbid_siblings' => ['label' => 'Prohibir entre Hermanos(as) (Regla Principal)', 'desc' => 'Impide intercambios entre hermanos directos o inferidos.'],
                        'forbid_grandparent_grandchild' => ['label' => 'Prohibir Abuelos ↔ Nietos', 'desc' => 'Impide asignaciones entre abuelos y nietos.'],
                        'forbid_uncle_nephew' => ['label' => 'Prohibir Tíos ↔ Sobrinos', 'desc' => 'Impide asignaciones entre tíos/tías y sobrinos/sobrinas.'],
                        'forbid_in_laws' => ['label' => 'Prohibir Suegros / Cuñados (Familia Política)', 'desc' => 'Impide asignaciones entre suegros, yernos, nueras y cuñados.'],
                        'forbid_cousins' => ['label' => 'Prohibir entre Primos(as)', 'desc' => 'Impide asignaciones entre primos directos o inferidos.'],
                        'forbid_repeat_previous_year' => ['label' => 'Evitar Repetir Amigo Secreto del Año Anterior', 'desc' => 'Evita repetir el mismo destinatario asignado en la edición anterior de la familia.'],
                    ];
                @endphp

                @foreach ($rulesLabels as $key => $info)
                    <label class="flex items-start gap-3 p-3 rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 cursor-pointer hover:border-[#D4AF37]">
                        <input
                            type="checkbox"
                            name="{{ $key }}"
                            value="1"
                            @checked(! empty($restrictionSettings[$key]))
                            @disabled($event->activeDraw !== null)
                            class="mt-0.5 rounded border-[#D4AF37] bg-[#101A18] text-[#A82032]"
                        >
                        <div>
                            <span class="block font-bold text-white">{{ $info['label'] }}</span>
                            <span class="block text-[11px] text-white/60">{{ $info['desc'] }}</span>
                        </div>
                    </label>
                @endforeach

                @if (! $event->activeDraw)
                    <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                        Guardar Reglas y Simular Matriz
                    </button>
                @endif
            </form>
        </div>

        <!-- Custom Blocked Pairs & Exceptions -->
        <div class="lg:col-span-2 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Add Custom Prohibited Pair -->
                <div class="card-christmas rounded-3xl p-6 space-y-4">
                    <h3 class="text-base font-bold text-[#D4AF37]">🚫 2. Bloqueos Individuales</h3>
                    <p class="text-xs text-white/70">Impide que una persona específica le regale a otra (ej. le tocó el año pasado).</p>

                    @if (! $event->activeDraw)
                        <form action="{{ route('admin.events.restrictions.sync', $event) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <input type="hidden" name="action" value="add_custom_pair">
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Quien Regala (Dador)</label>
                                <select name="giver_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                                    <option value="">Seleccionar...</option>
                                    @foreach ($confirmedParticipants as $p)
                                        <option value="{{ $p->family_member_id }}">{{ $p->member?->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">No puede regalar a (Receptor)</label>
                                <select name="receiver_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                                    <option value="">Seleccionar...</option>
                                    @foreach ($confirmedParticipants as $p)
                                        <option value="{{ $p->family_member_id }}">{{ $p->member?->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex items-center gap-2 text-white/80">
                                <input type="checkbox" name="is_bidirectional" value="1" checked class="rounded bg-[#101A18]">
                                <span>Bloqueo en ambos sentidos (A ↔ B)</span>
                            </label>
                            <input type="text" name="reason" placeholder="Motivo (ej. Sorteo anterior)" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-bold">
                                + Agregar Bloqueo Puntual
                            </button>
                        </form>
                    @endif

                    <div class="space-y-2 pt-2">
                        @forelse ($customRestrictions as $cr)
                            <div class="rounded-xl bg-[#101A18] border border-white/10 p-2.5 flex items-center justify-between text-xs">
                                <span>
                                    <strong>{{ $cr->giverMember?->first_name }}</strong>
                                    {{ $cr->is_bidirectional ? '↔' : '→' }}
                                    <strong>{{ $cr->receiverMember?->first_name }}</strong>
                                </span>
                                @if (! $event->activeDraw)
                                    <form action="{{ route('admin.events.restrictions.sync', $event) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="remove_restriction">
                                        <input type="hidden" name="restriction_id" value="{{ $cr->id }}">
                                        <button type="submit" class="text-[#A82032] font-bold">✕</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-[11px] text-white/50">Sin bloqueos puntuales configurados.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Add Authorized Exception Pair -->
                <div class="card-christmas rounded-3xl p-6 space-y-4">
                    <h3 class="text-base font-bold text-emerald-400">✨ 3. Excepciones Autorizadas</h3>
                    <p class="text-xs text-white/70">Autoriza explícitamente un par bloqueado por una regla general (nunca auto-asignación).</p>

                    @if (! $event->activeDraw)
                        <form action="{{ route('admin.events.restrictions.sync', $event) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <input type="hidden" name="action" value="add_exception_pair">
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Dador Autorizado</label>
                                <select name="giver_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                                    <option value="">Seleccionar...</option>
                                    @foreach ($confirmedParticipants as $p)
                                        <option value="{{ $p->family_member_id }}">{{ $p->member?->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Receptor Autorizado</label>
                                <select name="receiver_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                                    <option value="">Seleccionar...</option>
                                    @foreach ($confirmedParticipants as $p)
                                        <option value="{{ $p->family_member_id }}">{{ $p->member?->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex items-center gap-2 text-white/80">
                                <input type="checkbox" name="is_bidirectional" value="1" checked class="rounded bg-[#101A18]">
                                <span>Autorizar en ambos sentidos (A ↔ B)</span>
                            </label>
                            <input type="text" name="reason" placeholder="Motivo de la excepción" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 border border-emerald-400 text-white font-bold">
                                + Autorizar Excepción
                            </button>
                        </form>
                    @endif

                    <div class="space-y-2 pt-2">
                        @forelse ($exceptionRestrictions as $er)
                            <div class="rounded-xl bg-[#101A18] border border-emerald-400/30 p-2.5 flex items-center justify-between text-xs">
                                <span class="text-emerald-300">
                                    ✓ <strong>{{ $er->giverMember?->first_name }}</strong>
                                    {{ $er->is_bidirectional ? '↔' : '→' }}
                                    <strong>{{ $er->receiverMember?->first_name }}</strong>
                                </span>
                                @if (! $event->activeDraw)
                                    <form action="{{ route('admin.events.restrictions.sync', $event) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="remove_restriction">
                                        <input type="hidden" name="restriction_id" value="{{ $er->id }}">
                                        <button type="submit" class="text-[#A82032] font-bold">✕</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-[11px] text-white/50">Sin excepciones configuradas.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- N x N Boolean Compatibility Matrix Preview -->
            @if (! empty($feasibility['matrix']))
                <div class="card-christmas rounded-3xl p-6 space-y-4">
                    <h3 class="text-base font-bold text-[#D4AF37]">🔢 Matriz de Compatibilidad N × N (Filas = Dador, Columnas = Receptor)</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-[11px] border-collapse">
                            <thead>
                                <tr>
                                    <th class="p-2 text-left text-[#D4AF37] border border-white/10">Dador \ Receptor</th>
                                    @foreach ($feasibility['member_ids'] as $colMemberId)
                                        <th class="p-2 text-center text-white border border-white/10">
                                            {{ $membersById[$colMemberId]->first_name ?? '#'.$colMemberId }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($feasibility['member_ids'] as $rowMemberId)
                                    <tr>
                                        <td class="p-2 font-bold text-white border border-white/10">
                                            {{ $membersById[$rowMemberId]->full_name ?? '#'.$rowMemberId }}
                                        </td>
                                        @foreach ($feasibility['member_ids'] as $colMemberId)
                                            @php
                                                $allowed = $feasibility['matrix'][$rowMemberId][$colMemberId] ?? false;
                                            @endphp
                                            <td class="p-2 text-center border border-white/10 {{ $allowed ? 'bg-emerald-500/15 text-emerald-300 font-bold' : 'bg-[#A82032]/25 text-white/40' }}">
                                                {{ $rowMemberId === $colMemberId ? '—' : ($allowed ? '✓' : '✕') }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
