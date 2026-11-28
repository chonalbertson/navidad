<div class="text-center space-y-4">
    @if (! $isRevealed)
        <button
            type="button"
            wire:click="reveal"
            class="px-6 py-4 rounded-2xl bg-[#D4AF37] text-[#101A18] font-extrabold text-base shadow-xl"
        >
            🎁 DESCUBRIR A QUIÉN DEBO REGALAR
        </button>
    @elseif ($recipientData)
        <div class="rounded-3xl bg-[#101A18] border-2 border-[#D4AF37] p-6 space-y-2">
            <p class="text-xs uppercase tracking-widest text-[#D4AF37] font-bold">¡FELICIDADES! Este año tienes una misión especial.</p>
            <p class="text-sm text-white/80">Tu amigo secreto es...</p>
            <h3 class="text-3xl font-extrabold text-white">{{ $recipientData['full_name'] }}</h3>
        </div>
    @endif
</div>
