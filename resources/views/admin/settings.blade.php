@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="card-christmas rounded-3xl p-6">
        <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">⚙️ Configuración Integral, Multimedia, Moderación y Auditoría</span>
        <h1 class="text-2xl font-extrabold text-white mt-1">Centro de Administración — {{ $family->name }}</h1>
        <p class="text-xs text-white/75 mt-1">
            Gestiona la configuración general, WhatsApp Cloud API, códigos de invitación, presupuestos, listas de deseos, moderación de mensajes, galería privada y auditoría.
        </p>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 text-xs">
        @php
            $tabs = [
                'general' => '⚙️ Configuración General',
                'codes' => '🔑 Códigos e Invitaciones',
                'wishlists' => '🎁 Listas de Deseos',
                'budgets' => '💰 Presupuestos (S/)',
                'messages' => '💌 Moderación Mensajes',
                'notifications' => '📲 Notificaciones WhatsApp',
                'reports' => '📈 Reportes Ejecutivos',
                'users' => '👤 Usuarios Admin',
                'roles' => '🛡️ Roles y Permisos',
                'media' => '📸 Galería Multimedia',
                'history' => '📜 Historial de Sorteos',
                'audit' => '🔒 Auditoría del Sistema',
                'security' => '🔐 Contraseña Admin',
            ];
        @endphp
        @foreach ($tabs as $tabKey => $tabLabel)
            <a
                href="{{ route('admin.settings', ['tab' => $tabKey]) }}"
                class="px-3.5 py-2 rounded-xl font-bold transition {{ $activeTab === $tabKey ? 'bg-[#A82032] text-white border border-[#D4AF37] shadow' : 'bg-[#123D32]/70 text-white/80 hover:text-white' }}"
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    <!-- TAB: GENERAL SETTINGS -->
    @if ($activeTab === 'general')
        <div class="card-christmas rounded-3xl p-6 max-w-2xl space-y-5">
            <h2 class="text-lg font-bold text-[#D4AF37]">Configuración General de la Familia y Experiencia Navideña</h2>
            <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section" value="general">
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombre Oficial de la Familia</label>
                    <input type="text" name="name" value="{{ $family->name }}" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-sm text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Descripción Familiar</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white">{{ $family->description }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Zona Horaria</label>
                        <input type="text" name="timezone" value="{{ $family->timezone ?: 'America/Lima' }}" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Moneda Oficial</label>
                        <input type="text" name="currency" value="{{ $family->currency ?: 'PEN' }}" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2 text-sm text-white">
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <label class="flex items-center gap-2.5 text-white cursor-pointer">
                        <input type="checkbox" name="enable_snow_animation" value="1" @checked(($family->settings['enable_snow_animation'] ?? true)) class="rounded bg-[#101A18]">
                        <span>Activar animación de nieve navideña en el portal de participantes</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-white cursor-pointer">
                        <input type="checkbox" name="enable_christmas_music" value="1" @checked(($family->settings['enable_christmas_music'] ?? true)) class="rounded bg-[#101A18]">
                        <span>Permitir melodía navideña opcional en la revelación</span>
                    </label>
                    <label class="flex items-center gap-2.5 text-white cursor-pointer">
                        <input type="checkbox" name="allow_secret_messages" value="1" @checked(($family->settings['allow_secret_messages'] ?? true)) class="rounded bg-[#101A18]">
                        <span>Habilitar módulo de mensajes secretos anónimos</span>
                    </label>
                </div>

                <button type="submit" class="px-6 py-3 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-sm">
                    Guardar Configuración
                </button>
            </form>
        </div>
    @endif

    <!-- TAB: ACCESS CODES & INVITATIONS -->
    @if ($activeTab === 'codes')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">🔑 Registro de Códigos Secretos e Invitaciones ({{ $accessCodes->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#D4AF37]/30 text-[#D4AF37] uppercase">
                            <th class="py-2.5 px-3">Integrante</th>
                            <th class="py-2.5 px-3">Evento</th>
                            <th class="py-2.5 px-3">Prefijo</th>
                            <th class="py-2.5 px-3">Estado</th>
                            <th class="py-2.5 px-3">Último Acceso</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @forelse ($accessCodes as $code)
                            <tr>
                                <td class="py-2.5 px-3 font-bold text-white">{{ $code->member?->full_name }}</td>
                                <td class="py-2.5 px-3 text-white/80">{{ $code->event?->name }}</td>
                                <td class="py-2.5 px-3 font-mono text-[#D4AF37]">{{ $code->code_prefix }}•••</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $code->status === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-white/10 text-white/50' }}">
                                        {{ $code->status }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-white/60">{{ $code->last_used_at?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-white/50">No hay códigos generados aún.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB: WISHLISTS OVERVIEW -->
    @if ($activeTab === 'wishlists')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">🎁 Estado de Listas de Deseos por Participante</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @forelse ($wishlists as $wl)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 space-y-1">
                        <h3 class="font-bold text-white text-sm">{{ $wl->member?->full_name }}</h3>
                        <p class="text-xs text-white/65">Evento: {{ $wl->event?->name }}</p>
                        <p class="text-xs font-bold text-[#D4AF37]">⭐ {{ $wl->items_count }} deseos registrados</p>
                    </div>
                @empty
                    <p class="text-xs text-white/60">Sin listas de deseos activas.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: BUDGETS -->
    @if ($activeTab === 'budgets')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">💰 Presupuestos Oficiales en Soles (S/)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse ($budgets as $b)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 space-y-1 text-xs">
                        <h3 class="font-bold text-white text-sm">{{ $b->event?->name }}</h3>
                        <p class="text-[#D4AF37] font-bold">
                            Mínimo: S/ {{ number_format((float) $b->min_amount, 2) }} •
                            Máximo: S/ {{ number_format((float) $b->max_amount, 2) }} •
                            Recomendado: S/ {{ number_format((float) $b->recommended_amount, 2) }}
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-white/60">Sin presupuestos configurados.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: SECRET MESSAGES MODERATION -->
    @if ($activeTab === 'messages')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">💌 Moderación de Mensajes Secretos (Sin Exponer Identidades)</h2>
            <div class="space-y-3">
                @forelse ($secretMessages as $msg)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-white/10 p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs">
                        <div class="space-y-1">
                            <span class="font-bold text-[#D4AF37]">{{ $msg->sender_alias }} ({{ $msg->event?->name }})</span>
                            <p class="text-white/90">{{ $msg->message }}</p>
                            <span class="text-[10px] text-white/50">Estado: {{ $msg->moderation_status }} • {{ $msg->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <form action="{{ route('admin.settings.update') }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="section" value="moderate_message">
                            <input type="hidden" name="message_id" value="{{ $msg->id }}">
                            <select name="moderation_status" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-2.5 py-1 text-white">
                                <option value="approved" @selected($msg->moderation_status === 'approved')>Aprobado</option>
                                <option value="flagged" @selected($msg->moderation_status === 'flagged')>Marcado</option>
                                <option value="hidden" @selected($msg->moderation_status === 'hidden')>Oculto</option>
                            </select>
                            <button type="submit" class="px-3 py-1 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">Aplicar</button>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-white/60">No hay mensajes secretos registrados aún.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: NOTIFICATIONS -->
    @if ($activeTab === 'notifications')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#D4AF37]">📲 Registro de Notificaciones WhatsApp</h2>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $whatsAppConfigured ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">
                    {{ $whatsAppConfigured ? 'Cloud API Activa' : 'Modo Enlace Directo wa.me Activo' }}
                </span>
            </div>
            <div class="space-y-2.5">
                @forelse ($notifications as $notif)
                    <div class="rounded-xl bg-[#101A18]/85 border border-white/10 p-3.5 text-xs flex items-center justify-between">
                        <div>
                            <p class="font-bold text-white">{{ $notif->member?->full_name }} ({{ $notif->recipient_phone ?: 'Sin teléfono' }})</p>
                            <p class="text-[11px] text-white/60">Tipo: {{ $notif->notification_type }} • {{ $notif->error_message ?: 'OK' }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded font-bold uppercase text-[10px] bg-white/10 text-[#D4AF37]">{{ $notif->status }}</span>
                    </div>
                @empty
                    <p class="text-xs text-white/60">Sin notificaciones registradas.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: EXECUTIVE REPORTS -->
    @if ($activeTab === 'reports')
        <div class="card-christmas rounded-3xl p-6 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-[#D4AF37]">📈 Reporte Ejecutivo Consolidado — {{ $family->name }}</h2>
                    <p class="text-xs text-white/70">Indicadores globales de participación, revelación secreta, presupuestos y actividad navideña (sin exponer emparejamientos secretos).</p>
                </div>
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs shadow hover:bg-[#F3D36B] transition">
                    🖨️ Imprimir / Exportar Reporte PDF
                </button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 space-y-1">
                    <span class="text-white/65">Integrantes Totales</span>
                    <p class="text-2xl font-extrabold text-white">{{ $reportMetrics['total_members'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 space-y-1">
                    <span class="text-white/65">Participantes Confirmados</span>
                    <p class="text-2xl font-extrabold text-emerald-400">{{ $reportMetrics['confirmed_participants'] ?? 0 }} / {{ $reportMetrics['total_participants'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 space-y-1">
                    <span class="text-white/65">Tasa de Revelación</span>
                    <p class="text-2xl font-extrabold text-[#D4AF37]">{{ $reportMetrics['revelation_rate'] ?? 0 }}%</p>
                </div>
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/30 p-4 space-y-1">
                    <span class="text-white/65">Deseos Registrados</span>
                    <p class="text-2xl font-extrabold text-white">{{ $reportMetrics['total_wishlist_items'] ?? 0 }}</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#D4AF37]/30 text-[#D4AF37] uppercase">
                            <th class="py-2.5 px-3">Evento</th>
                            <th class="py-2.5 px-3">Fecha Celebración</th>
                            <th class="py-2.5 px-3">Presupuesto (PEN)</th>
                            <th class="py-2.5 px-3">Estado</th>
                            <th class="py-2.5 px-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @forelse ($events as $ev)
                            <tr>
                                <td class="py-2.5 px-3 font-bold text-white">{{ $ev->name }}</td>
                                <td class="py-2.5 px-3 text-white/80">{{ $ev->celebration_date?->format('d/m/Y H:i') }}</td>
                                <td class="py-2.5 px-3 text-[#D4AF37] font-semibold">S/ {{ number_format((float) $ev->min_budget, 2) }} – S/ {{ number_format((float) $ev->max_budget, 2) }}</td>
                                <td class="py-2.5 px-3 uppercase font-bold text-emerald-300">{{ $ev->status }}</td>
                                <td class="py-2.5 px-3">
                                    <a href="{{ route('admin.events.results', $ev) }}" class="text-[#D4AF37] underline font-bold">Ver Estado →</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-white/50">Sin eventos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- TAB: ADMIN USERS MANAGEMENT -->
    @if ($activeTab === 'users')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
                <h2 class="text-lg font-bold text-[#D4AF37]">👤 Agregar Administrador Familiar</h2>
                <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="section" value="create_admin_user">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nombre Completo *</label>
                        <input type="text" name="name" required placeholder="Ej. Elena Morales de Valentín" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Correo Electrónico *</label>
                        <input type="email" name="email" required placeholder="elena@valentin-sulca.pe" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Teléfono / WhatsApp</label>
                        <input type="text" name="phone" placeholder="+51 987 654 321" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Rol en la Familia *</label>
                        <select name="role" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            <option value="admin">Administrador Familiar (admin)</option>
                            <option value="moderator">Moderador / Organizador (moderator)</option>
                            <option value="owner">Propietario Principal (owner)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Contraseña Inicial</label>
                        <input type="password" name="password" placeholder="Mínimo 8 caracteres" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                        Guardar y Asignar a la Familia
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 card-christmas rounded-3xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Usuarios Administrativos de {{ $family->name }} ({{ ($familyUsers ?? collect())->count() }})</h2>
                <div class="space-y-3">
                    @forelse ($familyUsers ?? [] as $fUser)
                        <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 flex flex-wrap items-center justify-between gap-4 text-xs">
                            <div>
                                <p class="font-bold text-white text-sm">{{ $fUser->name }}</p>
                                <p class="text-white/65">{{ $fUser->email }} {{ $fUser->phone ? '• '.$fUser->phone : '' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full bg-[#123D32] border border-[#D4AF37]/40 text-[#D4AF37] font-bold uppercase">
                                    {{ $fUser->pivot?->role ?? 'admin' }}
                                </span>
                                @if ($fUser->is_super_admin)
                                    <span class="px-2.5 py-1 rounded-full bg-[#A82032] text-white font-bold text-[10px] uppercase">Super Admin</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-white/60">No hay usuarios administrativos adicionales.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- TAB: ROLES & PERMISSIONS -->
    @if ($activeTab === 'roles')
        <div class="card-christmas rounded-3xl p-6 space-y-6">
            <div>
                <h2 class="text-lg font-bold text-[#D4AF37]">🛡️ Matriz de Roles y Permisos Multi-Familia</h2>
                <p class="text-xs text-white/70">Gestiona el nivel de acceso de cada administrador sobre la familia activa y revisa las políticas de privacidad del sorteo.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/40 p-4 space-y-2">
                    <span class="px-2.5 py-0.5 rounded bg-[#A82032] text-white font-bold uppercase text-[10px]">Owner (Propietario)</span>
                    <p class="font-bold text-white">Control Total del Grupo Familiar</p>
                    <ul class="space-y-1 text-white/75 list-disc list-inside">
                        <li>Configurar familia, árbol y parentescos</li>
                        <li>Crear eventos, presupuestos y restricciones</li>
                        <li>Ejecutar y anular sorteos con justificación</li>
                        <li>Gestionar otros usuarios y roles</li>
                    </ul>
                </div>
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/40 p-4 space-y-2">
                    <span class="px-2.5 py-0.5 rounded bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-bold uppercase text-[10px]">Admin (Organizador)</span>
                    <p class="font-bold text-white">Gestión Operativa de Eventos</p>
                    <ul class="space-y-1 text-white/75 list-disc list-inside">
                        <li>Agregar integrantes y armar el árbol</li>
                        <li>Generar códigos secretos FVS y enviar por WhatsApp</li>
                        <li>Simular factibilidad y ejecutar sorteos</li>
                        <li>Subir recuerdos a la galería multimedia</li>
                    </ul>
                </div>
                <div class="rounded-2xl bg-[#101A18]/90 border border-[#D4AF37]/40 p-4 space-y-2">
                    <span class="px-2.5 py-0.5 rounded bg-white/10 text-white font-bold uppercase text-[10px]">Moderator (Moderador)</span>
                    <p class="font-bold text-white">Moderación y Acompañamiento</p>
                    <ul class="space-y-1 text-white/75 list-disc list-inside">
                        <li>Moderar mensajes secretos sin ver remitentes</li>
                        <li>Supervisar estado de confirmación y revelación</li>
                        <li>Restricción estricta: ningún rol ve asignaciones secretas</li>
                    </ul>
                </div>
            </div>

            <div class="space-y-3 pt-2">
                <h3 class="text-sm font-bold text-white">Actualizar Rol de Administradores Vinculados</h3>
                @foreach ($familyUsers ?? [] as $fUser)
                    <form action="{{ route('admin.settings.update') }}" method="POST" class="rounded-2xl bg-[#101A18]/85 border border-white/10 p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        @csrf
                        <input type="hidden" name="section" value="update_user_role">
                        <input type="hidden" name="target_user_id" value="{{ $fUser->id }}">
                        <div>
                            <span class="font-bold text-white">{{ $fUser->name }}</span>
                            <span class="text-white/60 ml-2">({{ $fUser->email }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="role" class="rounded-lg bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                                <option value="owner" @selected(($fUser->pivot?->role ?? '') === 'owner')>Owner (Propietario)</option>
                                <option value="admin" @selected(($fUser->pivot?->role ?? 'admin') === 'admin')>Admin (Organizador)</option>
                                <option value="moderator" @selected(($fUser->pivot?->role ?? '') === 'moderator')>Moderator (Moderador)</option>
                            </select>
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold">
                                Guardar Rol
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <!-- TAB: PRIVATE MEDIA GALLERY -->
    @if ($activeTab === 'media')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="card-christmas rounded-3xl p-6 space-y-4 h-fit">
                <h2 class="text-lg font-bold text-[#D4AF37]">📸 Subir Recuerdo Familiar</h2>
                <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="section" value="upload_media">
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Evento *</label>
                        <select name="event_id" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                            @foreach ($events as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Título de la Foto</label>
                        <input type="text" name="title" placeholder="Cena de Nochebuena..." class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-2 text-white">
                    </div>
                    <div>
                        <label class="block font-bold uppercase text-[#D4AF37] mb-1">Imagen (JPEG, PNG, WEBP, GIF máx 8MB) *</label>
                        <input type="file" name="photo" required accept="image/*" class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3 py-1.5 text-white">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                        Subir a Galería Privada
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 card-christmas rounded-3xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Galería Privada de la Familia ({{ $mediaItems->count() }})</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @forelse ($mediaItems as $media)
                        <div class="rounded-2xl bg-[#101A18] border border-[#D4AF37]/30 overflow-hidden flex flex-col justify-between">
                            <img src="{{ route('media.serve', ['media' => $media->id, 'thumb' => 1]) }}" alt="{{ $media->title }}" class="w-full h-36 object-cover">
                            <div class="p-3 text-xs flex items-center justify-between gap-2">
                                <span class="truncate text-white font-medium">{{ $media->title ?: 'Recuerdo navideño' }}</span>
                                <form action="{{ route('admin.settings.update') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="section" value="delete_media">
                                    <input type="hidden" name="media_id" value="{{ $media->id }}">
                                    <button type="submit" class="text-[#A82032] font-bold">🗑</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="col-span-full text-xs text-white/60">No hay fotos cargadas aún.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- TAB: HISTORICAL DRAWS -->
    @if ($activeTab === 'history')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">📜 Historial de Eventos y Sorteos Ejecutados</h2>
            <div class="space-y-3">
                @forelse ($historicalDraws as $hd)
                    <div class="rounded-2xl bg-[#101A18]/85 border border-[#D4AF37]/30 p-4 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-white">{{ $hd->event?->name }} — Sorteo v{{ $hd->version_number }}</span>
                            <span class="text-[#D4AF37] font-bold uppercase">{{ $hd->status }}</span>
                        </div>
                        <p class="text-white/65">Ejecutado el {{ $hd->executed_at?->format('d/m/Y H:i') }} • {{ $hd->participants_count }} participantes</p>
                        <p class="font-mono text-[10px] text-white/50">SHA-256: {{ $hd->verification_hash }}</p>
                    </div>
                @empty
                    <p class="text-xs text-white/60">Sin sorteos históricos.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: AUDIT LOGS -->
    @if ($activeTab === 'audit')
        <div class="card-christmas rounded-3xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">🔒 Bitácora de Auditoría y Trazabilidad</h2>
            <div class="space-y-2 max-h-[500px] overflow-y-auto">
                @forelse ($auditLogs as $log)
                    <div class="rounded-xl bg-[#101A18]/90 border border-white/10 p-3 text-xs flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-[#D4AF37]">{{ $log->action }}</span>
                            <span class="text-white/70 ml-2">Usuario: {{ $log->user?->name ?? 'Participante/Sistema' }}</span>
                        </div>
                        <span class="text-[11px] text-white/50">{{ $log->ip_address }} • {{ $log->created_at?->format('d/m/Y H:i:s') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-white/60">Sin registros de auditoría.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: SECURITY & PASSWORD -->
    @if ($activeTab === 'security')
        <div class="card-christmas rounded-3xl p-6 max-w-md space-y-4">
            <h2 class="text-lg font-bold text-[#D4AF37]">🛡️ Actualizar Contraseña de Administrador</h2>
            <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="section" value="password">
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Contraseña Actual</label>
                    <input type="password" name="current_password" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Nueva Contraseña</label>
                    <input type="password" name="password" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-white">
                </div>
                <div>
                    <label class="block font-bold uppercase text-[#D4AF37] mb-1">Confirmar Nueva Contraseña</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-white">
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                    Actualizar Contraseña
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
