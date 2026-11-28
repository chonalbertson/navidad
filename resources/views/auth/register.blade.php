@extends('layouts.public')

@section('content')
<div class="max-w-lg mx-auto px-4 py-12">
    <div class="card-christmas rounded-3xl p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#123D32] border-2 border-[#D4AF37] flex items-center justify-center text-2xl shadow-lg">
                🎄
            </div>
            <h1 class="text-2xl font-extrabold text-white">Registrar Nueva Familia</h1>
            <p class="text-xs text-white/70">Crea tu cuenta de administrador y configura el espacio privado de tu familia.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-[#A82032]/30 border border-[#A82032] p-3 text-xs text-white space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="family_name" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Nombre del Grupo Familiar
                </label>
                <input
                    id="family_name"
                    type="text"
                    name="family_name"
                    value="{{ old('family_name', 'Familia Valentín Sulca') }}"
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                >
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                    Tu Nombre Completo (Administrador)
                </label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    placeholder="Ej. Carlos Valentín Sulca"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    >
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                        Celular WhatsApp (Opcional)
                    </label>
                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone') }}"
                        placeholder="999888777"
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-[#D4AF37] mb-1">
                        Confirmar Contraseña
                    </label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        class="w-full rounded-xl bg-[#101A18] border border-[#D4AF37]/40 px-4 py-3 text-sm text-white focus:border-[#D4AF37] focus:outline-none"
                    >
                </div>
            </div>

            <button
                type="submit"
                class="w-full py-3.5 rounded-xl bg-[#D4AF37] text-[#101A18] font-extrabold text-sm shadow-lg hover:bg-[#F3D36B] transition"
            >
                Crear Familia e Ingresar al Panel
            </button>
        </form>
    </div>
</div>
@endsection
