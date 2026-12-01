<script setup>
import { statusLabel, statusTone } from '@/lib/fa';
defineProps({ value: String, label: String });
const tones = {
    emerald: 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20', rose: 'bg-rose-400/10 text-rose-300 border-rose-400/20',
    amber: 'bg-amber-400/10 text-amber-300 border-amber-400/20', sky: 'bg-sky-400/10 text-sky-300 border-sky-400/20', slate: 'bg-white/5 text-ink-300 border-white/10',
};
</script>
<template>
    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium" :class="tones[statusTone(value)]">
        <span class="size-1.5 rounded-full bg-current"></span>{{ label || statusLabel[value] || value }}
    </span>
</template>
