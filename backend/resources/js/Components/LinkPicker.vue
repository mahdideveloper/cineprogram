<script setup>
// Links a report/ticket to locations, scenes, cast and shoot days.
import { ref, watch } from 'vue';
import { get } from '@/lib/http';
import Icon from './Icon.vue';
const props = defineProps({ projectId: Number });
const model = defineModel({ default: () => [] });
const q = ref(''), results = ref([]), open = ref(false);
const icons = { location: 'pin', scene: 'film', cast: 'star', shoot_day: 'calendar' };
let t;
watch(q, (v) => { clearTimeout(t); t = setTimeout(async () => { results.value = await get(route('links.search', props.projectId) + '?q=' + encodeURIComponent(v)); open.value = true; }, 250); });
const pick = (r) => { if (!model.value.some((m) => m.type === r.type && m.id === r.id)) model.value = [...model.value, r]; q.value = ''; open.value = false; };
</script>
<template>
    <div class="relative">
        <div class="flex flex-wrap gap-1.5" v-if="model.length">
            <span v-for="(l, i) in model" :key="l.type + l.id" class="chip"><Icon :name="icons[l.type]" :size="12" />{{ l.label }}
                <button type="button" @click="model = model.filter((_, x) => x !== i)"><Icon name="x" :size="12" /></button></span>
        </div>
        <input v-model="q" @focus="open = true" class="input mt-2" placeholder="پیوند به لوکیشن، سکانس، بازیگر یا روز فیلمبرداری…" />
        <div v-if="open && results.length" class="glass-strong absolute z-20 mt-1 max-h-60 w-full overflow-y-auto p-1">
            <button v-for="r in results" :key="r.type + r.id" type="button" @click="pick(r)" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm hover:bg-white/5"><Icon :name="icons[r.type]" :size="14" />{{ r.label }}</button>
        </div>
    </div>
</template>
