@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🎄 Eventos y Celebraciones Familiares</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Gestión de Eventos — {{ $family->name }}</h1>
            <p class="text-xs text-white/75 mt-1">
                Organiza intercambios de Navidad, Año Nuevo, Cumpleaños, Día de la Madre o Padre con presupuesto multi-moneda (<code class="text-[#D4AF37]">PEN / USD / EUR</code>), fecha límite y cuenta regresiva.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if (($availableYears ?? collect())->isNotEmpty())
                <form action="{{ route('admin.events') }}" method="GET" class="flex items-center gap-2">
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
            <a href="{{ route('admin.events.history') }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/50 text-[#D4AF37] font-bold hover:border-[#D4AF37] transition">
                📜 Historial de Sorteos
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create Event Form -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37]">➕ Crear Nuevo Evento</h2>

            <form action="{{ route('admin.events.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombre del Evento *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        placeholder="Ej. Intercambio Navideño Familia Valentín Sulca {{ date('Y') }}"
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                    >
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Tipo de Celebración</label>
                        <select name="event_type" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="christmas">🎄 Navidad</option>
                            <option value="secret_santa">🎁 Amigo Secreto</option>
                            <option value="new_year">🥂 Año Nuevo</option>
                            <option value="birthday">🎂 Cumpleaños</option>
                            <option value="mothers_day">🌹 Día de la Madre</option>
                            <option value="fathers_day">👔 Día del Padre</option>
                            <option value="family_gathering">👨‍👩‍👧‍👦 Reunión Familiar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Fecha Celebración *</label>
                        <input
                            type="datetime-local"
                            name="celebration_date"
                            required
                            value="{{ date('Y') }}-12-24T21:00"
                            class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Moneda *</label>
                        <select name="currency" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            @php $defaultCurrency = old('currency', $family->currency ?? 'PEN'); @endphp
                            <option value="PEN" @selected($defaultCurrency === 'PEN')>PEN (S/)</option>
                            <option value="USD" @selected($defaultCurrency === 'USD')>USD ($)</option>
                            <option value="EUR" @selected($defaultCurrency === 'EUR')>EUR (€)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Presupuesto Mín. *</label>
                        <input type="number" step="0.01" min="0" name="min_budget" value="{{ old('min_budget', '50.00') }}" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Presupuesto Máx. *</label>
                        <input type="number" step="0.01" min="0" name="max_budget" value="{{ old('max_budget', '150.00') }}" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Fecha de Apertura</label>
                        <input
                            type="datetime-local"
                            name="opens_at"
                            value="{{ old('opens_at', now()->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white"
                        >
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Fecha Límite Confirmación</label>
                        <input
                            type="datetime-local"
                            name="registration_deadline"
                            value="{{ old('registration_deadline') }}"
                            class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Descripción / Mensaje Navideño</label>
                    <textarea name="description" rows="3" placeholder="Indicaciones para la entrega de regalos en Nochebuena..." class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white"></textarea>
                </div>

                <div class="rounded-xl bg-[#101A18]/80 border border-[#D4AF37]/30 p-3 text-[11px] text-white/75">
                    🛡️ <strong class="text-[#D4AF37]">Regla activa por defecto:</strong> Padres e hijos no pueden regalarse entre sí. Podrás ajustar todas las reglas en la pestaña de Restricciones.
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                    Crear Evento Familiar
                </button>
            </form>
        </div>

        <!-- Events List -->
        <div class="lg:col-span-2 space-y-4">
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
            @forelse ($events as $event)
                @php
                    $eventYear = $event->celebration_date?->format('Y') ?? $event->created_at?->format('Y');
                    $eventCurrency = strtoupper((string) ($event->currency ?: 'PEN'));
                    $currencySymbol = $currencySymbols[$eventCurrency] ?? $eventCurrency;
                @endphp
                <div class="card-christmas rounded-3xl p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xl font-extrabold text-white">{{ $event->name }}</h3>
                                @if ($eventYear)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37]/15 border border-[#D4AF37]/50 text-[#F3D36B]">
                                        Año {{ $eventYear }}
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#123D32] border border-[#D4AF37] text-[#D4AF37]">
                                    {{ $statusLabels[$event->status] ?? $event->status }}
                                </span>
                                @if ($event->registration_deadline)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#A82032]/25 border border-[#A82032]/60 text-amber-200">
                                        ⏳ Límite confirmación: {{ $event->registration_deadline->format('d/m/Y H:i') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-white/70 mt-1">{{ $event->description ?: 'Sin descripción adicional.' }}</p>

                            <div class="flex flex-wrap gap-4 mt-3 text-xs text-white/85">
                                <span>📅 <strong>Celebración:</strong> {{ $event->celebration_date?->format('d/m/Y H:i') }}</span>
                                @if ($event->opens_at)
                                    <span>🚪 <strong>Apertura:</strong> {{ $event->opens_at->format('d/m/Y H:i') }}</span>
                                @endif
                                <span>💰 <strong>Presupuesto:</strong> {{ $currencySymbol }} {{ number_format((float) $event->min_budget, 2) }} — {{ $currencySymbol }} {{ number_format((float) $event->max_budget, 2) }} ({{ $eventCurrency }})</span>
                                <span>👥 <strong>Confirmados:</strong> {{ $event->confirmed_participants_count }} / {{ $event->participants_count }}</span>
                                <span>🎁 <strong>Revelados:</strong> {{ $event->revealed_participants_count }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Event Workflow Buttons -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2 border-t border-[#D4AF37]/20 text-xs">
                        <a href="{{ route('admin.events.participants', $event) }}" class="py-2.5 px-3 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-center font-bold text-white hover:border-[#D4AF37] transition">
                            1. Participantes
                        </a>
                        <a href="{{ route('admin.events.restrictions', $event) }}" class="py-2.5 px-3 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-center font-bold text-white hover:border-[#D4AF37] transition">
                            2. Reglas y Simulador
                        </a>
                        <a href="{{ route('admin.events.draw', $event) }}" class="py-2.5 px-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-center font-bold text-white hover:brightness-110 transition">
                            3. Ejecutar Sorteo
                        </a>
                        <a href="{{ route('admin.events.results', $event) }}" class="py-2.5 px-3 rounded-xl bg-[#D4AF37] text-[#101A18] text-center font-extrabold hover:bg-[#F3D36B] transition">
                            4. Resultados y Descargas
                        </a>
                    </div>

                    <!-- Edit Event Details Collapsible -->
                    <details class="text-xs pt-1">
                        <summary class="cursor-pointer text-[#D4AF37] font-semibold">✏️ Editar configuración del evento</summary>
                        <form action="{{ route('admin.events.update', $event) }}" method="POST" class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Nombre</label>
                                <input type="text" name="name" value="{{ $event->name }}" required class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Estado</label>
                                <select name="status" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                    @foreach ($statusLabels as $stKey => $stLabel)
                                        <option value="{{ $stKey }}" @selected($event->status === $stKey)>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Fecha Celebración</label>
                                <input type="datetime-local" name="celebration_date" value="{{ $event->celebration_date?->format('Y-m-d\TH:i') }}" required class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Fecha Apertura</label>
                                <input type="datetime-local" name="opens_at" value="{{ $event->opens_at?->format('Y-m-d\TH:i') }}" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Fecha Límite Confirmación</label>
                                <input type="datetime-local" name="registration_deadline" value="{{ $event->registration_deadline?->format('Y-m-d\TH:i') }}" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Moneda</label>
                                <select name="currency" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                    @foreach (['PEN' => 'PEN (S/)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)'] as $currCode => $currLabel)
                                        <option value="{{ $currCode }}" @selected($eventCurrency === $currCode)>{{ $currLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Mín. ({{ $currencySymbol }})</label>
                                <input type="number" step="0.01" name="min_budget" value="{{ $event->min_budget }}" required class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Máx. ({{ $currencySymbol }})</label>
                                <input type="number" step="0.01" name="max_budget" value="{{ $event->max_budget }}" required class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                            </div>
                            <div class="sm:col-span-3 flex flex-wrap items-center justify-between gap-2 pt-1">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">Guardar Cambios</button>
                            </div>
                        </form>
                        <div class="mt-3 pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-3">
                            <form
                                action="{{ route('admin.events.draw.reset', $event) }}"
                                method="POST"
                                class="flex flex-wrap items-center gap-2"
                                onsubmit="return confirmResetDraw(this)"
                            >
                                @csrf
                                <input type="hidden" name="confirmation" value="">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#101A18] hover:bg-amber-900/50 border border-amber-400/50 text-amber-300 font-bold transition">
                                    🔄 Resetear Sorteo
                                </button>
                            </form>

                            <form action="{{ route('admin.events.destroy', $event) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar el evento «{{ addslashes($event->name) }}»?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#A82032]/90 hover:bg-[#A82032] border border-[#D4AF37]/40 text-white font-bold transition">
                                    🗑 Eliminar Evento
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            @empty
                <div class="card-christmas rounded-3xl p-8 text-center text-sm text-white/70">
                    No hay eventos registrados aún. Crea el primero usando el formulario de la izquierda.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
    function confirmResetDraw(form) {
        const typed = window.prompt('Seguridad: escribe exactamente la palabra "reseteo" para reiniciar el sorteo y borrar las asignaciones actuales:');
        if (typed === null || typed.trim().toLowerCase() !== 'reseteo') {
            if (typed !== null) {
                window.alert('Palabra incorrecta. Debes escribir "reseteo" para confirmar.');
            }
            return false;
        }
        form.querySelector('input[name="confirmation"]').value = typed.trim();
        return true;
    }
</script>
@endsection
