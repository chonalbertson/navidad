@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🧬 Motor de Parentescos e Inferencia</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Relaciones Familiares — {{ $family->name }}</h1>
            <p class="text-xs text-white/75 mt-1">
                Gestiona relaciones directas y derivadas. El motor valida consistencia jerárquica e impide ciclos genealógicos.
            </p>
        </div>

        <form action="{{ route('admin.relationships.infer') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs shadow hover:bg-[#F3D36B] transition">
                ⚡ Ejecutar Inferencia y Persistir Vínculos Derivados
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create Relationship Form -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37]">➕ Registrar Parentesco</h2>

            <form action="{{ route('admin.relationships.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Integrante A *</label>
                    <select name="member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        <option value="">Seleccionar...</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Es (Tipo de Parentesco) *</label>
                    <select name="relationship_type" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        @foreach ($supportedTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">De (Integrante B) *</label>
                    <select name="related_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        <option value="">Seleccionar...</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Notas (Opcional)</label>
                    <input type="text" name="notes" placeholder="Rama materna / paterna..." class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                    Registrar Relación Bidireccional
                </button>
            </form>
        </div>

        <!-- Stored & Inferred Relationships -->
        <div class="lg:col-span-2 space-y-6">
            @if (! empty($resolved['ambiguous']))
                <div class="card-christmas rounded-3xl p-6 space-y-3 border border-amber-400/50">
                    <h2 class="text-base font-bold text-amber-300">⚠️ Vínculos Sugeridos Pendientes de Confirmación ({{ count($resolved['ambiguous']) }})</h2>
                    <div class="space-y-2">
                        @foreach ($resolved['ambiguous'] as $amb)
                            <div class="rounded-xl bg-[#101A18]/90 border border-amber-400/30 p-3 flex items-center justify-between gap-3 text-xs">
                                <div>
                                    <p class="font-bold text-white">{{ $amb['member_name'] }} → <span class="text-[#D4AF37]">{{ $amb['label'] }}</span> de {{ $amb['related_member_name'] }}</p>
                                    <p class="text-[11px] text-white/60">{{ $amb['reason'] }}</p>
                                </div>
                                <form action="{{ route('admin.relationships.infer') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="member_id" value="{{ $amb['member_id'] }}">
                                    <input type="hidden" name="related_member_id" value="{{ $amb['related_member_id'] }}">
                                    <input type="hidden" name="relationship_type" value="{{ $amb['suggested_relationship_type'] }}">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">
                                        Confirmar
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card-christmas rounded-3xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Vínculos Registrados ({{ $relationships->count() }})</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#D4AF37]/30 text-[#D4AF37] uppercase">
                                <th class="py-2.5 px-3">Integrante</th>
                                <th class="py-2.5 px-3">Relación</th>
                                <th class="py-2.5 px-3">Familiar Relacionado</th>
                                <th class="py-2.5 px-3">Origen</th>
                                <th class="py-2.5 px-3 text-right">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @forelse ($relationships as $rel)
                                <tr>
                                    <td class="py-2.5 px-3 font-semibold text-white">{{ $rel->member?->full_name }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] font-bold">
                                            {{ $supportedTypes[$rel->relationship_type] ?? $rel->relationship_type }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 font-semibold text-white">{{ $rel->relatedMember?->full_name }}</td>
                                    <td class="py-2.5 px-3">
                                        @if ($rel->is_direct)
                                            <span class="text-emerald-400">Directo</span>
                                        @else
                                            <span class="text-amber-300">Inferido</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <form action="{{ route('admin.relationships.destroy', $rel->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[#A82032] hover:underline font-bold">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-white/60">No hay parentescos registrados aún.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
