<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import CommentThread from '@/Components/CommentThread.vue';
import Icon from '@/Components/Icon.vue';
import { jdate } from '@/lib/fa';
const props = defineProps({ project: Object, version: Object, comments: Array, members: Array });
const revColors = { white: '#f4f4f5', blue: '#60a5fa', pink: '#f9a8d4', yellow: '#fde047', green: '#86efac', goldenrod: '#daa520', buff: '#f0dc82', salmon: '#fa8072', cherry: '#de3163' };
// Screenplay-ish formatting: sluglines, character cues (short lines followed by dialogue), transitions.
const lines = computed(() => (props.version.content || '').split(/\r?\n/).map((t) => {
    const s = t.trim();
    if (!s) return { t: '', k: 'blank' };
    if (/^([\d۰-۹]+[\.\-)]?\s*)?(داخلی|خارجی|INT\.?|EXT\.?|I\/E)/i.test(s)) return { t: s, k: 'slug' };
    if (/^(کات به|برش به|CUT TO|FADE)/i.test(s)) return { t: s, k: 'trans' };
    if (/^\(.*\)$/.test(s)) return { t: s, k: 'paren' };
    if (s && s.length < 28 && !/[.!؟?،:]$/.test(s) && (s === s.toUpperCase() || !/\s.*\s.*\s/.test(s))) return { t: s, k: 'cue' };
    return { t: s, k: 'action' };
}));
</script>
<template>
    <Head :title="version.label" />
    <AppLayout :title="'فیلمنامه — ' + version.label">
        <template #actions><Link :href="route('scripts.index', project.id)" class="btn-ghost"><Icon name="chevron" :size="14" />بازگشت</Link><button class="btn-ghost" onclick="print()"><Icon name="printer" :size="14" />چاپ</button></template>
        <div class="grid gap-6 lg:grid-cols-3">
            <article class="relative overflow-hidden rounded-2xl bg-[#fbfaf6] px-8 py-10 text-[#1a1a1a] shadow-2xl shadow-black/40 lg:col-span-2 sm:px-16" :style="{ borderTop: `10px solid ${revColors[version.revision_color]}` }">
                <p class="mb-8 text-center text-xs tracking-widest text-neutral-500">{{ version.label }} · {{ jdate(version.created_at) }}</p>
                <p v-if="!version.content" class="text-center text-neutral-500">این نسخه فقط فایل پیوست دارد.</p>
                <template v-for="(l, i) in lines" :key="i">
                    <p v-if="l.k === 'slug'" class="mt-6 mb-2 font-black">{{ l.t }}</p>
                    <p v-else-if="l.k === 'cue'" class="mx-auto mt-4 w-1/2 text-center font-bold">{{ l.t }}</p>
                    <p v-else-if="l.k === 'paren'" class="mx-auto w-1/2 text-center text-sm italic text-neutral-600">{{ l.t }}</p>
                    <p v-else-if="l.k === 'trans'" class="my-3 text-left font-bold">{{ l.t }}</p>
                    <p v-else-if="l.t" class="leading-8" :class="lines[i - 1]?.k === 'cue' || lines[i - 1]?.k === 'paren' ? 'mx-auto w-3/4 text-center' : ''">{{ l.t }}</p>
                    <div v-else class="h-2"></div>
                </template>
            </article>
            <aside class="space-y-4 print:hidden">
                <div v-if="version.change_notes" class="glass p-5"><p class="mb-2 text-xs font-bold text-ink-400">تغییرات این نسخه</p><p class="whitespace-pre-line text-sm leading-7">{{ version.change_notes }}</p></div>
                <div class="glass p-5"><p class="mb-3 text-xs font-bold text-ink-400">یادداشت‌ها و نظرات</p>
                    <CommentThread :comments="comments" :project-id="project.id" type="script_version" :id="version.id" :members="members" /></div>
            </aside>
        </div>
    </AppLayout>
</template>
