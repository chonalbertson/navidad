@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-6 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">🏆 Resultados Oficiales y Verificación • {{ $event->name }}</span>
            <h1 class="text-2xl font-extrabold text-white mt-1"> Estado de Revelaciones y Permutación del Sorteo</h1>
            <p class="text-xs text-white/75 mt-1">
                Supervisa quiénes ya descubrieron su misión en el portal navideño y verifica la integridad criptográfica del sorteo.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 text-xs">
            @if ($activeDraw)
                <a href="{{ route('admin.events.results.excel', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37] text-[#D4AF37] font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition">
                    📥 Descargar Excel
                </a>
                <a href="{{ route('admin.events.results.pdf', $event) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold hover:bg-[#F3D36B] transition">
                    📄 Descargar PDF
                </a>
            @endif
            <a href="{{ route('admin.events.participants', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#123D32] border border-[#D4AF37]/40 text-white font-bold">
                🙋‍♂️ Participantes
            </a>
            <a href="{{ route('admin.events.draw', $event) }}" class="px-3.5 py-2 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold">
                🎲 Centro de Sorteo
            </a>
        </div>
    </div>

    @if (! $activeDraw)
        <div class="card-christmas rounded-3xl p-8 text-center space-y-4">
            <div class="text-4xl">🎲</div>
            <h2 class="text-xl font-bold text-[#D4AF37]">Este evento aún no tiene un sorteo activo</h2>
            <p class="text-xs text-white/75">Dirígete al Centro de Sorteo para validar las restricciones y ejecutar el algoritmo.</p>
            <a href="{{ route('admin.events.draw', $event) }}" class="inline-block px-5 py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-xs">
                Ir al Centro de Sorteo
            </a>
        </div>
    @else
        <!-- Draw Verification Header -->
        <div class="card-christmas rounded-3xl p-6 space-y-3 border border-[#D4AF37]/50">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-emerald-400 uppercase">✓ Biyección Verificada Criptográficamente</span>
                    <h2 class="text-lg font-extrabold text-white">Sorteo Versión #{{ $activeDraw->version_number }} ({{ $activeDraw->participants_count }} Asignaciones)</h2>
                </div>
                <button
                    type="button"
                    onclick="document.querySelectorAll('.spoiler-receiver').forEach(el => el.classList.toggle('blur-sm'))"
                    class="px-3.5 py-2 rounded-xl bg-[#101A18] border border-[#D4AF37] text-[#D4AF37] text-xs font-bold hover:bg-[#D4AF37] hover:text-[#101A18] transition"
                >
                    👁️ Mostrar / Ocultar Destinatarios (Modo Anti-Spoiler)
                </button>
            </div>
            <p class="text-xs text-white/70 font-mono break-all">
                SHA-256: <span class="text-[#D4AF37]">{{ $activeDraw->verification_hash }}</span>
            </p>
        </div>

        <!-- Assignments Table -->
        <div class="card-christmas rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-[#D4AF37]/30 text-[#D4AF37] uppercase">
                        <th class="py-3 px-3">Amigo Secreto (Quien Regala)</th>
                        <th class="py-3 px-3">Misión Asignada (Quien Recibe)</th>
                        <th class="py-3 px-3">Estado de Revelación</th>
                        <th class="py-3 px-3">Fecha de Apertura</th>
                        <th class="py-3 px-3">Lista de Deseos</th>
                        <th class="py-3 px-3">Compartir Resultado Privado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    @foreach ($activeDraw->assignments as $assignment)
                        <tr>
                            <td class="py-3 px-3 font-bold text-white">
                                {{ $assignment->giverMember?->full_name }}
                            </td>
                            <td class="py-3 px-3">
                                <span class="spoiler-receiver blur-sm transition duration-200 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] font-bold select-all">
                                    🎁 {{ $assignment->receiverMember?->full_name }}
                                </span>
                            </td>
                            <td class="py-3 px-3">
                                @if ($assignment->is_revealed)
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-bold">
                                        ✅ Revelado
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300">
                                        ⏳ Pendiente
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-white/70">
                                {{ $assignment->revealed_at ? $assignment->revealed_at->setTimezone('America/Lima')->format('d/m/Y H:i') : '—' }}
                            </td>
                            <td class="py-3 px-3 text-white/80">
                                {{ $assignment->receiverParticipant?->wishlist?->items?->count() ?? 0 }} deseos registrados
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ $resultWhatsappUrls[$assignment->id] ?? '#' }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-700/80 hover:bg-emerald-600 border border-emerald-400/50 text-white font-bold transition whitespace-nowrap"
                                    >
                                        📲 WhatsApp
                                    </a>
                                    <button
                                        type="button"
                                        data-message="{{ $resultMessages[$assignment->id] ?? '' }}"
                                        onclick="copyPrivateResultMessage(this)"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#101A18] hover:bg-[#123D32] border border-[#D4AF37]/50 text-[#D4AF37] font-bold transition whitespace-nowrap cursor-pointer"
                                    >
                                        📋 Copiar Mensaje
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<script>
    function copyPrivateResultMessage(button) {
        const text = button.dataset.message || '';
        if (!text) return;

        const showCopied = function () {
            const original = button.dataset.originalLabel || button.textContent.trim();
            button.dataset.originalLabel = original;
            button.textContent = '✓ Copiado';
            button.classList.add('bg-emerald-700', 'text-white', 'border-emerald-400');
            setTimeout(function () {
                button.textContent = original;
                button.classList.remove('bg-emerald-700', 'text-white', 'border-emerald-400');
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(showCopied).catch(function () {
                fallbackCopyPrivateResult(text, showCopied);
            });
        } else {
            fallbackCopyPrivateResult(text, showCopied);
        }
    }

    function fallbackCopyPrivateResult(text, onSuccess) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            if (document.execCommand('copy')) {
                onSuccess();
            }
        } finally {
            document.body.removeChild(textarea);
        }
    }
</script>
@endsection
