@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Top Header & Toolbar -->
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🌳 Constructor Genealógico Dual (Modalidad A + Modalidad B)</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Árbol Familiar Interactivo — {{ $family->name }}</h1>
            <p class="text-xs text-white/75 mt-1">
                Arrastra nodos libremente, haz zoom, conecta familiares con un clic sobre el lienzo o utiliza el selector guiado por parentesco.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button
                type="button"
                id="btn-connect-mode"
                onclick="window.toggleConnectMode()"
                class="px-3.5 py-2 rounded-xl bg-[#101A18] border border-[#D4AF37] text-[#D4AF37] font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition"
            >
                🔗 Modo Conectar Nodos: <span id="connect-mode-status">OFF</span>
            </button>

            <form action="{{ route('admin.family-tree.auto-layout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/50 text-white font-bold hover:border-[#D4AF37] transition">
                    ✨ Auto-Organizar por Generaciones
                </button>
            </form>

            <form action="{{ route('admin.relationships.infer') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold hover:brightness-110 transition">
                    🧬 Inferir Parentescos Automáticamente
                </button>
            </form>
        </div>
    </div>

    <!-- MODALIDAD A: Interactive Visual Drag & Drop + SVG Canvas -->
    <div class="card-christmas rounded-3xl p-4 sm:p-6 space-y-4">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="font-bold text-[#D4AF37] uppercase tracking-wider">Modalidad A: Lienzo Visual Interactivo</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#101A18] border border-white/15 text-white/75">
                    {{ $treeGraph['stats']['total_members'] }} nodos • {{ $treeGraph['stats']['total_generations'] }} generaciones
                </span>
                <span id="visible-edges-counter" class="px-2.5 py-0.5 rounded-full bg-[#123D32] border border-[#D4AF37]/30 text-[#D4AF37] font-semibold">
                    Mostrando tronco familiar
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <!-- Quick Search / Jump to Member -->
                <div class="relative w-full sm:w-auto">
                    <input
                        type="text"
                        id="tree-member-search"
                        list="tree-members-datalist"
                        placeholder="🔍 Buscar integrante..."
                        class="w-full sm:w-52 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-xs text-white placeholder:text-white/40 focus:border-[#D4AF37] focus:outline-none"
                    >
                    <datalist id="tree-members-datalist">
                        @foreach ($treeGraph['nodes'] as $node)
                            <option value="{{ $node['full_name'] }}" data-id="{{ $node['id'] }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <!-- Edge Layer Filters -->
                <div class="flex flex-wrap items-center gap-1 rounded-xl bg-[#101A18] p-1 border border-white/10 w-full sm:w-auto">
                    <button
                        type="button"
                        id="filter-layer-hierarchy"
                        onclick="window.toggleEdgeLayer('hierarchy')"
                        class="px-2.5 py-1 rounded-lg font-semibold transition bg-[#D4AF37] text-[#101A18]"
                        title="Mostrar conexiones padre-hijo y parejas"
                    >
                        Tronco
                    </button>
                    <button
                        type="button"
                        id="filter-layer-horizontal"
                        onclick="window.toggleEdgeLayer('horizontal')"
                        class="px-2.5 py-1 rounded-lg font-semibold transition text-white/70 hover:text-white"
                        title="Mostrar líneas entre hermanos y primos"
                    >
                        Hermanos/Primos
                    </button>
                    <button
                        type="button"
                        id="filter-layer-inferred"
                        onclick="window.toggleEdgeLayer('inferred')"
                        class="px-2.5 py-1 rounded-lg font-semibold transition text-white/70 hover:text-white"
                        title="Incluir conexiones inferidas automáticamente"
                    >
                        Inferidas
                    </button>
                </div>

                <!-- Zoom & Viewport Controls -->
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="window.zoomTree(-0.12)" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-white hover:border-[#D4AF37]" title="Alejar">➖</button>
                    <button type="button" id="zoom-percent-btn" onclick="window.resetTreeZoom()" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] font-mono min-w-[54px] text-center" title="Restablecer zoom al 100%">100%</button>
                    <button type="button" onclick="window.zoomTree(0.12)" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-white hover:border-[#D4AF37]" title="Acercar">➕</button>
                    <button type="button" onclick="window.fitTreeToViewport()" class="px-2.5 py-1.5 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] hover:border-[#D4AF37] font-semibold">Ajustar Todo</button>
                    <button type="button" onclick="window.toggleTreeFullscreen()" class="px-2.5 py-1.5 rounded-lg bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition">⛶ Pantalla Completa</button>
                </div>
            </div>
        </div>

        <!-- Connection Mode Banner -->
        <div id="connect-mode-banner" class="hidden rounded-2xl bg-[#D4AF37]/20 border border-[#D4AF37] px-4 py-2.5 text-xs text-white flex items-center justify-between">
            <span id="connect-mode-instruction">👆 Haz clic en el primer integrante del árbol para iniciar la conexión familiar.</span>
            <button type="button" onclick="window.toggleConnectMode()" class="text-[#D4AF37] underline font-bold">Cancelar</button>
        </div>

        <!-- Visual Tree Viewport -->
        <div class="relative">
            <div
                id="tree-viewport"
                class="relative w-full h-[460px] sm:h-[560px] lg:h-[640px] rounded-2xl bg-[#091210] border border-[#D4AF37]/30 overflow-auto select-none cursor-grab active:cursor-grabbing"
                style="background-image: radial-gradient(rgba(212, 175, 55, 0.12) 1px, transparent 1px); background-size: 24px 24px;"
            >
                <div id="tree-stage" class="relative min-w-[1400px] min-h-[760px] origin-top-left transition-transform duration-150">
                    <!-- Generation Band Labels (populated by JS) -->
                    <div id="tree-gen-labels" class="pointer-events-none absolute inset-0 z-0"></div>

                    <!-- SVG Edges Layer -->
                    <svg id="tree-svg-layer" class="absolute inset-0 w-full h-full pointer-events-none z-0"></svg>

                    <!-- Draggable HTML Nodes Layer -->
                    @foreach ($treeGraph['nodes'] as $index => $node)
                        @php
                            $posX = $node['tree_position_x'] > 0 ? $node['tree_position_x'] : (80 + ($index % 5) * 250);
                            $posY = $node['tree_position_y'] > 0 ? $node['tree_position_y'] : (85 + (($node['generation_level'] + 1) * 195));
                            $relCount = count($node['relationships'] ?? []);
                            $genLabel = match ((int) $node['generation_level']) {
                                -2 => 'Bisabuelos',
                                -1 => 'Abuelos',
                                0 => 'Padres / Tíos',
                                1 => 'Hijos / Primos',
                                2 => 'Nietos',
                                default => 'Gen ' . $node['generation_level'],
                            };
                        @endphp
                        <div
                            class="tree-node group absolute z-10 w-52 rounded-2xl bg-[#0F2E26]/95 backdrop-blur-sm border border-[#D4AF37]/55 p-3 shadow-lg cursor-grab active:cursor-grabbing hover:border-[#D4AF37] hover:shadow-[0_8px_24px_rgba(212,175,55,0.18)] transition-all duration-150"
                            data-node-id="{{ $node['id'] }}"
                            data-node-name="{{ $node['full_name'] }}"
                            data-node-gen="{{ $node['generation_level'] }}"
                            data-x="{{ $posX }}"
                            data-y="{{ $posY }}"
                            style="left: {{ $posX }}px; top: {{ $posY }}px; width: 212px; background-color: rgba(15, 46, 38, 0.96); touch-action: none;"
                        >
                            <div class="flex items-center gap-2.5">
                                <img
                                    src="{{ route('media.member-photo', ['family' => $family->id, 'member' => $node['id']]) }}"
                                    alt="{{ $node['full_name'] }}"
                                    class="w-11 h-11 rounded-full object-cover border-2 border-[#D4AF37]/80 shrink-0 pointer-events-none bg-[#101A18]"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-bold text-white leading-tight line-clamp-2">{{ $node['full_name'] }}</p>
                                    @if ($node['nickname'])
                                        <p class="text-[11px] text-[#D4AF37] truncate mt-0.5">“{{ $node['nickname'] }}”</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-2.5 pt-2 border-t border-white/10 flex items-center justify-between gap-2 text-[10px]">
                                <span class="px-2 py-0.5 rounded-full bg-[#101A18] text-[#D4AF37] font-semibold">
                                    {{ $genLabel }}
                                </span>
                                <span class="text-white/60 group-hover:text-white/90 transition">
                                    {{ $relCount }} {{ $relCount === 1 ? 'vínculo' : 'vínculos' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Floating Member Inspector Panel (shown on node click) -->
            <div
                id="node-inspector"
                class="hidden absolute bottom-3 left-3 right-3 sm:left-auto sm:bottom-4 sm:right-4 z-30 sm:w-80 rounded-2xl bg-[#0D211C]/95 backdrop-blur-md border border-[#D4AF37]/60 p-4 shadow-2xl text-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img id="inspector-photo" src="" alt="" class="w-11 h-11 rounded-full object-cover border-2 border-[#D4AF37] shrink-0 bg-[#101A18]">
                        <div class="min-w-0">
                            <h4 id="inspector-name" class="text-sm font-extrabold text-white leading-tight"></h4>
                            <p id="inspector-nickname" class="text-[11px] text-[#D4AF37]"></p>
                            <span id="inspector-gen" class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-[#101A18] text-white/75 text-[10px]"></span>
                        </div>
                    </div>
                    <button type="button" onclick="window.clearNodeFocus()" class="text-white/60 hover:text-white px-1.5 py-0.5 rounded-lg hover:bg-white/10" title="Cerrar (Esc)">✕</button>
                </div>

                <div id="inspector-relationships" class="max-h-44 overflow-y-auto space-y-1.5 pr-1"></div>

                <div class="pt-2 border-t border-white/10 flex items-center gap-2">
                    <button type="button" id="inspector-connect-btn" class="flex-1 py-1.5 px-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37]/70 text-white font-bold hover:brightness-110 transition">
                        🔗 Vincular Familiar
                    </button>
                    <button type="button" onclick="window.clearNodeFocus()" class="py-1.5 px-2.5 rounded-xl bg-[#101A18] border border-white/15 text-white/80 hover:text-white">
                        Ver Todos
                    </button>
                </div>
            </div>
        </div>

        <!-- Legend -->
        <div class="flex flex-wrap items-center gap-4 text-[11px] text-white/70">
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-0.5 bg-[#D4AF37] inline-block rounded"></span> Padre / Madre → Hijo(a)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-0.5 bg-[#E11D48] inline-block rounded"></span> Esposo(a) / Pareja ♥</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-4 h-0.5 border-t-2 border-dashed border-emerald-400 inline-block"></span> Hermano(a) / Primo(a)</span>
            <span class="ml-auto text-white/55">💡 Clic en una tarjeta para enfocar sus vínculos · Arrastra el fondo para moverte · Ctrl+Rueda para zoom</span>
        </div>
    </div>

    <!-- MODALIDAD B: Guided Relationship Selector + Add Member Directly to Tree -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Guided Relationship Form Selector -->
        <div id="guided-relationship-card" class="card-christmas rounded-3xl p-6 space-y-4">
            <div>
                <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">Modalidad B: Selector Guiado de Parentescos</span>
                <h2 class="text-lg font-extrabold text-white mt-0.5">Vincular Dos Integrantes de la Familia</h2>
                <p class="text-xs text-white/70">
                    El sistema crea automáticamente el vínculo recíproco (ej. si eliges “Padre”, el otro integrante queda registrado como “Hijo/Hija”).
                </p>
            </div>

            <form action="{{ route('admin.relationships.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">1. Selecciona el Primer Integrante *</label>
                    <select id="rel-member-a" name="member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        <option value="">Seleccionar integrante...</option>
                        @foreach ($treeGraph['nodes'] as $node)
                            <option value="{{ $node['id'] }}">{{ $node['full_name'] }} (Gen {{ $node['generation_level'] }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">2. ¿Qué parentesco tiene respecto al segundo integrante? *</label>
                    <select id="rel-type-select" name="relationship_type" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        <option value="padre">Padre (es padre de...)</option>
                        <option value="madre">Madre (es madre de...)</option>
                        <option value="hijo">Hijo (es hijo de...)</option>
                        <option value="hija">Hija (es hija de...)</option>
                        <option value="esposo">Esposo / Esposa (cónyuge de...)</option>
                        <option value="pareja">Pareja (conviviente de...)</option>
                        <option value="hermano">Hermano (hermano de...)</option>
                        <option value="hermana">Hermana (hermana de...)</option>
                        <option value="abuelo">Abuelo (abuelo de...)</option>
                        <option value="abuela">Abuela (abuela de...)</option>
                        <option value="tío">Tío (tío de...)</option>
                        <option value="tía">Tía (tía de...)</option>
                        <option value="sobrino">Sobrino (sobrino de...)</option>
                        <option value="sobrina">Sobrina (sobrina de...)</option>
                        <option value="primo">Primo (primo de...)</option>
                        <option value="prima">Prima (prima de...)</option>
                        <option value="otro">Otro vínculo familiar</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">3. Selecciona el Segundo Integrante (Familiar Relacionado) *</label>
                    <select id="rel-member-b" name="related_member_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                        <option value="">Seleccionar familiar...</option>
                        @foreach ($treeGraph['nodes'] as $node)
                            <option value="{{ $node['id'] }}">{{ $node['full_name'] }} (Gen {{ $node['generation_level'] }})</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition">
                    🔗 Guardar Relación Bidireccional
                </button>
            </form>
        </div>

        <!-- Quick Add Member + Connect to Tree -->
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <div>
                <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">Expansión Rápida del Árbol</span>
                <h2 class="text-lg font-extrabold text-white mt-0.5">Crear Nuevo Integrante y Conectarlo</h2>
                <p class="text-xs text-white/70">
                    Agrega un nuevo miembro a la familia y conéctalo inmediatamente a una rama del árbol.
                </p>
            </div>

            <form action="{{ route('admin.family-tree.add-member') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombres *</label>
                        <input type="text" name="first_name" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Apellidos *</label>
                        <input type="text" name="last_name" required value="Valentín Sulca" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Género</label>
                        <select name="gender" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="male">Masculino</option>
                            <option value="female">Femenino</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Generación</label>
                        <select name="generation_level" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="-1">Gen -1 (Abuelos)</option>
                            <option value="0" selected>Gen 0 (Padres / Tíos)</option>
                            <option value="1">Gen +1 (Hijos / Primos)</option>
                            <option value="2">Gen +2 (Nietos)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Vínculo con familiar</label>
                        <select name="relationship_type" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="">Sin vínculo inicial</option>
                            <option value="padre">Padre de...</option>
                            <option value="madre">Madre de...</option>
                            <option value="hijo">Hijo(a) de...</option>
                            <option value="esposo">Esposo(a)/Pareja de...</option>
                            <option value="hermano">Hermano(a) de...</option>
                            <option value="abuelo">Abuelo(a) de...</option>
                            <option value="tío">Tío(a) de...</option>
                            <option value="primo">Primo(a) de...</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Familiar existente</label>
                        <select name="related_member_id" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-sm text-white">
                            <option value="">Seleccionar...</option>
                            @foreach ($treeGraph['nodes'] as $node)
                                <option value="{{ $node['id'] }}">{{ $node['full_name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Foto (Opcional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-xs text-white">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-sm shadow-lg hover:bg-[#F3D36B] transition">
                    ➕ Crear y Añadir al Árbol
                </button>
            </form>
        </div>
    </div>

    <!-- Inferred & Suggested Relationships Confirmation Panel -->
    @if (! empty($resolvedRelationships['inferred']) || ! empty($resolvedRelationships['ambiguous']))
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-lg font-bold text-[#D4AF37]">🧬 Relaciones Inferidas y Sugerencias del Motor Genealógico</h3>
                    <p class="text-xs text-white/70">
                        El motor detecta automáticamente abuelos, nietos, hermanos, tíos y primos a partir de los vínculos padre-hijo.
                    </p>
                </div>
            </div>

            @if (! empty($resolvedRelationships['ambiguous']))
                <div class="space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-amber-300">⚠️ Sugerencias que Requieren Confirmación del Administrador</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach ($resolvedRelationships['ambiguous'] as $sug)
                            <div class="rounded-2xl bg-[#101A18]/90 border border-amber-400/40 p-3.5 flex items-center justify-between gap-3 text-xs">
                                <div>
                                    <p class="font-bold text-white">
                                        {{ $sug['member_name'] }} → <span class="text-[#D4AF37]">{{ $sug['label'] }}</span> de {{ $sug['related_member_name'] }}
                                    </p>
                                    <p class="text-[11px] text-white/60">{{ $sug['reason'] }}</p>
                                </div>
                                <form action="{{ route('admin.relationships.infer') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="member_id" value="{{ $sug['member_id'] }}">
                                    <input type="hidden" name="related_member_id" value="{{ $sug['related_member_id'] }}">
                                    <input type="hidden" name="relationship_type" value="{{ $sug['suggested_relationship_type'] }}">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold shrink-0">
                                        Confirmar
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>

<script>
    (function () {
        const nodesData = @json($treeGraph['nodes']);
        const edges = @json($treeGraph['edges']);
        const saveUrl = @json(route('admin.family-tree.node-position'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const nodesById = new Map(nodesData.map(n => [String(n.id), n]));

        const viewport = document.getElementById('tree-viewport');
        const stage = document.getElementById('tree-stage');
        const svgLayer = document.getElementById('tree-svg-layer');
        const genLabelsLayer = document.getElementById('tree-gen-labels');
        const inspector = document.getElementById('node-inspector');
        const visibleEdgesCounter = document.getElementById('visible-edges-counter');
        const zoomPercentBtn = document.getElementById('zoom-percent-btn');
        const nodeElements = Array.from(document.querySelectorAll('.tree-node'));

        let zoomScale = 1;
        let connectMode = false;
        let firstSelectedNodeId = null;
        let focusedNodeId = null;

        const activeLayers = {
            hierarchy: true,
            horizontal: false,
            inferred: false,
        };

        const generationNames = {
            '-2': 'Bisabuelos · Gen -2',
            '-1': 'Abuelos · Gen -1',
            '0': 'Padres / Tíos · Gen 0',
            '1': 'Hijos / Primos · Gen +1',
            '2': 'Nietos · Gen +2',
        };

        function applyZoom(scale) {
            zoomScale = Math.min(1.6, Math.max(0.28, scale));
            if (stage) {
                stage.style.transform = `scale(${zoomScale})`;
            }
            if (zoomPercentBtn) {
                zoomPercentBtn.textContent = `${Math.round(zoomScale * 100)}%`;
            }
        }

        window.zoomTree = function (delta) {
            applyZoom(zoomScale + delta);
        };

        window.resetTreeZoom = function () {
            applyZoom(1);
        };

        window.fitTreeToViewport = function () {
            if (!viewport || !stage || nodeElements.length === 0) return;
            const bounds = getTreeBounds();
            const pad = 60;
            const scaleX = (viewport.clientWidth - pad) / Math.max(400, bounds.maxX - bounds.minX);
            const scaleY = (viewport.clientHeight - pad) / Math.max(300, bounds.maxY - bounds.minY);
            const targetScale = Math.min(1, Math.max(0.28, Math.min(scaleX, scaleY)));
            applyZoom(targetScale);
            viewport.scrollTo({
                left: Math.max(0, (bounds.minX - 30) * targetScale),
                top: Math.max(0, (bounds.minY - 30) * targetScale),
                behavior: 'smooth',
            });
        };

        window.toggleTreeFullscreen = function () {
            if (!viewport) return;
            if (!document.fullscreenElement) {
                viewport.parentElement?.requestFullscreen?.().catch(() => {
                    viewport.requestFullscreen?.().catch(() => {});
                });
            } else {
                document.exitFullscreen?.().catch(() => {});
            }
        };

        window.toggleEdgeLayer = function (layerKey) {
            activeLayers[layerKey] = !activeLayers[layerKey];
            const btn = document.getElementById(`filter-layer-${layerKey}`);
            if (btn) {
                btn.classList.toggle('bg-[#D4AF37]', activeLayers[layerKey]);
                btn.classList.toggle('text-[#101A18]', activeLayers[layerKey]);
                btn.classList.toggle('text-white/70', !activeLayers[layerKey]);
            }
            renderEdges();
        };

        window.toggleConnectMode = function () {
            connectMode = !connectMode;
            firstSelectedNodeId = null;
            const statusEl = document.getElementById('connect-mode-status');
            const bannerEl = document.getElementById('connect-mode-banner');
            const instrEl = document.getElementById('connect-mode-instruction');

            if (statusEl) statusEl.textContent = connectMode ? 'ON' : 'OFF';
            if (bannerEl) bannerEl.classList.toggle('hidden', !connectMode);
            if (instrEl) instrEl.textContent = '👆 Haz clic en el primer integrante del árbol para iniciar la conexión familiar.';

            nodeElements.forEach(el => el.classList.remove('ring-4', 'ring-[#D4AF37]'));
        };

        window.clearNodeFocus = function () {
            focusedNodeId = null;
            if (inspector) inspector.classList.add('hidden');
            nodeElements.forEach(el => {
                el.classList.remove('opacity-25', 'ring-2', 'ring-[#D4AF37]', 'border-[#D4AF37]');
            });
            renderEdges();
        };

        function focusNode(nodeId) {
            const idStr = String(nodeId);
            if (focusedNodeId === idStr) {
                window.clearNodeFocus();
                return;
            }
            focusedNodeId = idStr;

            const connectedIds = new Set([idStr]);
            edges.forEach(edge => {
                if (String(edge.source) === idStr) connectedIds.add(String(edge.target));
                if (String(edge.target) === idStr) connectedIds.add(String(edge.source));
            });

            nodeElements.forEach(el => {
                const elId = String(el.dataset.nodeId);
                const isSelected = elId === idStr;
                const isConnected = connectedIds.has(elId);
                el.classList.toggle('opacity-25', !isConnected);
                el.classList.toggle('ring-2', isSelected);
                el.classList.toggle('ring-[#D4AF37]', isSelected);
            });

            const member = nodesById.get(idStr);
            if (member && inspector) {
                document.getElementById('inspector-photo').src = member.photo_url || `/media/families/${member.family_id}/members/${member.id}/photo`;
                document.getElementById('inspector-name').textContent = member.full_name;
                const nickEl = document.getElementById('inspector-nickname');
                nickEl.textContent = member.nickname ? `“${member.nickname}”` : '';
                nickEl.classList.toggle('hidden', !member.nickname);
                document.getElementById('inspector-gen').textContent = generationNames[String(member.generation_level)] || `Gen ${member.generation_level}`;

                const relListEl = document.getElementById('inspector-relationships');
                const rels = member.relationships || [];
                if (rels.length === 0) {
                    relListEl.innerHTML = '<p class="text-white/50 italic">Sin vínculos registrados aún.</p>';
                } else {
                    relListEl.innerHTML = rels.map(rel => `
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-[#101A18]/90 border border-white/10 px-2.5 py-1.5">
                            <span class="text-[#D4AF37] font-semibold shrink-0">${rel.label}</span>
                            <span class="text-white truncate text-right">${rel.related_member_name || ''}</span>
                        </div>
                    `).join('');
                }

                const connectBtn = document.getElementById('inspector-connect-btn');
                connectBtn.onclick = function () {
                    const selectA = document.getElementById('rel-member-a');
                    if (selectA) selectA.value = idStr;
                    document.getElementById('guided-relationship-card')?.scrollIntoView({ behavior: 'smooth' });
                    document.getElementById('rel-type-select')?.focus();
                };

                inspector.classList.remove('hidden');
            }

            renderEdges();
        }

        function getTreeBounds() {
            let minX = Infinity;
            let minY = Infinity;
            let maxX = 1200;
            let maxY = 680;

            nodeElements.forEach(el => {
                const x = parseFloat(el.style.left || el.dataset.x || '0');
                const y = parseFloat(el.style.top || el.dataset.y || '0');
                const w = el.offsetWidth || 208;
                const h = el.offsetHeight || 110;
                minX = Math.min(minX, x);
                minY = Math.min(minY, y);
                maxX = Math.max(maxX, x + w + 120);
                maxY = Math.max(maxY, y + h + 120);
            });

            if (minX === Infinity) minX = 0;
            if (minY === Infinity) minY = 0;
            return { minX, minY, maxX, maxY };
        }

        function updateStageBounds() {
            if (!stage) return;
            const bounds = getTreeBounds();
            stage.style.width = `${Math.max(1200, bounds.maxX)}px`;
            stage.style.height = `${Math.max(660, bounds.maxY)}px`;
            renderGenerationLabels();
        }

        function renderGenerationLabels() {
            if (!genLabelsLayer) return;
            const genYMap = new Map();
            nodeElements.forEach(el => {
                const gen = el.dataset.nodeGen;
                const y = parseFloat(el.style.top || el.dataset.y || '0');
                if (!genYMap.has(gen)) {
                    genYMap.set(gen, y);
                } else {
                    genYMap.set(gen, Math.min(genYMap.get(gen), y));
                }
            });

            genLabelsLayer.innerHTML = '';
            genYMap.forEach((y, gen) => {
                const label = document.createElement('div');
                label.className = 'absolute left-3 px-2.5 py-1 rounded-full bg-[#101A18]/85 border border-[#D4AF37]/25 text-[10px] font-bold uppercase tracking-wider text-[#D4AF37]/75';
                label.style.top = `${Math.max(8, y - 28)}px`;
                label.textContent = generationNames[String(gen)] || `Generación ${gen}`;
                genLabelsLayer.appendChild(label);
            });
        }

        function getNodeBox(nodeId) {
            const el = document.querySelector(`.tree-node[data-node-id="${nodeId}"]`);
            if (!el) return null;
            const x = parseFloat(el.style.left || el.dataset.x || '0');
            const y = parseFloat(el.style.top || el.dataset.y || '0');
            const w = el.offsetWidth || 208;
            const h = el.offsetHeight || 108;
            return {
                x, y, w, h,
                cx: x + w / 2,
                cy: y + h / 2,
                top: { x: x + w / 2, y },
                bottom: { x: x + w / 2, y: y + h },
                left: { x, y: y + h / 2 },
                right: { x: x + w, y: y + h / 2 },
            };
        }

        function shouldRenderEdge(edge) {
            if (focusedNodeId) {
                return String(edge.source) === focusedNodeId || String(edge.target) === focusedNodeId;
            }

            if (!edge.is_direct && !activeLayers.inferred) {
                return false;
            }

            const isHierarchy = edge.type === 'parent' || edge.type === 'spouse' || edge.type === 'partner';
            if (isHierarchy) {
                return activeLayers.hierarchy;
            }

            return activeLayers.horizontal;
        }

        function renderEdges() {
            if (!svgLayer) return;
            svgLayer.innerHTML = '';

            let renderedCount = 0;

            edges.forEach(edge => {
                if (!shouldRenderEdge(edge)) return;

                const b1 = getNodeBox(edge.source);
                const b2 = getNodeBox(edge.target);
                if (!b1 || !b2) return;

                renderedCount++;

                const isSpouse = edge.type === 'spouse' || edge.type === 'partner';
                const isParent = edge.type === 'parent';
                const strokeColor = isSpouse ? '#E11D48' : (isParent ? '#D4AF37' : '#34D399');

                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                let d = '';

                if (isSpouse) {
                    const leftBox = b1.cx <= b2.cx ? b1 : b2;
                    const rightBox = b1.cx <= b2.cx ? b2 : b1;
                    const p1 = leftBox.right;
                    const p2 = rightBox.left;
                    const midX = (p1.x + p2.x) / 2;
                    const midY = (p1.y + p2.y) / 2;
                    d = `M ${p1.x} ${p1.y} L ${p2.x} ${p2.y}`;

                    // Concept-map pill on spouse link
                    const pill = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
                    pill.setAttribute('x', String(midX - 13));
                    pill.setAttribute('y', String(midY - 9));
                    pill.setAttribute('width', '26');
                    pill.setAttribute('height', '18');
                    pill.setAttribute('rx', '9');
                    pill.setAttribute('fill', '#091210');
                    pill.setAttribute('stroke', '#E11D48');
                    pill.setAttribute('stroke-width', '1.2');
                    svgLayer.appendChild(pill);

                    const heart = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                    heart.setAttribute('x', String(midX));
                    heart.setAttribute('y', String(midY + 4));
                    heart.setAttribute('text-anchor', 'middle');
                    heart.setAttribute('font-size', '11');
                    heart.setAttribute('fill', '#FB7185');
                    heart.textContent = '♥';
                    svgLayer.appendChild(heart);
                } else if (isParent) {
                    const p1 = b1.bottom;
                    const p2 = b2.top;
                    const midY = (p1.y + p2.y) / 2;
                    const dx = p2.x - p1.x;
                    const r = Math.min(12, Math.abs(dx) / 2, Math.abs(p2.y - p1.y) / 4);

                    if (Math.abs(dx) < 3) {
                        d = `M ${p1.x} ${p1.y} L ${p2.x} ${p2.y - 4}`;
                    } else {
                        const dirX = dx > 0 ? 1 : -1;
                        d = `M ${p1.x} ${p1.y} L ${p1.x} ${midY - r} Q ${p1.x} ${midY} ${p1.x + dirX * r} ${midY} L ${p2.x - dirX * r} ${midY} Q ${p2.x} ${midY} ${p2.x} ${midY + r} L ${p2.x} ${p2.y - 4}`;
                    }

                    // Concept-map arrowhead pointing to child
                    const arrow = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
                    arrow.setAttribute('points', `${p2.x},${p2.y} ${p2.x - 4.5},${p2.y - 7} ${p2.x + 4.5},${p2.y - 7}`);
                    arrow.setAttribute('fill', '#D4AF37');
                    svgLayer.appendChild(arrow);
                } else {
                    const p1 = { x: b1.cx, y: b1.cy };
                    const p2 = { x: b2.cx, y: b2.cy };
                    const curveOffset = Math.min(70, Math.abs(p2.x - p1.x) * 0.2 + 24);
                    const ctrlY = Math.min(p1.y, p2.y) - curveOffset;
                    d = `M ${p1.x} ${p1.y} Q ${(p1.x + p2.x) / 2} ${ctrlY}, ${p2.x} ${p2.y}`;
                }

                path.setAttribute('d', d);
                path.setAttribute('fill', 'none');
                path.setAttribute('stroke', strokeColor);
                path.setAttribute('stroke-width', isSpouse ? '2.5' : (isParent ? '2' : '1.6'));
                path.setAttribute('stroke-opacity', focusedNodeId ? '0.95' : (isSpouse || isParent ? '0.78' : '0.55'));
                if (!isSpouse && !isParent) {
                    path.setAttribute('stroke-dasharray', '5,5');
                } else if (!edge.is_direct) {
                    path.setAttribute('stroke-dasharray', '4,4');
                }
                svgLayer.appendChild(path);
            });

            if (visibleEdgesCounter) {
                visibleEdgesCounter.textContent = focusedNodeId
                    ? `Enfoque activo: ${renderedCount} ${renderedCount === 1 ? 'vínculo' : 'vínculos'}`
                    : `${renderedCount} de ${edges.length} líneas visibles`;
            }
        }

        // Pan canvas by dragging empty background
        if (viewport) {
            let isPanning = false;
            let panStartX = 0;
            let panStartY = 0;
            let scrollStartLeft = 0;
            let scrollStartTop = 0;
            let panMoved = false;

            viewport.addEventListener('mousedown', function (e) {
                if (e.target.closest('.tree-node') || e.target.closest('#node-inspector')) return;
                isPanning = true;
                panMoved = false;
                panStartX = e.clientX;
                panStartY = e.clientY;
                scrollStartLeft = viewport.scrollLeft;
                scrollStartTop = viewport.scrollTop;
            });

            window.addEventListener('mousemove', function (e) {
                if (!isPanning) return;
                const dx = e.clientX - panStartX;
                const dy = e.clientY - panStartY;
                if (Math.abs(dx) > 3 || Math.abs(dy) > 3) panMoved = true;
                viewport.scrollLeft = scrollStartLeft - dx;
                viewport.scrollTop = scrollStartTop - dy;
            });

            window.addEventListener('mouseup', function () {
                if (isPanning && !panMoved && focusedNodeId) {
                    window.clearNodeFocus();
                }
                isPanning = false;
            });

            viewport.addEventListener('wheel', function (e) {
                if (!e.ctrlKey && !document.fullscreenElement) return;
                e.preventDefault();
                window.zoomTree(e.deltaY < 0 ? 0.08 : -0.08);
            }, { passive: false });
        }

        // Quick search & jump to node
        const searchInput = document.getElementById('tree-member-search');
        if (searchInput) {
            const jumpToMatch = function () {
                const query = searchInput.value.trim().toLowerCase();
                if (!query) return;
                const matched = nodesData.find(n => n.full_name.toLowerCase() === query)
                    || nodesData.find(n => n.full_name.toLowerCase().includes(query));
                if (!matched) return;

                const el = document.querySelector(`.tree-node[data-node-id="${matched.id}"]`);
                if (el && viewport) {
                    const x = parseFloat(el.style.left || '0') * zoomScale;
                    const y = parseFloat(el.style.top || '0') * zoomScale;
                    viewport.scrollTo({
                        left: Math.max(0, x - viewport.clientWidth / 2 + 100),
                        top: Math.max(0, y - viewport.clientHeight / 2 + 50),
                        behavior: 'smooth',
                    });
                    focusNode(matched.id);
                }
            };
            searchInput.addEventListener('change', jumpToMatch);
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    jumpToMatch();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && focusedNodeId) {
                window.clearNodeFocus();
            }
        });

        // Initialize node drag-and-drop (mouse + touch), click-to-focus, and click-to-connect
        nodeElements.forEach(nodeEl => {
            let isDragging = false;
            let didMove = false;
            let startClientX = 0;
            let startClientY = 0;
            let startNodeX = 0;
            let startNodeY = 0;

            function handleConnectClick() {
                const clickedId = nodeEl.dataset.nodeId;
                const clickedName = nodeEl.dataset.nodeName;
                const instrEl = document.getElementById('connect-mode-instruction');

                if (!firstSelectedNodeId) {
                    firstSelectedNodeId = clickedId;
                    nodeEl.classList.add('ring-4', 'ring-[#D4AF37]');
                    if (instrEl) {
                        instrEl.textContent = `Seleccionado: ${clickedName}. Ahora haz clic en el segundo integrante para vincularlos.`;
                    }
                } else if (firstSelectedNodeId !== clickedId) {
                    const selectA = document.getElementById('rel-member-a');
                    const selectB = document.getElementById('rel-member-b');
                    if (selectA) selectA.value = firstSelectedNodeId;
                    if (selectB) selectB.value = clickedId;

                    window.toggleConnectMode();
                    document.getElementById('guided-relationship-card')?.scrollIntoView({ behavior: 'smooth' });
                    document.getElementById('rel-type-select')?.focus();
                }
            }

            function startDrag(clientX, clientY) {
                isDragging = true;
                didMove = false;
                startClientX = clientX;
                startClientY = clientY;
                startNodeX = parseFloat(nodeEl.style.left || '0');
                startNodeY = parseFloat(nodeEl.style.top || '0');
            }

            function moveDrag(clientX, clientY) {
                if (!isDragging) return;
                const dx = (clientX - startClientX) / zoomScale;
                const dy = (clientY - startClientY) / zoomScale;

                if (Math.abs(clientX - startClientX) > 4 || Math.abs(clientY - startClientY) > 4) {
                    didMove = true;
                }
                if (!didMove) return;

                const nextX = Math.max(16, Math.round(startNodeX + dx));
                const nextY = Math.max(36, Math.round(startNodeY + dy));

                nodeEl.style.left = `${nextX}px`;
                nodeEl.style.top = `${nextY}px`;
                nodeEl.dataset.x = String(nextX);
                nodeEl.dataset.y = String(nextY);
                renderEdges();
            }

            function endDrag() {
                if (!isDragging) return;
                isDragging = false;

                if (!didMove) {
                    focusNode(nodeEl.dataset.nodeId);
                    return;
                }

                updateStageBounds();

                const memberId = parseInt(nodeEl.dataset.nodeId, 10);
                const x = parseInt(nodeEl.dataset.x || '80', 10);
                const y = parseInt(nodeEl.dataset.y || '85', 10);

                fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ member_id: memberId, x, y })
                }).catch(() => {});
            }

            nodeEl.addEventListener('mousedown', function (e) {
                if (connectMode) {
                    handleConnectClick();
                    return;
                }
                startDrag(e.clientX, e.clientY);
                e.preventDefault();
                e.stopPropagation();
            });

            nodeEl.addEventListener('touchstart', function (e) {
                if (e.touches.length !== 1) return;
                if (connectMode) {
                    e.preventDefault();
                    handleConnectClick();
                    return;
                }
                const touch = e.touches[0];
                startDrag(touch.clientX, touch.clientY);
                e.stopPropagation();
            }, { passive: false });

            window.addEventListener('mousemove', function (e) {
                moveDrag(e.clientX, e.clientY);
            });

            window.addEventListener('touchmove', function (e) {
                if (!isDragging || e.touches.length !== 1) return;
                e.preventDefault();
                const touch = e.touches[0];
                moveDrag(touch.clientX, touch.clientY);
            }, { passive: false });

            window.addEventListener('mouseup', endDrag);
            window.addEventListener('touchend', endDrag);
        });

        updateStageBounds();
        renderEdges();
        window.addEventListener('resize', renderEdges);
    })();
</script>
@endsection
