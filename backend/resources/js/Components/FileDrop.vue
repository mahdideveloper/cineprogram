<script setup>
import { ref } from 'vue';
import Icon from './Icon.vue';
const model = defineModel({ default: () => [] });
defineProps({ accept: String, label: { type: String, default: 'عکس، ویدیو، صدا یا فایل را اینجا رها کنید' } });
const over = ref(false);
const input = ref(null);
const add = (files) => (model.value = [...model.value, ...Array.from(files)]);
const remove = (i) => (model.value = model.value.filter((_, x) => x !== i));
const preview = (f) => (f.type.startsWith('image/') ? URL.createObjectURL(f) : null);
</script>
<template>
    <div>
        <div @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; add($event.dataTransfer.files)" @click="input.click()"
            class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed px-4 py-6 text-center text-sm transition"
            :class="over ? 'border-gold-400 bg-gold-400/5' : 'border-white/10 hover:border-white/20'">
            <Icon name="upload" :size="22" class="text-gold-300" /><span class="text-ink-300">{{ label }}</span>
            <input ref="input" type="file" multiple class="hidden" :accept="accept" @change="add($event.target.files); $event.target.value = ''" />
        </div>
        <div v-if="model.length" class="mt-3 flex flex-wrap gap-2">
            <div v-for="(f, i) in model" :key="i" class="group relative flex items-center gap-2 rounded-xl border border-white/10 bg-white/5 p-1.5 pl-3 text-xs">
                <img v-if="preview(f)" :src="preview(f)" class="size-10 rounded-lg object-cover" />
                <span v-else class="grid size-10 place-items-center rounded-lg bg-white/5"><Icon name="paperclip" :size="16" /></span>
                <span class="max-w-32 truncate">{{ f.name }}</span>
                <button type="button" class="text-ink-400 hover:text-rose-300" @click.stop="remove(i)"><Icon name="x" :size="14" /></button>
            </div>
        </div>
    </div>
</template>
