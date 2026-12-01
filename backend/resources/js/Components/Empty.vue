<script setup>
import Icon from './Icon.vue';
defineProps({ icon: { type: String, default: 'film' }, title: String, text: String });
</script>
<template>
    <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-white/10 px-6 py-14 text-center">
        <div class="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-gold-400/20 to-rose-400/10 text-gold-300 animate-float"><Icon :name="icon" :size="26" /></div>
        <p class="font-semibold">{{ title }}</p>
        <p v-if="text" class="max-w-sm text-sm text-ink-400">{{ text }}</p>
        <slot />
    </div>
</template>
