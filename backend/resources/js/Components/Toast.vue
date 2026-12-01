<script setup>
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
const page = usePage();
const msg = ref(null);
let t;
watch(() => page.props.flash, (f) => {
    const m = f?.success || f?.error;
    if (!m) return;
    msg.value = { text: m, error: !!f.error };
    clearTimeout(t);
    t = setTimeout(() => (msg.value = null), 3800);
}, { deep: true, immediate: true });
</script>
<template>
    <Transition enter-from-class="opacity-0 -translate-y-3" leave-to-class="opacity-0 -translate-y-3" enter-active-class="transition duration-300" leave-active-class="transition duration-200">
        <div v-if="msg" class="fixed top-5 left-1/2 z-[70] -translate-x-1/2 rounded-2xl border px-5 py-3 text-sm shadow-2xl backdrop-blur-xl"
            :class="msg.error ? 'border-rose-400/30 bg-rose-950/80 text-rose-100' : 'border-emerald-400/30 bg-emerald-950/80 text-emerald-100'">{{ msg.text }}</div>
    </Transition>
</template>
