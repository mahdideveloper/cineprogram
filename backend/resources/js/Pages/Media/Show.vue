<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import CommentThread from '@/Components/CommentThread.vue';
import MapView from '@/Components/MapView.vue';
import { jdatetime, fa } from '@/lib/fa';
const props = defineProps({ project: Object, media: Object, comments: Array, members: Array });
const video = ref(null), current = ref(null);
const tick = () => (current.value = video.value ? Math.floor(video.value.currentTime * 1000) : null);
const seek = (ms) => { if (video.value) { video.value.currentTime = ms / 1000; video.value.play(); } };
const size = (b) => fa((b / 1048576).toFixed(1)) + ' مگابایت';
</script>
<template>
    <Head :title="media.name" />
    <AppLayout :title="media.caption || media.name">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="glass overflow-hidden">
                    <img v-if="media.kind === 'image'" :src="media.url" class="w-full" />
                    <video v-else-if="media.kind === 'video'" ref="video" :src="media.url" controls class="w-full" @timeupdate="tick" @pause="tick"></video>
                    <audio v-else-if="media.kind === 'audio'" :src="media.url" controls class="w-full p-6"></audio>
                    <div v-else class="grid place-items-center p-16"><a :href="media.url" class="btn-primary" target="_blank"><Icon name="download" />دریافت فایل</a></div>
                </div>
                <div class="glass mt-6 p-5"><h3 class="mb-4 font-bold">{{ media.kind === 'video' ? 'نظرها روی تایم‌کد ویدیو' : 'نظرها' }}</h3>
                    <CommentThread :project-id="project.id" type="media" :id="media.id" :comments="comments" :members="members" :timecode="media.kind === 'video' ? current : null" @seek="seek" /></div>
            </div>
            <aside class="glass h-fit space-y-3 p-5 text-sm">
                <div class="flex items-center gap-2"><Avatar :user="media.uploader" :size="30" /><div><p>{{ media.uploader?.name }}</p><p class="text-[11px] text-ink-400">{{ jdatetime(media.created_at) }}</p></div></div>
                <p class="text-ink-400">{{ media.name }} · {{ size(media.size) }}</p>
                <a :href="media.url" class="btn-ghost w-full" target="_blank"><Icon name="download" :size="16" />دانلود</a>
                <div v-if="media.meta?.lat" class="h-48 overflow-hidden rounded-xl"><MapView :markers="[{ lat: media.meta.lat, lng: media.meta.lng }]" :zoom="15" /></div>
                <button class="btn-danger w-full" @click="confirm('فایل حذف شود؟') && router.delete(route('media.destroy', [project.id, media.id]))"><Icon name="trash" :size="16" />حذف</button>
            </aside>
        </div>
    </AppLayout>
</template>
