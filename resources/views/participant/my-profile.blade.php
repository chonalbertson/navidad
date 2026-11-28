@extends('layouts.participant')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Profile Form -->
    <div class="lg:col-span-2 card-christmas rounded-3xl p-6 sm:p-8 space-y-6">
        <div class="flex items-center gap-4 border-b border-[#D4AF37]/25 pb-4">
            <img
                src="{{ route('media.member-photo', ['family' => $member->family_id, 'member' => $member->id]) }}"
                alt="{{ $member->full_name }}"
                class="w-16 h-16 rounded-full object-cover border-2 border-[#D4AF37] shadow-lg"
            >
            <div>
                <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">Mi Ficha Familiar</span>
                <h1 class="text-2xl font-extrabold text-white">{{ $member->full_name }}</h1>
                <p class="text-xs text-white/65">Actualiza tu descripción personal y foto para que tu familia te reconozca en el árbol.</p>
            </div>
        </div>

        <form action="{{ route('participant.my-profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Apodo Cariñoso</label>
                    <input
                        type="text"
                        name="nickname"
                        value="{{ old('nickname', $member->nickname) }}"
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                    >
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Celular WhatsApp</label>
                    <input
                        type="text"
                        name="phone"
                        value="{{ old('phone', $member->phone) }}"
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                    >
                </div>
            </div>

            <div>
                <label class="block font-bold uppercase text-[#D4AF37] mb-1">Correo Electrónico (Opcional)</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email', $member->email) }}"
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                >
            </div>

            <div>
                <label class="block font-bold uppercase text-[#D4AF37] mb-1">Sobre Mí / Gustos Personales</label>
                <textarea
                    name="bio"
                    rows="3"
                    placeholder="Cuenta qué colores, hobbies, dulces o estilos te encantan..."
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                >{{ old('bio', $member->bio) }}</textarea>
            </div>

            <div>
                <label class="block font-bold uppercase text-[#D4AF37] mb-1">Actualizar Fotografía</label>
                <input
                    type="file"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-xs text-white"
                >
            </div>

            <button
                type="submit"
                class="px-6 py-3 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-sm shadow-lg hover:bg-[#F3D36B] transition"
            >
                Guardar Cambios en Mi Perfil
            </button>
        </form>
    </div>

    <!-- Participation History -->
    <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
        <h2 class="text-lg font-bold text-[#D4AF37]">🎄 Mis Eventos Familiares</h2>
        <div class="space-y-3">
            @foreach ($history as $record)
                <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-white">{{ $record->event?->name }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#123D32] text-[#D4AF37]">
                            {{ $record->status }}
                        </span>
                    </div>
                    <p class="text-xs text-white/60">
                        Fecha: {{ $record->event?->celebration_date?->format('d/m/Y') ?? '—' }}
                    </p>
                    <p class="text-[11px] text-white/75">
                        {{ $record->has_revealed ? '✅ Regalo revelado' : '🎁 Pendiente de revelar' }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
