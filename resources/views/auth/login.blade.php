@extends('layouts.public')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="card-christmas rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#A82032] border-2 border-[#D4AF37] flex items-center justify-center text-2xl shadow-lg">
                🔐
            </div>
            <h1 class="text-2xl font-extrabold text-white">Acceso de Administrador</h1>
            <p class="text-xs text-white/70">Ingresa tus credenciales para gestionar la familia y los sorteos.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl bg-[#123D32] border border-[#D4AF37] p-3 text-xs text-white flex items-center gap-2">
                <span>✨</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-[#A82032]/30 border border-[#A82032] p-3 text-xs text-white space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Correo Electrónico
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

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Contraseña
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    placeholder="••••••••"
                >
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-white/80 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-[#D4AF37]/40 bg-[#101A18] text-[#A82032]">
                    <span>Recordar mi sesión</span>
                </label>
                <div class="flex items-center gap-3">
                    <a href="{{ route('password.request') }}" class="text-white/75 hover:text-[#D4AF37] hover:underline">
                        ¿Olvidaste tu contraseña?
                    </a>
                    <a href="{{ route('register') }}" class="text-[#D4AF37] hover:underline font-medium">
                        Crear cuenta
                    </a>
                </div>
            </div>

            <button
                type="submit"
                class="w-full py-3.5 rounded-xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border border-[#D4AF37] text-white font-bold text-sm shadow-lg hover:brightness-110 transition"
            >
                Iniciar Sesión Administrativa
            </button>
        </form>

        <div class="pt-4 border-t border-[#D4AF37]/20 text-center">
            <p class="text-xs text-white/60">¿Eres participante con código <code class="text-[#D4AF37]">FVS-XXXX-XXXX</code>?</p>
            <a href="{{ route('participate') }}" class="mt-2 inline-block text-xs font-bold text-[#D4AF37] hover:underline">
                🎁 Ir al Portal de Participantes →
            </a>
        </div>
    </div>
</div>
@endsection
