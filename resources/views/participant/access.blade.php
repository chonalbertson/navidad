@extends('layouts.public')

@section('content')
<style>
    @keyframes screen-buzz {
        0%, 100% { transform: translate3d(0, 0, 0); }
        10% { transform: translate3d(-12px, -3px, 0) rotate(-1deg); }
        20% { transform: translate3d(12px, 3px, 0) rotate(1deg); }
        30% { transform: translate3d(-10px, 2px, 0) rotate(-1deg); }
        40% { transform: translate3d(10px, -2px, 0) rotate(1deg); }
        50% { transform: translate3d(-8px, 2px, 0) rotate(-0.5deg); }
        60% { transform: translate3d(8px, -2px, 0) rotate(0.5deg); }
        75% { transform: translate3d(-4px, 0, 0); }
        90% { transform: translate3d(4px, 0, 0); }
    }
    .animate-screen-buzz {
        animation: screen-buzz 0.55s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
    }
</style>

<div id="access-portal-wrapper" class="max-w-md mx-auto px-4 py-12 sm:py-16 {{ $errors->any() ? 'animate-screen-buzz' : '' }}">
    <div class="card-christmas rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6 text-center {{ $errors->any() ? 'border-2 border-[#A82032]' : '' }}">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-[#A82032] to-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center text-3xl shadow-xl">
            🎁
        </div>

        <div class="space-y-2">
            <span class="text-xs uppercase tracking-[0.2em] text-[#D4AF37] font-bold">Portal Privado del Participante</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Ingresa tu DNI o Código</h1>
            <p class="text-xs sm:text-sm text-white/75 leading-relaxed">
                Escribe tu número de DNI (o código personal) para entrar a tu espacio navideño y descubrir a quién te tocó regalar.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-[#A82032]/35 border border-[#A82032] p-3.5 text-xs text-white text-left space-y-1">
                @foreach ($errors->all() as $error)
                    <p>⚠️ {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('participate.submit') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="secret-code-input" class="block text-xs font-bold uppercase tracking-widest text-[#D4AF37] mb-2">
                    DNI (8 dígitos)
                </label>
                <input
                    id="secret-code-input"
                    type="text"
                    name="code"
                    value="{{ old('code', $prefilledCode ?? '') }}"
                    required
                    autofocus
                    autocomplete="off"
                    inputmode="numeric"
                    maxlength="8"
                    minlength="8"
                    pattern="\d{8}"
                    oninput="this.value = this.value.replace(/\D/g, '').slice(0, 8)"
                    placeholder="Ej. 45957887"
                    class="w-full text-center tracking-[0.22em] uppercase font-mono text-xl sm:text-2xl font-extrabold rounded-2xl bg-[#101A18] border-2 border-[#D4AF37] px-4 py-4 text-[#D4AF37] placeholder-white/25 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]"
                >
            </div>

            <button
                type="submit"
                class="w-full py-4 rounded-2xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border-2 border-[#D4AF37] text-white font-extrabold text-base shadow-xl shadow-[#A82032]/40 hover:scale-[1.02] transition flex items-center justify-center gap-2"
            >
                <span>✨</span>
                <span>ENTRAR A MI PORTAL NAVIDEÑO</span>
            </button>
        </form>

        <a
            href="{{ route('home') }}"
            class="w-full py-2.5 rounded-xl bg-[#101A18]/70 border border-[#D4AF37]/35 text-xs font-bold text-[#D4AF37] hover:border-[#D4AF37] hover:bg-[#101A18] transition flex items-center justify-center gap-2"
        >
            <span>←</span>
            <span>Regresar al inicio</span>
        </a>

        <p class="text-[11px] text-white/55">
            🔒 Tu acceso es estrictamente personal y cifrado. Nadie más en la familia puede ver a quién te tocó regalar.
        </p>
    </div>
</div>

@if ($errors->any())
<script>
    (function () {
        if (navigator.vibrate) {
            navigator.vibrate([140, 60, 140, 60, 180]);
        }
        const input = document.getElementById('secret-code-input');
        if (input) {
            input.focus();
            input.select();
        }
    })();
</script>
@endif
@endsection
