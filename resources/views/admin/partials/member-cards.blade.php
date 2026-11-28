@forelse ($members as $member)
    <div
        class="card-christmas rounded-2xl p-5 space-y-3"
        data-member-card-id="{{ $member->id }}"
        data-search="{{ mb_strtolower(trim($member->full_name.' '.($member->dni ?? '').' '.($member->nickname ?? '').' '.($member->phone ?? '').' INT-'.$member->id)) }}"
        data-gen="{{ $member->generation_level }}"
    >
        <div class="flex items-start gap-3.5">
            <img
                src="{{ route('media.member-photo', ['family' => $family->id, 'member' => $member->id]) }}"
                alt="{{ $member->full_name }}"
                class="w-14 h-14 rounded-full object-cover border-2 border-[#D4AF37] shrink-0"
            >
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-white text-sm truncate">{{ $member->full_name }}</h3>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-[#101A18] border border-white/15 text-white/80" title="DNI / Código del integrante">
                            {{ $member->dni ? 'DNI: '.$member->dni : 'INT-'.$member->id }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37]">
                            Gen {{ $member->generation_level }}
                        </span>
                    </div>
                </div>
                @if ($member->nickname)
                    <p class="text-xs text-[#D4AF37]">“{{ $member->nickname }}”</p>
                @endif
                <p class="text-[11px] text-white/75 mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                    <span>🪪 <strong class="text-[#D4AF37]">DNI:</strong> {{ $member->dni ?: 'Sin DNI' }}</span>
                    <span>📱 {{ $member->phone ?: 'Sin celular' }}</span>
                </p>
                @if ($member->is_minor)
                    <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] bg-amber-500/20 text-amber-300 border border-amber-400/30">
                        👶 Menor {{ $member->guardian ? '(Tutor: '.$member->guardian->first_name.')' : '' }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Relationship Badges -->
        @if ($member->relationships->isNotEmpty())
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach ($member->relationships->take(5) as $rel)
                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-[#101A18] border border-white/15 text-white/80">
                        {{ $supportedRelationships[$rel->relationship_type] ?? $rel->relationship_type }} de <strong class="text-[#D4AF37]">{{ $rel->relatedMember?->first_name }}</strong>
                    </span>
                @endforeach
            </div>
        @endif

        <!-- Edit & Delete Controls -->
        <div class="flex items-center justify-between pt-2 border-t border-white/10 text-xs">
            <details class="w-full">
                <summary class="cursor-pointer text-[#D4AF37] font-semibold">✏️ Editar datos</summary>
                <form action="{{ route('admin.members.update', $member) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-2">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" name="first_name" value="{{ $member->first_name }}" required class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="text" name="last_name" value="{{ $member->last_name }}" required class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="text" name="dni" value="{{ $member->dni }}" placeholder="DNI (8 dígitos)" maxlength="8" minlength="8" pattern="\d{8}" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 8)" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="text" name="nickname" value="{{ $member->nickname }}" placeholder="Apodo" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="text" name="phone" value="{{ $member->phone }}" placeholder="Teléfono" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="number" name="generation_level" value="{{ $member->generation_level }}" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-white">
                        <input type="file" name="photo" accept="image/*" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2 py-1 text-[10px] text-white">
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">
                            Actualizar
                        </button>
                    </div>
                </form>
                <form action="{{ route('admin.members.destroy', $member) }}" method="POST" class="mt-2 text-right" onsubmit="return confirm('¿Eliminar a {{ $member->full_name }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-[11px] text-[#A82032] hover:underline font-semibold">
                        🗑 Eliminar integrante
                    </button>
                </form>
            </details>
        </div>
    </div>
@empty
    <div class="col-span-full card-christmas rounded-2xl p-8 text-center text-sm text-white/70">
        No se encontraron integrantes con ese filtro.
    </div>
@endforelse
