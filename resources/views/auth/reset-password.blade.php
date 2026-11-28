@extends('layouts.public')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="card-christmas rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#A82032] border-2 border-[#D4AF37] flex items-center justify-center text-2xl shadow-lg">
                🛡️
            </div>
            <h1 class="text-2xl font-extrabold text-white">Nueva Contraseña</h1>
            <p class="text-xs text-white/70">Configura tu nueva contraseña de acceso administrativo.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-[#A82032]/30 border border-[#A82032] p-3 text-xs text-white space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Correo Electrónico
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Nueva Contraseña (Mín. 8 caracteres)
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autofocus
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    placeholder="••••••••"
                >
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Confirmar Nueva Contraseña
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    placeholder="••••••••"
                >
            </div>

            <button
                type="submit"
                class="w-full py-3.5 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-sm shadow-lg hover:bg-[#F3D36B] transition"
            >
                Guardar Nueva Contraseña
            </button>
        </form>
    </div>
</div>
@endsection
