@extends('layouts.participant')

@section('content')
<div class="space-y-8">
    <div class="card-christmas rounded-3xl p-6 sm:p-8">
        <span class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">💌 Mensajería Anónima Cifrada</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Centro de Mensajes Secretos</h1>
        <p class="text-xs sm:text-sm text-white/75 mt-1">
            Envía pistas, preguntas sobre tallas o saludos navideños sin revelar jamás tu identidad como Amigo Secreto.
        </p>
    </div>

    @if (! $activeDrawExists)
        <div class="card-christmas rounded-3xl p-8 text-center text-sm text-white/75">
            Los mensajes secretos se habilitarán tan pronto se ejecute el sorteo del evento.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Thread 1: Write as Secret Santa to My Assigned Recipient (giver_to_receiver) -->
            <div class="card-christmas rounded-3xl p-6 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-[#D4AF37]/30 pb-3">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-[#D4AF37] font-bold">Tu Misión Secreta</span>
                            <h2 class="text-lg font-bold text-white">
                                Chat con {{ $revealedRecipientName ?? 'tu Amigo Asignado' }}
                            </h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] bg-[#A82032] text-white font-semibold">
                            Apareces como: “Tu Amigo Secreto”
                        </span>
                    </div>

                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        @forelse ($conversation['with_my_recipient'] as $msg)
                            <div class="rounded-2xl p-3.5 text-xs {{ $msg['is_mine'] ? 'bg-[#123D32] border border-[#D4AF37]/40 ml-6' : 'bg-[#101A18] border border-white/15 mr-6' }}">
                                <div class="flex items-center justify-between text-[10px] text-[#D4AF37] font-bold mb-1">
                                    <span>{{ $msg['sender_alias'] }}</span>
                                    <span>{{ \Carbon\Carbon::parse($msg['created_at'])->setTimezone('America/Lima')->format('d/m H:i') }}</span>
                                </div>
                                <p class="text-white/90 leading-relaxed">{{ $msg['message'] }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-white/55 text-center py-6">
                                Aún no has enviado mensajes a la persona que debes regalar. ¡Envíale un saludo misterioso!
                            </p>
                        @endforelse
                    </div>
                </div>

                <form action="{{ route('participant.my-messages.store') }}" method="POST" class="space-y-2.5 pt-3 border-t border-[#D4AF37]/20">
                    @csrf
                    <input type="hidden" name="direction" value="giver_to_receiver">
                    <textarea
                        name="message"
                        rows="2"
                        required
                        placeholder="Escribe como 'Tu Amigo Secreto' (ej. ¡Hola! ¿Qué color prefieres?)..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-xs text-white focus:border-[#D4AF37] focus:outline-none"
                    ></textarea>
                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#A82032] border border-[#D4AF37] text-white font-bold text-xs shadow hover:brightness-110 transition"
                    >
                        🎁 Enviar como “Tu Amigo Secreto”
                    </button>
                </form>
            </div>

            <!-- Thread 2: Chat with the Mystery Person Who Gifts Me (receiver_to_giver) -->
            <div class="card-christmas rounded-3xl p-6 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-[#D4AF37]/30 pb-3">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-[#D4AF37] font-bold">Quien te Regala a Ti</span>
                            <h2 class="text-lg font-bold text-white">Chat con Tu Amigo Secreto Misterioso</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] bg-[#101A18] border border-[#D4AF37]/40 text-[#D4AF37] font-semibold">
                            Identidad Protegida 🔒
                        </span>
                    </div>

                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                        @forelse ($conversation['with_my_secret_santa'] as $msg)
                            <div class="rounded-2xl p-3.5 text-xs {{ $msg['is_mine'] ? 'bg-[#123D32] border border-[#D4AF37]/40 ml-6' : 'bg-[#101A18] border border-[#D4AF37]/40 mr-6' }}">
                                <div class="flex items-center justify-between text-[10px] text-[#D4AF37] font-bold mb-1">
                                    <span>{{ $msg['sender_alias'] }}</span>
                                    <span>{{ \Carbon\Carbon::parse($msg['created_at'])->setTimezone('America/Lima')->format('d/m H:i') }}</span>
                                </div>
                                <p class="text-white/90 leading-relaxed">{{ $msg['message'] }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-white/55 text-center py-6">
                                Todavía no tienes mensajes de la persona que te regalará. ¡Déjale una pista aquí!
                            </p>
                        @endforelse
                    </div>
                </div>

                <form action="{{ route('participant.my-messages.store') }}" method="POST" class="space-y-2.5 pt-3 border-t border-[#D4AF37]/20">
                    @csrf
                    <input type="hidden" name="direction" value="receiver_to_giver">
                    <textarea
                        name="message"
                        rows="2"
                        required
                        placeholder="Escribe a la persona misteriosa que te regalará..."
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-3.5 py-2.5 text-xs text-white focus:border-[#D4AF37] focus:outline-none"
                    ></textarea>
                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-xs shadow hover:bg-[#F3D36B] transition"
                    >
                        ✨ Enviar Mensaje a Quien Me Regala
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
