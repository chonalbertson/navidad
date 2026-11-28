@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-6">
        <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🏠 Arquitectura Multi-Familia</span>
        <h1 class="text-2xl font-extrabold text-white mt-1">Gestión de Familias</h1>
        <p class="text-xs text-white/75 mt-1">
            Cada familia cuenta con aislamiento estricto de integrantes, árbol genealógico, eventos, sorteos y archivos multimedia.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create New Family Form -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37]">➕ Registrar Nueva Familia</h2>
            <form action="{{ route('admin.families.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombre de la Familia *</label>
                    <input type="text" name="name" required placeholder="Ej. Familia Valentín Sulca" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Descripción</label>
                    <textarea name="description" rows="3" placeholder="Tradición familiar navideña..." class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Zona Horaria</label>
                        <input type="text" name="timezone" value="America/Lima" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Moneda</label>
                        <input type="text" name="currency" value="PEN" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                    Crear Familia
                </button>
            </form>
        </div>

        <!-- Existing Families List -->
        <div class="lg:col-span-2 space-y-4">
            @foreach ($families as $fam)
                <div class="card-christmas rounded-3xl p-6 space-y-4 {{ $family->id === $fam->id ? 'border-2 border-[#D4AF37]' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-extrabold text-white">{{ $fam->name }}</h3>
                                @if ($family->id === $fam->id)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-[#D4AF37] text-[#101A18]">
                                        Familia Activa
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-white/70 mt-1">{{ $fam->description ?: 'Sin descripción' }}</p>
                            <div class="flex flex-wrap gap-3 mt-2 text-xs text-[#D4AF37]">
                                <span>👨‍👩‍👧‍👦 {{ $fam->members_count }} integrantes</span>
                                <span>🧬 {{ $fam->relationships_count }} vínculos</span>
                                <span>🎄 {{ $fam->events_count }} eventos</span>
                                <span>🌎 {{ $fam->timezone }} ({{ $fam->currency }})</span>
                            </div>
                        </div>

                        @if ($family->id !== $fam->id)
                            <form action="{{ route('admin.switch-family') }}" method="POST">
                                @csrf
                                <input type="hidden" name="family_id" value="{{ $fam->id }}">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] text-xs font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                                    Activar esta Familia
                                </button>
                            </form>
                        @endif
                    </div>

                    <details class="text-xs border-t border-[#D4AF37]/20 pt-3">
                        <summary class="cursor-pointer text-[#D4AF37] font-semibold">✏️ Editar datos de {{ $fam->name }}</summary>
                        <form action="{{ route('admin.families.update', $fam) }}" method="POST" enctype="multipart/form-data" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Nombre</label>
                                <input type="text" name="name" value="{{ $fam->name }}" required class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Moneda</label>
                                <input type="text" name="currency" value="{{ $fam->currency }}" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Descripción</label>
                                <input type="text" name="description" value="{{ $fam->description }}" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">
                                    Guardar Cambios
                                </button>
                            </div>
                        </form>
                    </details>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
