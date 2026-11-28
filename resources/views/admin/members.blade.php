@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-4 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">👨‍👩‍👧‍👦 Directorio Familiar</span>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white mt-1">Integrantes de {{ $family->name }}</h1>
            <p class="text-xs text-white/75 mt-1">
                Registra a abuelos, padres, hijos, tíos y primos. El correo y teléfono son opcionales y soportamos menores de edad con tutor asignado.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('admin.members.export') }}" class="px-4 py-2.5 rounded-xl bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-extrabold text-xs text-center shadow hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                📥 Descargar Excel (.xlsx)
            </a>
            <a href="{{ route('admin.family-tree') }}" class="px-4 py-2.5 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs text-center shadow hover:bg-[#F3D36B] transition">
                🌳 Ver en el Árbol Familiar
            </a>
        </div>
    </div>

    <!-- Bulk Excel Export & Import Panel -->
    <div class="card-christmas rounded-3xl p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-3 gap-5 items-center">
        <div class="lg:col-span-2 space-y-2.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-[#101A18] border border-[#D4AF37]/40 text-[10px] uppercase tracking-widest text-[#D4AF37] font-bold">
                    📊 Sincronización Masiva por Excel
                </span>
                <span class="text-[11px] text-white/60">Ordenado por rama familiar y edad</span>
            </div>

            <h2 class="text-lg font-extrabold text-white">Descargar, Editar y Subir Integrantes</h2>
            <p class="text-xs text-white/75 leading-relaxed">
                Cada integrante se exporta con su código único (<code class="px-1.5 py-0.5 rounded bg-[#101A18] border border-white/10 text-[#D4AF37] font-mono">INT-ID</code>).
                Edita sus datos manteniendo el código para actualizarlos, o deja el código vacío para registrar nuevos integrantes.
            </p>

            <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px] text-white/80">
                <span class="px-2.5 py-1 rounded-lg bg-[#101A18]/80 border border-white/10">1️⃣ Descarga el <strong class="text-[#D4AF37]">.xlsx</strong></span>
                <span class="text-white/40">→</span>
                <span class="px-2.5 py-1 rounded-lg bg-[#101A18]/80 border border-white/10">2️⃣ Edita manteniendo <strong class="text-[#D4AF37]">INT-ID</strong></span>
                <span class="text-white/40">→</span>
                <span class="px-2.5 py-1 rounded-lg bg-[#101A18]/80 border border-white/10">3️⃣ Sube el archivo</span>
            </div>
        </div>

        <form action="{{ route('admin.members.import') }}" method="POST" enctype="multipart/form-data" class="rounded-2xl bg-[#101A18]/85 border border-dashed border-[#D4AF37]/45 p-4 space-y-3 text-xs">
            @csrf
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1.5">
                    Archivo Excel (.xlsx o .csv)
                </label>
                <input
                    type="file"
                    name="file"
                    accept=".xlsx,.csv"
                    required
                    class="w-full rounded-xl bg-[#0B261F]/70 border border-[#D4AF37]/35 px-3 py-2 text-xs text-white file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#D4AF37] file:px-3 file:py-1 file:text-[11px] file:font-bold file:text-[#101A18] hover:file:bg-[#F3D36B] cursor-pointer"
                >
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-extrabold hover:brightness-110 transition shadow">
                📤 Subir y Actualizar Excel
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create Member Form (collapsible on mobile) -->
        <div class="card-christmas rounded-3xl p-4 sm:p-6 space-y-4 h-fit">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold text-[#D4AF37]">➕ Registrar Integrante</h2>
                <button
                    type="button"
                    onclick="document.getElementById('create-member-form-body').classList.toggle('hidden')"
                    class="lg:hidden px-3 py-1 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-xs font-bold text-[#D4AF37]"
                >
                    Mostrar / Ocultar
                </button>
            </div>

            <form id="create-member-form-body" action="{{ route('admin.members.store') }}" method="POST" enctype="multipart/form-data" class="hidden lg:block space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombres *</label>
                        <input type="text" name="first_name" required placeholder="Ej. María" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Apellidos *</label>
                        <input type="text" name="last_name" required placeholder="Valentín Sulca" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">DNI (8 dígitos)</label>
                        <input type="text" name="dni" maxlength="8" minlength="8" pattern="\d{8}" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 8)" placeholder="Ej. 45957887" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Apodo</label>
                        <input type="text" name="nickname" placeholder="Ej. Marita" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Género</label>
                        <select name="gender" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="">Seleccionar...</option>
                            <option value="male">Masculino</option>
                            <option value="female">Femenino</option>
                            <option value="other">Otro</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Generación</label>
                        <select name="generation_level" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="-2">Gen -2 (Bisabuelos)</option>
                            <option value="-1">Gen -1 (Abuelos)</option>
                            <option value="0" selected>Gen 0 (Padres / Tíos)</option>
                            <option value="1">Gen +1 (Hijos / Primos)</option>
                            <option value="2">Gen +2 (Nietos / Sobrinos)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Fecha Nac.</label>
                        <input type="date" name="birth_date" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">WhatsApp (Opcional)</label>
                        <input type="text" name="phone" placeholder="999888777" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Email (Opcional)</label>
                        <input type="email" name="email" placeholder="opcional@correo.com" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="rounded-xl bg-[#101A18]/70 border border-[#D4AF37]/25 p-3 space-y-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-white">
                        <input type="checkbox" name="is_minor" value="1" class="rounded border-[#D4AF37]/40 bg-[#101A18]">
                        <span class="font-semibold">Es menor de edad / requiere tutor</span>
                    </label>
                    <div>
                        <label class="block text-[10px] uppercase text-[#D4AF37] mb-1">Tutor Familiar (Opcional)</label>
                        <select name="guardian_member_id" class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-xs text-white">
                            <option value="">Sin tutor asignado</option>
                            @foreach ($allMembers as $m)
                                <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Optional Immediate Kinship Link -->
                @if ($allMembers->isNotEmpty())
                    <div class="rounded-xl bg-[#123D32]/50 border border-[#D4AF37]/30 p-3 space-y-2">
                        <span class="block text-[11px] font-bold uppercase text-[#D4AF37]">Vincular inmediatamente con (Opcional):</span>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="relationship_type" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2 py-1.5 text-xs text-white">
                                <option value="">Tipo de vínculo...</option>
                                <option value="parent">Es Padre/Madre de</option>
                                <option value="child">Es Hijo(a) de</option>
                                <option value="spouse">Es Esposo(a)/Pareja de</option>
                                <option value="sibling">Es Hermano(a) de</option>
                                <option value="grandparent">Es Abuelo(a) de</option>
                                <option value="uncle_aunt">Es Tío(a) de</option>
                                <option value="cousin">Es Primo(a) de</option>
                            </select>
                            <select name="related_member_id" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2 py-1.5 text-xs text-white">
                                <option value="">Integrante...</option>
                                @foreach ($allMembers as $m)
                                    <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Descripción / Gustos</label>
                    <textarea name="bio" rows="2" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white"></textarea>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Fotografía (Opcional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-xs text-white">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                    Registrar Integrante Familiar
                </button>
            </form>
        </div>

        <!-- Members Directory List -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Smart AJAX Search & Filter Bar -->
            <form id="members-filter-form" action="{{ route('admin.members') }}" method="GET" class="card-christmas rounded-2xl p-3.5 sm:p-4 space-y-2.5 text-xs" style="position: relative; z-index: 40;">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <div class="relative flex-1" style="position: relative;">
                        <input
                            type="text"
                            id="members-smart-search"
                            name="search"
                            value="{{ $search }}"
                            autocomplete="off"
                            placeholder="🔍 Buscar por nombre, apellido, DNI o celular..."
                            class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 pl-3.5 pr-16 py-2.5 text-white placeholder:text-white/40 focus:border-[#D4AF37] focus:outline-none"
                        >
                        <div class="flex items-center gap-1.5" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
                            <span id="members-search-spinner" class="hidden text-[11px] text-[#D4AF37] animate-pulse">⏳</span>
                            <button
                                type="button"
                                id="members-search-clear"
                                class="{{ $search === '' ? 'hidden' : '' }} px-1.5 py-0.5 rounded bg-white/10 text-white/75 hover:text-white text-[10px]"
                                title="Limpiar búsqueda"
                            >✕</button>
                        </div>

                        <!-- Instant Autocomplete Suggestions Dropdown -->
                        <div
                            id="members-search-suggestions"
                            class="hidden rounded-2xl border border-[#D4AF37]/60 shadow-2xl overflow-hidden"
                            style="position: absolute; left: 0; right: 0; top: 100%; margin-top: 6px; z-index: 50; background-color: #0D211C;"
                        ></div>
                    </div>

                    <select id="members-generation-filter" name="generation" class="w-full sm:w-auto rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2.5 text-white focus:border-[#D4AF37] focus:outline-none">
                        <option value="">Todas las generaciones</option>
                        <option value="-2" @selected($selectedGeneration === '-2')>Gen -2 (Bisabuelos)</option>
                        <option value="-1" @selected($selectedGeneration === '-1')>Gen -1 (Abuelos)</option>
                        <option value="0" @selected($selectedGeneration === '0')>Gen 0 (Padres / Tíos)</option>
                        <option value="1" @selected($selectedGeneration === '1')>Gen +1 (Hijos / Primos)</option>
                        <option value="2" @selected($selectedGeneration === '2')>Gen +2 (Nietos)</option>
                    </select>
                </div>

                <div class="flex items-center justify-between text-[11px] text-white/65 px-1">
                    <span id="members-results-count">
                        Mostrando <strong class="text-[#D4AF37]">{{ $members->count() }}</strong> {{ $members->count() === 1 ? 'integrante' : 'integrantes' }}
                    </span>
                    <span class="text-white/45">⚡ Búsqueda instantánea por nombre, DNI o celular</span>
                </div>
            </form>

            <!-- Member Cards -->
            <div id="members-cards-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @include('admin.partials.member-cards', [
                    'family' => $family,
                    'members' => $members,
                    'supportedRelationships' => $supportedRelationships,
                ])
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('members-filter-form');
        const searchInput = document.getElementById('members-smart-search');
        const genSelect = document.getElementById('members-generation-filter');
        const clearBtn = document.getElementById('members-search-clear');
        const spinner = document.getElementById('members-search-spinner');
        const suggestionsBox = document.getElementById('members-search-suggestions');
        const cardsGrid = document.getElementById('members-cards-grid');
        const countEl = document.getElementById('members-results-count');
        const endpoint = @json(route('admin.members'));

        if (!form || !searchInput || !cardsGrid) return;

        let debounceTimer = null;
        let activeController = null;

        function renderSuggestions(items, query) {
            if (!suggestionsBox) return;
            if (!query || items.length === 0) {
                suggestionsBox.classList.add('hidden');
                suggestionsBox.innerHTML = '';
                return;
            }

            suggestionsBox.innerHTML = items.map(item => `
                <button
                    type="button"
                    data-pick-name="${item.full_name.replace(/"/g, '&quot;')}"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 text-left hover:bg-[#123D32] border-b border-white/5 last:border-b-0 transition"
                >
                    <img src="${item.photo_url}" alt="" class="w-8 h-8 rounded-full object-cover border border-[#D4AF37]/60 shrink-0 bg-[#101A18]">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-white truncate">${item.full_name}</p>
                        <p class="text-[10px] text-white/60 truncate">
                            ${item.dni ? 'DNI: ' + item.dni : 'Sin DNI'} ${item.phone ? '• 📱 ' + item.phone : ''}
                        </p>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-[#101A18] text-[10px] text-[#D4AF37] font-semibold shrink-0">
                        Gen ${item.generation_level}
                    </span>
                </button>
            `).join('');

            suggestionsBox.classList.remove('hidden');

            suggestionsBox.querySelectorAll('[data-pick-name]').forEach(btn => {
                btn.addEventListener('click', function () {
                    searchInput.value = this.dataset.pickName || '';
                    suggestionsBox.classList.add('hidden');
                    runAjaxSearch(false);
                });
            });
        }

        function filterLocalCards(query, gen) {
            const tokens = query.toLowerCase().split(/\s+/).filter(Boolean);
            const cards = Array.from(cardsGrid.querySelectorAll('[data-member-card-id]'));
            let visibleCount = 0;

            cards.forEach(card => {
                const haystack = (card.dataset.search || '').toLowerCase();
                const cardGen = card.dataset.gen ?? '';
                const matchesTokens = tokens.every(t => haystack.includes(t));
                const matchesGen = gen === '' || cardGen === gen;
                const visible = matchesTokens && matchesGen;
                card.style.display = visible ? '' : 'none';
                if (visible) visibleCount++;
            });

            if (countEl && cards.length > 0) {
                const label = visibleCount === 1 ? 'integrante' : 'integrantes';
                countEl.innerHTML = `Mostrando <strong class="text-[#D4AF37]">${visibleCount}</strong> ${label}`;
            }
        }

        async function runAjaxSearch(showSuggestions = true) {
            const q = searchInput.value.trim();
            const gen = genSelect ? genSelect.value : '';

            if (clearBtn) clearBtn.classList.toggle('hidden', q === '');
            filterLocalCards(q, gen);
            if (spinner) spinner.classList.remove('hidden');

            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();

            const params = new URLSearchParams();
            if (q !== '') params.set('search', q);
            if (gen !== '') params.set('generation', gen);

            const url = `${endpoint}${params.toString() ? '?' + params.toString() : ''}`;

            try {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeController.signal,
                });

                if (!res.ok) return;
                const data = await res.json();

                cardsGrid.innerHTML = data.html;
                if (countEl) {
                    const label = data.total === 1 ? 'integrante' : 'integrantes';
                    countEl.innerHTML = `Mostrando <strong class="text-[#D4AF37]">${data.total}</strong> ${label}`;
                }

                if (showSuggestions) {
                    renderSuggestions(data.suggestions || [], q);
                } else if (suggestionsBox) {
                    suggestionsBox.classList.add('hidden');
                }

                window.history.replaceState(null, '', url);
            } catch (err) {
                if (err.name !== 'AbortError') {
                    // Fallback ignored
                }
            } finally {
                if (spinner) spinner.classList.add('hidden');
            }
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            runAjaxSearch(false);
        });

        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim();
            const gen = genSelect ? genSelect.value : '';
            if (clearBtn) clearBtn.classList.toggle('hidden', q === '');
            filterLocalCards(q, gen);
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => runAjaxSearch(true), 220);
        });

        if (genSelect) {
            genSelect.addEventListener('change', () => runAjaxSearch(false));
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                runAjaxSearch(false);
                searchInput.focus();
            });
        }

        document.addEventListener('click', function (e) {
            if (suggestionsBox && !e.target.closest('#members-filter-form')) {
                suggestionsBox.classList.add('hidden');
            }
        });
    })();
</script>
@endsection
