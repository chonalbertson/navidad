@extends('layouts.participant')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="card-christmas rounded-3xl p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">⭐ Mis Deseos Navideños</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">{{ $myWishlist->title }}</h1>
            <p class="text-xs sm:text-sm text-white/75 mt-1">
                Agrega ideas de regalo dentro del presupuesto del evento (<strong class="text-[#D4AF37]">S/ {{ number_format((float) $event->min_budget, 2) }} — S/ {{ number_format((float) $event->max_budget, 2) }}</strong>) para ayudar a tu Amigo Secreto.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form to Add New Wishlist Item -->
        <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
            <h2 class="text-lg font-bold text-[#D4AF37] flex items-center gap-2">
                <span>➕</span>
                <span>Agregar Nuevo Deseo</span>
            </h2>

            <form action="{{ route('participant.my-wishlist.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Nombre del Regalo *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        placeholder="Ej. Audífonos Bluetooth, Perfume, Libro..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    >
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Prioridad</label>
                        <select name="priority" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2.5 text-sm text-white">
                            <option value="high">🔥 Alta</option>
                            <option value="medium" selected>⭐ Media</option>
                            <option value="low">🎄 Baja</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Precio Est. (S/)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="estimated_price"
                            placeholder="85.00"
                            class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2.5 text-sm text-white"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Descripción / Talla / Color</label>
                    <textarea
                        name="description"
                        rows="2"
                        placeholder="Detalles útiles como talla M, color negro, edición en español..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white"
                    ></textarea>
                </div>

                <div>
                    <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Enlace de Referencia (Opcional)</label>
                    <input
                        type="url"
                        name="reference_url"
                        placeholder="https://..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                    >
                </div>

                <div>
                    <label class="block font-semibold text-[#D4AF37] uppercase mb-1">Comentarios Adicionales</label>
                    <input
                        type="text"
                        name="comments"
                        placeholder="Dónde conseguirlo o alternativas..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition"
                >
                    Guardar en Mi Lista
                </button>
            </form>
        </div>

        <!-- My Wishlist Items List -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card-christmas rounded-3xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white flex items-center justify-between">
                    <span>🎁 Mis Regalos Sugeridos ({{ $myWishlist->items->count() }})</span>
                    <span class="text-xs text-[#D4AF37]">Solo visible para ti y quien te regale</span>
                </h2>

                @forelse ($myWishlist->items as $item)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-white">{{ $item->name }}</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $item->priority === 'high' ? 'bg-[#A82032] text-white' : ($item->priority === 'medium' ? 'bg-[#D4AF37]/20 text-[#D4AF37]' : 'bg-white/10 text-white/70') }}">
                                        Prioridad {{ $item->priority === 'high' ? 'Alta' : ($item->priority === 'medium' ? 'Media' : 'Baja') }}
                                    </span>
                                </div>
                                @if ($item->description)
                                    <p class="text-xs text-white/75 mt-1">{{ $item->description }}</p>
                                @endif
                                @if ($item->comments)
                                    <p class="text-[11px] text-white/55 italic mt-1">Nota: {{ $item->comments }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($item->estimated_price !== null)
                                    <span class="px-2.5 py-1 rounded-lg bg-[#123D32] border border-[#D4AF37]/40 text-xs font-bold text-[#D4AF37]">
                                        S/ {{ number_format((float) $item->estimated_price, 2) }}
                                    </span>
                                @endif

                                <form action="{{ route('participant.my-wishlist.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Eliminar este deseo de tu lista?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#A82032]/30 hover:bg-[#A82032] text-xs text-white transition">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>

                        @if ($item->reference_url)
                            <div class="text-xs">
                                <a href="{{ $item->reference_url }}" target="_blank" rel="noopener noreferrer" class="text-[#D4AF37] hover:underline">
                                    🔗 Ver enlace de referencia ↗
                                </a>
                            </div>
                        @endif

                        <!-- Quick Inline Edit Collapsible -->
                        <details class="text-xs pt-1 border-t border-white/10">
                            <summary class="cursor-pointer text-[#D4AF37] font-medium">✏️ Editar deseo</summary>
                            <form action="{{ route('participant.my-wishlist.update', $item) }}" method="POST" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $item->name }}" required class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                <select name="priority" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                    <option value="high" @selected($item->priority === 'high')>Alta</option>
                                    <option value="medium" @selected($item->priority === 'medium')>Media</option>
                                    <option value="low" @selected($item->priority === 'low')>Baja</option>
                                </select>
                                <input type="number" step="0.01" name="estimated_price" value="{{ $item->estimated_price }}" placeholder="Precio S/" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                <input type="url" name="reference_url" value="{{ $item->reference_url }}" placeholder="URL" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                <input type="text" name="description" value="{{ $item->description }}" placeholder="Descripción" class="sm:col-span-2 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                <button type="submit" class="sm:col-span-2 py-2 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">Actualizar Deseo</button>
                            </form>
                        </details>
                    </div>
                @empty
                    <div class="rounded-2xl bg-[#101A18]/60 border border-white/10 p-8 text-center text-sm text-white/70">
                        Aún no has agregado deseos a tu lista. ¡Usa el formulario de la izquierda para añadir tu primera idea de regalo!
                    </div>
                @endforelse
            </div>

            <!-- Assigned Recipient's Wishlist (Only if participant already revealed their assignment) -->
            @if ($assignedRecipient && $recipientWishlist)
                <div class="card-christmas rounded-3xl p-6 space-y-4 border-2 border-[#D4AF37]/60">
                    <h2 class="text-lg font-bold text-[#D4AF37] flex items-center gap-2">
                        <span>🎯</span>
                        <span>Lista de Deseos de tu Amigo Secreto: {{ $assignedRecipient->full_name }}</span>
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @forelse ($recipientWishlist->items as $rItem)
                            <div class="rounded-xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-white">{{ $rItem->name }}</span>
                                    @if ($rItem->estimated_price !== null)
                                        <span class="text-xs font-bold text-[#D4AF37]">S/ {{ number_format((float) $rItem->estimated_price, 2) }}</span>
                                    @endif
                                </div>
                                @if ($rItem->description)
                                    <p class="text-xs text-white/75">{{ $rItem->description }}</p>
                                @endif
                                @if ($rItem->reference_url)
                                    <a href="{{ $rItem->reference_url }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs text-[#D4AF37] underline">
                                        Ver enlace ↗
                                    </a>
                                @endif
                            </div>
                        @empty
                            <p class="col-span-full text-xs text-white/60">
                                {{ $assignedRecipient->first_name }} aún no ha registrado deseos en su lista.
                            </p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
