@extends('layouts.public')

@section('content')
<div class="max-w-3xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-3.5 sm:space-y-4">
    <!-- Compact Header & Live Search Card -->
    <section class="card-christmas rounded-2xl p-3.5 sm:p-4 shadow-lg space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <h1 class="text-base sm:text-lg font-extrabold text-white flex items-center gap-1.5 truncate">
                <span>🎄</span>
                <span class="truncate">Actualizar Integrantes</span>
            </h1>
            <span class="shrink-0 px-2.5 py-0.5 rounded-full bg-[#101A18]/85 border border-[#D4AF37]/40 text-[11px] font-bold text-[#D4AF37]">
                <span id="visible-members-count">{{ $members->count() }}</span> fam.
            </span>
        </div>

        <div class="relative">
            <label for="member-search-input" class="sr-only">Buscar tu nombre o DNI</label>
            <input
                id="member-search-input"
                type="search"
                autocomplete="off"
                placeholder="🔍 Buscar nombre o DNI..."
                class="w-full rounded-xl bg-[#101A18]/90 border border-[#D4AF37]/40 px-3.5 py-2 text-xs sm:text-sm text-white placeholder:text-white/50 focus:outline-none focus:border-[#D4AF37] focus:ring-2 focus:ring-[#D4AF37]/30 transition"
            >
        </div>
    </section>

    <!-- Empty State for Search -->
    <div id="no-members-match" class="hidden card-christmas rounded-2xl p-6 text-center space-y-2">
        <p class="text-base font-semibold text-white">No se encontraron integrantes</p>
        <p class="text-xs sm:text-sm text-white/70">Intenta buscar con otro nombre, apellido o número de DNI.</p>
    </div>

    <!-- Accordion List of Members -->
    <section id="members-accordion-list" class="space-y-3 sm:space-y-4">
        @forelse ($members as $member)
            @php
                $fullName = trim(($member->first_name ?? '') . ' ' . ($member->last_name ?? ''));
                $searchText = mb_strtolower(trim($fullName . ' ' . ($member->nickname ?? '') . ' ' . ($member->dni ?? '')), 'UTF-8');
                $photoUrl = route('media.member-photo', ['family' => $family->id, 'member' => $member->id]);
            @endphp

            <article
                class="member-accordion-item card-christmas rounded-2xl overflow-hidden shadow-lg transition hover:border-[#D4AF37]/50"
                data-member-id="{{ $member->id }}"
                data-search="{{ $searchText }}"
                data-fetch-url="/actualizar-integrantes/{{ $member->id }}"
                data-update-url="/actualizar-integrantes/{{ $member->id }}"
                data-photo-url="{{ $photoUrl }}"
            >
                <!-- Accordion Header Button -->
                <button
                    type="button"
                    aria-expanded="false"
                    aria-controls="member-panel-{{ $member->id }}"
                    class="member-accordion-trigger w-full px-4 py-3.5 sm:px-6 sm:py-4 flex items-center justify-between gap-3 text-left hover:bg-[#123D32]/40 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D4AF37]"
                >
                    <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ $fullName }}"
                            loading="lazy"
                            data-header-avatar
                            class="w-12 h-12 sm:w-14 sm:h-14 rounded-full object-cover border-2 border-[#D4AF37]/70 bg-[#101A18] shrink-0 shadow"
                        >

                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 data-header-name class="text-sm sm:text-base font-bold text-white truncate">
                                    {{ $fullName }}
                                </h2>
                                <span
                                    data-header-dni
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $member->dni ? 'bg-[#D4AF37]/15 text-[#D4AF37] border border-[#D4AF37]/40' : 'bg-white/10 text-white/65 border border-white/15' }}"
                                >
                                    {{ $member->dni ? 'DNI: ' . $member->dni : 'Sin DNI' }}
                                </span>
                            </div>

                            <p class="text-xs text-white/70 flex items-center gap-1.5 truncate">
                                <span aria-hidden="true">📱</span>
                                <span data-header-phone>{{ $member->phone ?: 'Sin celular' }}</span>
                            </p>
                        </div>
                    </div>

                    <span
                        data-chevron
                        aria-hidden="true"
                        class="w-8 h-8 rounded-full bg-[#101A18]/70 border border-[#D4AF37]/30 flex items-center justify-center text-[#D4AF37] text-sm font-bold shrink-0 transition-transform duration-200"
                    >
                        ▾
                    </span>
                </button>

                <!-- Accordion Panel -->
                <div
                    id="member-panel-{{ $member->id }}"
                    class="member-accordion-panel hidden border-t border-[#D4AF37]/20 bg-[#101A18]/65 px-4 py-5 sm:px-6 sm:py-6"
                >
                    <!-- Loading State -->
                    <div data-loading-state class="hidden py-6 flex flex-col items-center justify-center gap-2 text-xs sm:text-sm text-[#D4AF37]">
                        <svg class="animate-spin h-6 w-6 text-[#D4AF37]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Cargando datos de {{ $member->first_name }}...</span>
                    </div>

                    <!-- Fetch Error State -->
                    <div data-fetch-error class="hidden rounded-xl bg-[#A82032]/25 border border-[#A82032] px-4 py-3 text-xs sm:text-sm text-white mb-4"></div>

                    <!-- Member Update Form -->
                    <form data-member-form class="hidden space-y-2.5 sm:space-y-3" enctype="multipart/form-data" novalidate>
                        <!-- Inline Submit Feedback -->
                        <div data-form-feedback class="hidden rounded-xl px-3 py-2 text-xs"></div>

                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.625rem;">
                            <div class="min-w-0">
                                <label for="first_name_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    Nombres *
                                </label>
                                <input
                                    id="first_name_{{ $member->id }}"
                                    type="text"
                                    name="first_name"
                                    required
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-2 text-xs sm:text-sm text-white placeholder:text-white/40 focus:outline-none focus:border-[#D4AF37]"
                                >
                            </div>

                            <div class="min-w-0">
                                <label for="last_name_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    Apellidos *
                                </label>
                                <input
                                    id="last_name_{{ $member->id }}"
                                    type="text"
                                    name="last_name"
                                    required
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-2 text-xs sm:text-sm text-white placeholder:text-white/40 focus:outline-none focus:border-[#D4AF37]"
                                >
                            </div>

                            <div class="min-w-0">
                                <label for="dni_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    DNI (8 dígitos)
                                </label>
                                <input
                                    id="dni_{{ $member->id }}"
                                    type="text"
                                    name="dni"
                                    maxlength="8"
                                    minlength="8"
                                    inputmode="numeric"
                                    pattern="[0-9]{8}"
                                    placeholder="12345678"
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-2 text-xs sm:text-sm text-white placeholder:text-white/40 focus:outline-none focus:border-[#D4AF37]"
                                >
                            </div>

                            <div class="min-w-0">
                                <label for="gender_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    Género
                                </label>
                                <select
                                    id="gender_{{ $member->id }}"
                                    name="gender"
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-[#D4AF37]"
                                >
                                    <option value="">Seleccionar...</option>
                                    <option value="male">Masculino</option>
                                    <option value="female">Femenino</option>
                                    <option value="other">Otro</option>
                                </select>
                            </div>

                            <div class="min-w-0">
                                <label for="birth_date_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    Fecha Nac.
                                </label>
                                <input
                                    id="birth_date_{{ $member->id }}"
                                    type="date"
                                    name="birth_date"
                                    style="color-scheme: dark;"
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-[#D4AF37]"
                                >
                            </div>

                            <div class="min-w-0">
                                <label for="phone_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    Celular
                                </label>
                                <div class="flex items-center rounded-xl bg-[#101A18] border border-[#D4AF37]/40 overflow-hidden focus-within:border-[#D4AF37]">
                                    <span class="px-2 py-2 bg-[#123D32] text-[#F3D36B] font-extrabold text-xs border-r border-[#D4AF37]/30 select-none shrink-0">+51</span>
                                    <input
                                        id="phone_{{ $member->id }}"
                                        type="tel"
                                        name="phone"
                                        maxlength="9"
                                        inputmode="numeric"
                                        oninput="this.value = this.value.replace(/\D/g, '').slice(0, 9)"
                                        placeholder="970958617"
                                        class="w-full min-w-0 bg-transparent px-2 py-2 text-xs sm:text-sm text-white placeholder:text-white/40 focus:outline-none"
                                    >
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="wishlist_items_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                🎁 Lista de Deseos (se actualiza en el panel)
                            </label>
                            <textarea
                                id="wishlist_items_{{ $member->id }}"
                                name="wishlist_items"
                                rows="2"
                                placeholder="Escribe tus deseos (uno por línea, ej. Perfume, Audífonos)..."
                                class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-2 text-xs sm:text-sm text-white placeholder:text-white/40 focus:outline-none focus:border-[#D4AF37]"
                            ></textarea>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2.5 pt-1">
                            <div class="flex-1 min-w-0">
                                <label for="photo_{{ $member->id }}" class="block text-[10px] font-bold uppercase tracking-wider text-[#D4AF37] mb-1">
                                    📷 Foto opcional
                                </label>
                                <input
                                    id="photo_{{ $member->id }}"
                                    type="file"
                                    name="photo"
                                    accept="image/*"
                                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-[11px] text-white/80 file:mr-2 file:rounded-lg file:border-0 file:bg-[#D4AF37] file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-[#101A18] cursor-pointer"
                                >
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span
                                    data-inline-saved
                                    class="hidden text-[11px] font-bold text-[#F3D36B] bg-[#123D32] border border-[#D4AF37]/60 rounded-xl px-3 py-2 text-center"
                                >
                                    ✅ Datos guardados
                                </span>
                                <button
                                    type="submit"
                                    data-submit-btn
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#D4AF37] to-[#AA8214] hover:from-[#F3D36B] hover:to-[#D4AF37] text-[#101A18] font-extrabold text-xs sm:text-sm px-5 py-2.5 shadow-lg shadow-[#D4AF37]/20 transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                >
                                    Guardar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </article>
        @empty
            <div class="card-christmas rounded-2xl p-8 text-center text-sm text-white/75">
                No hay integrantes registrados en esta familia todavía.
            </div>
        @endforelse
    </section>
</div>

<!-- Floating Save Toast -->
<div
    id="save-toast"
    class="hidden fixed bottom-5 right-5 z-50 rounded-2xl bg-[#123D32] border-2 border-[#D4AF37] px-5 py-3 text-sm font-extrabold text-white shadow-2xl flex items-center gap-2.5"
    style="position: fixed; bottom: 20px; right: 20px; z-index: 60;"
>
    <span class="text-[#D4AF37] text-lg">✅</span>
    <span id="save-toast-text">Datos guardados</span>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const searchInput = document.getElementById('member-search-input');
    const items = Array.from(document.querySelectorAll('.member-accordion-item'));
    const emptyState = document.getElementById('no-members-match');
    const visibleCountEl = document.getElementById('visible-members-count');

    const normalizeText = (value) => (value || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();

    // Live client-side search
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const query = normalizeText(searchInput.value);
            let visibleCount = 0;

            items.forEach((item) => {
                const haystack = normalizeText(item.dataset.search || '');
                const matches = query === '' || haystack.includes(query);
                item.classList.toggle('hidden', !matches);
                if (matches) {
                    visibleCount++;
                }
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = String(visibleCount);
            }
            if (emptyState) {
                emptyState.classList.toggle('hidden', visibleCount > 0 || items.length === 0);
            }
        });
    }

    const populateForm = (form, member) => {
        const setVal = (name, value) => {
            const el = form.elements.namedItem(name);
            if (el) {
                el.value = value ?? '';
            }
        };

        setVal('first_name', member.first_name);
        setVal('last_name', member.last_name);
        setVal('dni', member.dni);
        setVal('gender', member.gender);
        setVal('birth_date', member.birth_date ? String(member.birth_date).slice(0, 10) : '');
        const rawPhone = String(member.phone || '').replace(/\D/g, '');
        const localPhone = rawPhone.startsWith('51') && rawPhone.length > 9 ? rawPhone.slice(2) : rawPhone;
        setVal('phone', localPhone);
        setVal('wishlist_items', member.wishlist_items ?? member.bio);
    };

    const showFeedback = (box, type, htmlContent) => {
        box.classList.remove(
            'hidden',
            'bg-[#123D32]/90',
            'border-[#D4AF37]',
            'bg-[#A82032]/25',
            'border-[#A82032]',
            'border'
        );

        if (type === 'success') {
            box.classList.add('bg-[#123D32]/90', 'border', 'border-[#D4AF37]', 'text-white');
        } else {
            box.classList.add('bg-[#A82032]/25', 'border', 'border-[#A82032]', 'text-white');
        }

        box.innerHTML = htmlContent;
    };

    const updateHeaderUI = (item, member, photoUpdated) => {
        const fullName = `${member.first_name || ''} ${member.last_name || ''}`.trim();
        const nameEl = item.querySelector('[data-header-name]');
        const dniEl = item.querySelector('[data-header-dni]');
        const phoneEl = item.querySelector('[data-header-phone]');
        const avatarEl = item.querySelector('[data-header-avatar]');

        if (nameEl && fullName) {
            nameEl.textContent = fullName;
        }

        if (dniEl) {
            if (member.dni) {
                dniEl.textContent = `DNI: ${member.dni}`;
                dniEl.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-[#D4AF37]/15 text-[#D4AF37] border border-[#D4AF37]/40';
            } else {
                dniEl.textContent = 'Sin DNI';
                dniEl.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-white/10 text-white/65 border border-white/15';
            }
        }

        if (phoneEl) {
            phoneEl.textContent = member.phone ? member.phone : 'Sin celular';
        }

        if (avatarEl && photoUpdated) {
            const basePhotoUrl = item.dataset.photoUrl || avatarEl.src.split('?')[0];
            avatarEl.src = `${basePhotoUrl}?t=${Date.now()}`;
        }

        item.dataset.search = `${fullName} ${member.nickname || ''} ${member.dni || ''}`.toLowerCase().trim();
    };

    items.forEach((item) => {
        const trigger = item.querySelector('.member-accordion-trigger');
        const panel = item.querySelector('.member-accordion-panel');
        const chevron = item.querySelector('[data-chevron]');
        const loadingEl = item.querySelector('[data-loading-state]');
        const fetchErrorEl = item.querySelector('[data-fetch-error]');
        const form = item.querySelector('[data-member-form]');
        const feedbackBox = item.querySelector('[data-form-feedback]');
        const inlineSavedEl = item.querySelector('[data-inline-saved]');
        const submitBtn = item.querySelector('[data-submit-btn]');
        const dniInput = form?.elements.namedItem('dni');

        if (dniInput) {
            dniInput.addEventListener('input', () => {
                dniInput.value = dniInput.value.replace(/\D/g, '').slice(0, 8);
            });
        }

        const loadMemberData = async () => {
            loadingEl.classList.remove('hidden');
            fetchErrorEl.classList.add('hidden');
            form.classList.add('hidden');

            try {
                const response = await fetch(item.dataset.fetchUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || 'No se pudieron cargar los datos del integrante.');
                }

                const member = payload.member ?? payload.data ?? payload;
                populateForm(form, member);
                item.dataset.loaded = 'true';
                form.classList.remove('hidden');
            } catch (error) {
                fetchErrorEl.textContent = error.message || 'Error de conexión al cargar los datos.';
                fetchErrorEl.classList.remove('hidden');
            } finally {
                loadingEl.classList.add('hidden');
            }
        };

        trigger.addEventListener('click', () => {
            const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
            const nextState = !isExpanded;

            trigger.setAttribute('aria-expanded', String(nextState));
            panel.classList.toggle('hidden', !nextState);
            chevron.classList.toggle('rotate-180', nextState);

            if (nextState && item.dataset.loaded !== 'true') {
                loadMemberData();
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.reportValidity()) {
                return;
            }

            feedbackBox.classList.add('hidden');
            const originalBtnText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Guardando...';

            const formData = new FormData(form);
            const photoInput = form.elements.namedItem('photo');
            const hasNewPhoto = Boolean(photoInput && photoInput.files && photoInput.files.length > 0);

            try {
                const response = await fetch(item.dataset.updateUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    if (payload.errors && typeof payload.errors === 'object') {
                        const messages = Object.values(payload.errors)
                            .flat()
                            .map((msg) => `<li>${String(msg).replace(/</g, '&lt;').replace(/>/g, '&gt;')}</li>`)
                            .join('');
                        showFeedback(feedbackBox, 'error', `<ul class="list-disc pl-4 space-y-1">${messages}</ul>`);
                    } else {
                        const errMsg = String(payload.message || 'Ocurrió un error al guardar los cambios.').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        showFeedback(feedbackBox, 'error', `<span>⚠️ ${errMsg}</span>`);
                    }
                    return;
                }

                const updatedMember = payload.member ?? payload.data ?? {
                    first_name: formData.get('first_name'),
                    last_name: formData.get('last_name'),
                    dni: formData.get('dni'),
                    nickname: formData.get('nickname'),
                    phone: formData.get('phone'),
                };

                updateHeaderUI(item, updatedMember, hasNewPhoto);

                if (photoInput) {
                    photoInput.value = '';
                }

                const successMsg = String(payload.message || 'Datos guardados').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                showFeedback(feedbackBox, 'success', `<span>✅ ${successMsg}</span>`);

                if (inlineSavedEl) {
                    inlineSavedEl.classList.remove('hidden');
                    setTimeout(() => inlineSavedEl.classList.add('hidden'), 4000);
                }

                const toast = document.getElementById('save-toast');
                const toastText = document.getElementById('save-toast-text');
                if (toast && toastText) {
                    toastText.textContent = 'Datos guardados';
                    toast.classList.remove('hidden');
                    clearTimeout(window.__saveToastTimer);
                    window.__saveToastTimer = setTimeout(() => toast.classList.add('hidden'), 3500);
                }
            } catch (error) {
                showFeedback(feedbackBox, 'error', '<span>⚠️ Error de red. Por favor, intenta nuevamente.</span>');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = originalBtnText;
            }
        });
    });
});
</script>
@endsection
