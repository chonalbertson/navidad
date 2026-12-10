<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel Administrativo — FAMILY VALENTIN SULCA' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .admin-sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 50;
            width: 18rem;
            max-width: 85vw;
            transform: translateX(-100%);
            transition: transform 0.2s ease-out;
        }
        .admin-sidebar.is-open {
            transform: translateX(0);
        }
        .admin-sidebar-backdrop {
            position: fixed;
            inset: 0;
            z-index: 40;
            background: rgba(0, 0, 0, 0.7);
            display: none;
        }
        .admin-sidebar-backdrop.is-open {
            display: block;
        }
        @media (min-width: 1024px) {
            .admin-sidebar {
                position: static;
                transform: none !important;
                z-index: auto;
                max-width: none;
            }
            .admin-sidebar-backdrop,
            .admin-mobile-only {
                display: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[#101A18] text-white antialiased selection:bg-[#D4AF37] selection:text-[#101A18]">
@php
    $currentUser = auth()->user();
    $activeFamily = $family ?? ($currentUser?->currentFamily ?? \App\Models\Family::find($currentUser?->current_family_id));
    $userFamilies = $currentUser
        ? ($currentUser->is_super_admin ? \App\Models\Family::orderBy('name')->get() : $currentUser->families()->orderBy('name')->get())
        : collect();
    $latestEvent = $activeFamily
        ? \App\Models\Event::where('family_id', $activeFamily->id)->orderByDesc('celebration_date')->first()
        : null;
@endphp

<div class="min-h-screen flex flex-col lg:flex-row">
    <!-- Mobile Sidebar Backdrop -->
    <div
        id="admin-sidebar-backdrop"
        onclick="window.toggleAdminSidebar(false)"
        class="admin-sidebar-backdrop"
    ></div>

    <!-- Sidebar with all 20 SaaS Modules -->
    <aside
        id="admin-sidebar"
        class="admin-sidebar shrink-0 bg-[#0B261F] border-r border-[#D4AF37]/25 flex flex-col"
    >
        <div class="p-4 border-b border-[#D4AF37]/20 flex items-center justify-between gap-2">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#A82032] to-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center shadow-md shrink-0">
                    <span class="text-lg">🎄</span>
                </div>
                <div class="min-w-0">
                    <span class="block text-[11px] uppercase tracking-widest text-[#D4AF37] font-bold">SaaS Multi-Familia</span>
                    <span class="block text-sm font-bold text-white truncate">FAMILY VALENTIN SULCA</span>
                </div>
            </a>
            <button
                type="button"
                onclick="window.toggleAdminSidebar(false)"
                class="admin-mobile-only p-1.5 rounded-lg text-white/75 hover:text-white hover:bg-white/10"
                aria-label="Cerrar menú"
            >
                ✕
            </button>
        </div>

        <!-- Active Family Switcher -->
        @if ($userFamilies->isNotEmpty())
            <div class="px-4 py-3 bg-[#123D32]/60 border-b border-[#D4AF37]/20">
                <form action="{{ route('admin.switch-family') }}" method="POST" class="space-y-1.5">
                    @csrf
                    <label for="sidebar-family-switcher" class="block text-[11px] uppercase tracking-wider text-[#D4AF37] font-semibold">
                        Familia Activa
                    </label>
                    <div class="flex gap-1.5">
                        <select
                            id="sidebar-family-switcher"
                            name="family_id"
                            onchange="this.form.submit()"
                            class="w-full rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1.5 text-xs text-white focus:border-[#D4AF37] focus:outline-none"
                        >
                            @foreach ($userFamilies as $fam)
                                <option value="{{ $fam->id }}" @selected($activeFamily && $activeFamily->id === $fam->id)>
                                    {{ $fam->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
        @endif

        <!-- 20-Item Navigation Menu -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-xs">
            <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-widest text-[#D4AF37]/80">Núcleo Familiar</div>
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>📊</span> <span>1. Dashboard</span>
            </a>
            <a href="{{ route('admin.families') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.families*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🏠</span> <span>2. Familias</span>
            </a>
            <a href="{{ route('admin.members') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.members*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>👨‍👩‍👧‍👦</span> <span>3. Integrantes</span>
            </a>
            <a href="{{ route('admin.family-tree') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.family-tree*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🌳</span> <span>4. Árbol Familiar Interactivo</span>
            </a>
            <a href="{{ route('admin.relationships') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.relationships*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🧬</span> <span>5. Parentescos e Inferencia</span>
            </a>

            <div class="pt-3 px-2 pb-1 text-[10px] font-bold uppercase tracking-widest text-[#D4AF37]/80">Eventos y Sorteo</div>
            <a href="{{ route('admin.events') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.events') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🎄</span> <span>6. Eventos Celebración</span>
            </a>
            <a href="{{ $latestEvent ? route('admin.events.participants', $latestEvent) : route('admin.events') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.events.participants*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🙋‍♂️</span> <span>7. Participantes</span>
            </a>
            <a href="{{ route('roulette') }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>🎡</span>
                <span class="flex-1">8. Sorteo de Casa (Ruleta)</span>
                <span class="text-[10px] text-[#D4AF37]">↗</span>
            </a>
            <a href="{{ $latestEvent ? route('admin.events.restrictions', $latestEvent) : route('admin.events') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.events.restrictions*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🛡️</span> <span>10. Restricciones y Simulador</span>
            </a>
            <a href="{{ $latestEvent ? route('admin.events.results', $latestEvent) : route('admin.events') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.events.results*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>🏆</span> <span>11. Resultados del Sorteo</span>
            </a>
            <a href="{{ route('admin.events.history') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition {{ request()->routeIs('admin.events.history*') ? 'bg-[#A82032] text-white font-semibold shadow' : 'text-white/80 hover:bg-[#123D32] hover:text-white' }}">
                <span>📜</span> <span>Historial de Sorteos</span>
            </a>

            <div class="pt-3 px-2 pb-1 text-[10px] font-bold uppercase tracking-widest text-[#D4AF37]/80">Experiencia y Gestión</div>
            <a href="{{ route('admin.settings', ['tab' => 'wishlists']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>🎁</span> <span>12. Listas de Deseos</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'messages']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>💌</span> <span>13. Mensajes Secretos</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'budgets']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>💰</span> <span>14. Presupuestos (S/)</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'notifications']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>📲</span> <span>15. Notificaciones WhatsApp</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'reports']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>📈</span> <span>16. Reportes</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'users']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>👤</span> <span>17. Usuarios</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'roles']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>🛡️</span> <span>18. Roles</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'general']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>⚙️</span> <span>19. Configuración y Multimedia</span>
            </a>
            <a href="{{ route('admin.settings', ['tab' => 'audit']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-white/80 hover:bg-[#123D32] hover:text-white transition">
                <span>🔒</span> <span>20. Auditoría</span>
            </a>
        </nav>

        <!-- Admin User Footer -->
        <div class="p-4 border-t border-[#D4AF37]/20 bg-[#101A18]/60 flex items-center justify-between gap-2">
            <div class="truncate">
                <p class="text-xs font-semibold text-white truncate">{{ $currentUser?->name }}</p>
                <p class="text-[11px] text-[#D4AF37] truncate">{{ $activeFamily?->name ?? 'Sin familia' }}</p>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#A82032]/80 hover:bg-[#A82032] text-xs font-medium text-white transition">
                    Salir
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="sticky top-0 z-30 h-14 sm:h-16 bg-[#123D32]/90 backdrop-blur-md border-b border-[#D4AF37]/20 px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <button
                    type="button"
                    onclick="window.toggleAdminSidebar(true)"
                    class="admin-mobile-only inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] hover:border-[#D4AF37] shrink-0"
                    aria-label="Abrir menú"
                >
                    ☰
                </button>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#D4AF37]/15 text-[#D4AF37] border border-[#D4AF37]/30 truncate max-w-[165px] sm:max-w-none">
                    🎄 {{ $activeFamily?->name ?? 'Familia Activa' }}
                </span>
                @if ($latestEvent)
                    <span class="hidden md:inline-flex items-center px-2.5 py-1 rounded-full text-xs bg-[#101A18] text-white/80 border border-white/10 truncate">
                        Evento actual: <strong class="ml-1 text-[#D4AF37]">{{ $latestEvent->name }}</strong>
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('participate') }}" target="_blank" class="px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#D4AF37] text-[#101A18] hover:bg-[#F3D36B] transition">
                    🎁 <span class="hidden sm:inline">Vista </span>Participante
                </a>
            </div>
        </header>

        <!-- Flash Banners -->
        <div class="px-3 sm:px-6 pt-3 sm:pt-4 space-y-3">
            @if (session('status'))
                <div class="rounded-xl bg-[#123D32] border border-[#D4AF37] px-4 py-3 text-sm text-white shadow flex items-center gap-3">
                    <span class="text-[#D4AF37] text-lg">✨</span>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-[#A82032]/25 border border-[#A82032] px-4 py-3 text-sm text-white shadow space-y-1">
                    <div class="font-bold text-[#F3D36B]">Por favor corrige los siguientes detalles:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <main class="flex-1 p-3 sm:p-6">
            @yield('content')
        </main>
    </div>
</div>

<script>
    window.toggleAdminSidebar = function (open) {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        if (!sidebar || !backdrop) return;

        const shouldOpen = typeof open === 'boolean'
            ? open
            : !sidebar.classList.contains('is-open');

        sidebar.classList.toggle('is-open', shouldOpen);
        backdrop.classList.toggle('is-open', shouldOpen);
        document.body.classList.toggle('overflow-hidden', shouldOpen);
    };
</script>
</body>
</html>
