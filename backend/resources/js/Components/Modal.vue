<script setup>
import { watch, onBeforeUnmount } from 'vue';
const props = defineProps({ show: Boolean, title: String, wide: Boolean });
const emit = defineEmits(['close']);
const esc = (e) => e.key === 'Escape' && emit('close');
watch(() => props.show, (v) => (v ? addEventListener('keydown', esc) : removeEventListener('keydown', esc)));
onBeforeUnmount(() => removeEventListener('keydown', esc));
</script>
<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition duration-200" leave-active-class="transition duration-150">
            <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 p-4 backdrop-blur-sm sm:items-center" @click.self="emit('close')">
                <div class="glass-strong max-h-[90vh] w-full overflow-y-auto p-6 shadow-2xl" :class="wide ? 'max-w-3xl' : 'max-w-lg'">
                    <div class="mb-5 flex items-center justify-between">
                        <h3 class="text-lg font-bold">{{ title }}</h3>
                        <button class="rounded-lg p-1.5 text-ink-400 hover:bg-white/5 hover:text-ink-100" @click="emit('close')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12" /></svg></button>
                    </div>
                    <slot />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
