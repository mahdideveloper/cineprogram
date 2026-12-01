<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Avatar from './Avatar.vue';
import { ago, fa } from '@/lib/fa';
const props = defineProps({ projectId: Number, type: String, id: Number, comments: Array, members: { type: Array, default: () => [] }, timecode: { type: Number, default: null } });
const emit = defineEmits(['seek']);
const form = useForm({ type: props.type, id: props.id, body: '', timecode_ms: null, mentions: [] });
const showMentions = ref(false);
const submit = () => {
    form.timecode_ms = props.timecode;
    form.mentions = props.members.filter((m) => form.body.includes('@' + m.name)).map((m) => m.member_id);
    form.post(route('comments.store', props.projectId), { preserveScroll: true, onSuccess: () => form.reset('body') });
};
const mention = (m) => { form.body += '@' + m.name + ' '; showMentions.value = false; };
const tc = (ms) => { const s = Math.floor(ms / 1000); return fa(`${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`); };
</script>
<template>
    <div>
        <div class="space-y-4">
            <div v-for="c in comments" :key="c.id" class="flex gap-3">
                <Avatar :user="c.author" :size="32" />
                <div class="flex-1 rounded-2xl rounded-tr-sm bg-white/[.04] px-4 py-2.5">
                    <div class="flex items-center gap-2 text-xs"><b>{{ c.author?.name }}</b><span class="text-ink-500">{{ c.author?.title }}</span><span class="text-ink-500">· {{ ago(c.created_at) }}</span>
                        <button v-if="c.timecode_ms !== null" @click="emit('seek', c.timecode_ms)" class="chip !border-gold-400/30 !text-gold-300">⏱ {{ tc(c.timecode_ms) }}</button></div>
                    <p class="mt-1 whitespace-pre-line text-sm leading-7">{{ c.body }}</p>
                </div>
            </div>
            <p v-if="!comments.length" class="text-sm text-ink-500">هنوز نظری ثبت نشده.</p>
        </div>
        <form @submit.prevent="submit" class="relative mt-4 flex gap-2">
            <div class="relative flex-1">
                <textarea v-model="form.body" rows="2" class="input" :placeholder="timecode !== null ? `نظر روی ثانیه‌ی ${tc(timecode)}… (با @ نام ببرید)` : 'نظر خود را بنویسید… (با @ از کسی نام ببرید)'" @keyup="showMentions = form.body.endsWith('@')"></textarea>
                <div v-if="showMentions && members.length" class="glass-strong absolute bottom-full z-20 mb-1 max-h-48 w-64 overflow-y-auto p-1">
                    <button v-for="m in members" :key="m.member_id" type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-white/5" @click="mention(m)"><Avatar :user="m" :size="22" />{{ m.name }}<span class="text-[10px] text-ink-500">{{ m.title }}</span></button>
                </div>
            </div>
            <button class="btn-primary self-end" :disabled="!form.body || form.processing">ارسال</button>
        </form>
    </div>
</template>
