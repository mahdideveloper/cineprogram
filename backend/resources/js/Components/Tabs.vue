<script setup>
import Icon from './Icon.vue';
defineProps({ tabs: Array, modelValue: String });
const emit = defineEmits(['update:modelValue']);
</script>
<template>
    <div class="flex gap-1 overflow-x-auto rounded-2xl border border-white/5 bg-white/[.02] p-1">
        <button v-for="t in tabs" :key="t.key" @click="emit('update:modelValue', t.key)"
            class="flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm transition"
            :class="modelValue === t.key ? 'bg-gradient-to-l from-gold-400/20 to-rose-400/10 text-gold-200 shadow-inner' : 'text-ink-300 hover:bg-white/5 hover:text-ink-100'">
            <Icon v-if="t.icon" :name="t.icon" :size="16" />{{ t.label }}
            <span v-if="t.count" class="rounded-full bg-white/10 px-1.5 text-[10px]">{{ $fa(t.count) }}</span>
        </button>
    </div>
</template>
