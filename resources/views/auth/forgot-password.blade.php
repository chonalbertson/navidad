@extends('layouts.public')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="card-christmas rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center text-2xl shadow-lg">
                🔑
            </div>
            <h1 class="text-2xl font-extrabold text-white">Recuperar Contraseña</h1>
            <p class="text-xs text-white/70">Ingresa tu correo administrativo para recibir un enlace seguro de restablecimiento.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-[#123D32] border border-[#D4AF37] p-3.5 text-xs text-white space-y-2">
                <p class="font-bold text-[#D4AF37]">✨ {{ session('status') }}</p>
                @if (session('reset_link_preview'))
                    <div class="pt-1 border-t border-white/15">
                        <p class="text-[11px] text-white/80 mb-1">Enlace directo de recuperación:</p>
                        <a href="{{ session('reset_link_preview') }}" class="inline-block px-3 py-1.5 rounded-lg bg-[#D4AF37] text-[#101A18] font-bold hover:bg-[#F3D36B] transition">
                            Restablecer mi contraseña ahora →
                        </a>
                    </div>
                @endif
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-[#A82032]/30 border border-[#A82032] p-3 text-xs text-white space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Correo Electrónico Administrativo
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    placeholder="admin@valentin-sulca.pe"
                >
            </div>

            <button
                type="submit"
                class="w-full py-3.5 rounded-xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition"
            >
                Enviar Enlace de Recuperación
            </button>
        </form>

        <div class="pt-4 border-t border-[#D4AF37]/20 text-center">
            <a href="{{ route('login') }}" class="text-xs font-bold text-[#D4AF37] hover:underline">
                ← Volver al Inicio de Sesión
            </a>
        </div>
    </div>
</div>
@endsection
