<div class="rounded-2xl bg-[#101A18] border border-[#D4AF37]/40 p-4 text-xs space-y-2">
    <div class="flex items-center justify-between">
        <span class="font-bold text-[#D4AF37]">
            {{ ($report['feasible'] ?? false) ? '✅ Sorteo Factible' : '⚠️ Conflicto en Reglas' }}
        </span>
        <button type="button" wire:click="refreshSimulation" class="px-2.5 py-1 rounded bg-[#123D32] text-white">
            Simular
        </button>
    </div>
</div>
