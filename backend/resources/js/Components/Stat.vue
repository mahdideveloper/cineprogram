<script setup>
import Icon from './Icon.vue';
defineProps({ label: String, value: [String, Number], icon: String, tone: { type: String, default: 'gold' }, hint: String });
const tones = { gold: 'from-gold-400/25 text-gold-300', rose: 'from-rose-400/25 text-rose-300', violet: 'from-violet-400/25 text-violet-300', cyan: 'from-cyan-400/25 text-cyan-300', emerald: 'from-emerald-400/25 text-emerald-300' };
</script>
<template>
    <div class="glass group relative overflow-hidden p-5 transition hover:-translate-y-0.5">
        <div class="pointer-events-none absolute -top-10 -left-10 size-32 rounded-full bg-gradient-to-br to-transparent opacity-60 blur-2xl transition group-hover:opacity-100" :class="tones[tone]"></div>
        <div class="relative flex items-start justify-between">
            <div>
                <p class="text-xs text-ink-400">{{ label }}</p>
                <p class="mt-2 text-3xl font-black tracking-tight">{{ value }}</p>
                <p v-if="hint" class="mt-1 text-xs text-ink-400">{{ hint }}</p>
            </div>
            <div class="grid size-10 place-items-center rounded-xl bg-white/5" :class="tones[tone]"><Icon :name="icon" /></div>
        </div>
    </div>
</template>
