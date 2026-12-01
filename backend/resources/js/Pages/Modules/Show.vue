<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import CommentThread from '@/Components/CommentThread.vue';
import FileDrop from '@/Components/FileDrop.vue';
import { fa, jdate, jdatetime, num } from '@/lib/fa';
const props = defineProps({ project: Object, record: Object, def: Object, comments: Array, scenes: Array, members: Array });
const form = useForm({ title: props.record.title, status: props.record.status, fields: { ...props.record.data }, files: [] });
const save = () => form.transform(({ fields, ...d }) => ({ ...d, data: fields })).post(route('modules.update', [props.project.id, props.record.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => (form.files = []) });
const video = ref(null), current = ref(null);
const videoFile = props.record.media.find((m) => m.kind === 'video');
const seek = (ms) => { video.value.currentTime = ms / 1000; video.value.play(); };
const statuses = { open: 'باز', in_progress: 'در حال انجام', ready: 'آماده', closed: 'بسته' };
</script>
<template>
    <Head :title="record.title" />
    <AppLayout :title="def.title + ': ' + record.title">
        <Link :href="route('units.show', [project.id, record.unit.id]) + '?tab=m:' + record.module" class="mb-4 inline-flex items-center gap-1 text-sm text-ink-400 hover:text-gold-300"><Icon name="chevron" :size="14" class="rotate-180" />{{ record.unit.title }} / {{ def.title }}</Link>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div v-if="videoFile" class="glass overflow-hidden"><video ref="video" :src="videoFile.url" controls class="w-full" @timeupdate="current = Math.floor(video.currentTime * 1000)"></video></div>
                <div v-if="record.media.filter((m) => m.kind !== 'video').length" class="flex flex-wrap gap-2"><a v-for="m in record.media.filter((m) => m.kind !== 'video')" :key="m.id" :href="m.url" target="_blank"><img v-if="m.thumb_url" :src="m.thumb_url" class="size-28 rounded-xl object-cover" /><span v-else class="chip">{{ m.name }}</span></a></div>
                <div class="glass p-5"><h3 class="mb-4 font-bold">نظرها {{ videoFile ? '(روی تایم‌کد)' : '' }}</h3>
                    <CommentThread :project-id="project.id" type="module_record" :id="record.id" :comments="comments" :members="members" :timecode="videoFile ? current : null" @seek="seek" /></div>
            </div>
            <form @submit.prevent="save" class="glass h-fit space-y-3 p-5">
                <div class="flex items-center gap-2 text-xs text-ink-400"><Avatar :user="record.author" :size="24" />{{ record.author?.name }} · {{ jdatetime(record.created_at) }}</div>
                <input v-model="form.title" class="input" />
                <div v-for="(f, k) in def.fields" :key="k">
                    <label class="label">{{ f.label }}</label>
                    <textarea v-if="f.type === 'textarea'" v-model="form.fields[k]" rows="3" class="input"></textarea>
                    <select v-else-if="f.type === 'select'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="o in f.options" :key="o">{{ o }}</option></select>
                    <select v-else-if="f.type === 'scene'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="s in scenes" :key="s.id" :value="s.id">سکانس {{ fa(s.number) }}</option></select>
                    <select v-else-if="f.type === 'member'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="m in members" :key="m.member_id" :value="m.member_id">{{ m.name }}</option></select>
                    <div v-else-if="f.type === 'rating'" class="flex gap-1 text-2xl" dir="ltr"><button v-for="n in 5" :key="n" type="button" @click="form.fields[k] = n" :class="n <= (form.fields[k] || 0) ? 'text-gold-400' : 'text-ink-600'">★</button></div>
                    <label v-else-if="f.type === 'bool'" class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="form.fields[k]" />بله</label>
                    <input v-else v-model="form.fields[k]" :type="{ number: 'number', date: 'date', time: 'time' }[f.type] || 'text'" class="input" />
                </div>
                <select v-model="form.status" class="input"><option v-for="(l, k) in statuses" :key="k" :value="k">{{ l }}</option></select>
                <FileDrop v-model="form.files" label="افزودن فایل یا ویدیو" />
                <button class="btn-primary w-full" :disabled="form.processing">ذخیره</button>
                <button type="button" class="btn-danger w-full" @click="confirm('حذف شود؟') && router.delete(route('modules.destroy', [project.id, record.id]))">حذف</button>
            </form>
        </div>
    </AppLayout>
</template>
