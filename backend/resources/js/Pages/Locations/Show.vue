<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MapView from '@/Components/MapView.vue';
import Status from '@/Components/Status.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import ApprovalChain from '@/Components/ApprovalChain.vue';
import CommentThread from '@/Components/CommentThread.vue';
import FileDrop from '@/Components/FileDrop.vue';
import { fa, money, jdatetime } from '@/lib/fa';
const props = defineProps({ project: Object, location: Object, comments: Array, reports: Array, members: Array });
const canDecide = props.project.me.some((m) => ['producer', 'director', 'production_manager'].includes(m.access_role));
const setStatus = (s) => router.post(route('locations.update', [props.project.id, props.location.id]), { status: s }, { preserveScroll: true });
const up = useForm({ files: [] });
const permits = { none: 'نامشخص', requested: 'درخواست‌شده', granted: 'صادرشده', denied: 'رد شده' };
</script>
<template>
    <Head :title="location.title" />
    <AppLayout :title="location.title" wide>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <Link v-for="m in location.media" :key="m.id" :href="route('media.view', [project.id, m.id])" class="group overflow-hidden rounded-2xl border border-white/5">
                        <img v-if="m.thumb_url" :src="m.thumb_url" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-105" /><div v-else class="grid aspect-[4/3] place-items-center bg-white/5"><Icon name="play" /></div>
                    </Link>
                </div>
                <form @submit.prevent="up.post(route('locations.update', [project.id, location.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => up.reset() })" class="flex items-end gap-2">
                    <FileDrop v-model="up.files" class="flex-1" label="افزودن عکس از بازدید" /><button v-if="up.files.length" class="btn-primary">آپلود</button>
                </form>
                <div class="glass p-5"><h3 class="mb-4 font-bold">نظرهای کارگردان و تیم</h3><CommentThread :project-id="project.id" type="location" :id="location.id" :comments="comments" :members="members" /></div>
                <div v-if="reports.length" class="glass p-5"><h3 class="mb-3 font-bold">گزارش‌های مرتبط</h3>
                    <Link v-for="r in reports" :key="r.id" :href="route('reports.show', [project.id, r.id])" class="flex items-center gap-3 rounded-xl p-2 hover:bg-white/5"><Avatar :user="r.author" :size="28" /><span class="flex-1 text-sm">{{ r.title }}</span><Status :value="r.status" /></Link></div>
            </div>
            <aside class="space-y-4">
                <div class="glass overflow-hidden"><div class="h-56"><MapView :markers="location.lat ? [{ lat: location.lat, lng: location.lng }] : []" :zoom="15" /></div>
                    <div class="space-y-2 p-4 text-sm">
                        <div class="flex items-center justify-between"><Status :value="location.status" /><span class="text-xs text-ink-400">مجوز: {{ permits[location.permit_status] }}</span></div>
                        <p class="text-ink-300">{{ location.address }}</p>
                        <p v-if="location.rent_cost" class="text-emerald-300">{{ money(location.rent_cost) }}</p>
                        <p class="whitespace-pre-line text-ink-200">{{ location.notes }}</p>
                        <p class="flex items-center gap-2 text-xs text-ink-400"><Avatar :user="location.creator" :size="20" />{{ location.creator?.name }} · {{ jdatetime(location.created_at) }}</p>
                        <a v-if="location.lat" :href="`https://www.openstreetmap.org/directions?to=${location.lat},${location.lng}`" target="_blank" class="btn-ghost btn-sm w-full">مسیریابی</a>
                    </div>
                </div>
                <div v-if="canDecide" class="glass p-4"><p class="label">تصمیم</p><div class="grid grid-cols-3 gap-2"><button class="btn-primary btn-sm" @click="setStatus('approved')">تأیید</button><button class="btn-ghost btn-sm" @click="setStatus('backup')">جایگزین</button><button class="btn-danger btn-sm" @click="setStatus('rejected')">رد</button></div></div>
                <div v-if="location.approval" class="glass p-4"><p class="label">زنجیره‌ی تأیید</p><ApprovalChain :approval="location.approval" :project-id="project.id" :can-act="location.approval.steps.find((s) => s.status === 'pending')?.approver?.user_id === $page.props.auth.user.id" /></div>
                <div v-if="location.scenes.length" class="glass p-4"><p class="label">سکانس‌های این لوکیشن</p><div class="flex flex-wrap gap-1.5"><span v-for="s in location.scenes" :key="s.id" class="chip">{{ fa(s.number) }} · {{ s.heading }}</span></div></div>
            </aside>
        </div>
    </AppLayout>
</template>
