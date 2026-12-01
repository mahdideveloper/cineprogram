<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import { ago, jdatetime } from '@/lib/fa';
const props = defineProps({ project: Object, ticket: Object, assignees: Array });
const reply = useForm({ body: '' });
const send = () => reply.post(route('tickets.reply', [props.project.id, props.ticket.id]), { preserveScroll: true, onSuccess: () => reply.reset() });
const update = (d) => router.patch(route('tickets.update', [props.project.id, props.ticket.id]), d, { preserveScroll: true });
const priorities = { low: 'کم', normal: 'معمولی', high: 'زیاد', urgent: 'فوری' };
const icons = { location: 'pin', scene: 'film', cast: 'star', shoot_day: 'calendar' };
</script>
<template>
    <Head :title="ticket.title" />
    <AppLayout :title="'تیکت: ' + ticket.title">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <div class="glass p-6">
                    <div class="flex items-center gap-3"><Avatar :user="ticket.author" :size="40" /><div class="flex-1"><p class="font-bold">{{ ticket.author?.name }}</p><p class="text-xs text-ink-400">{{ ticket.author?.title }} · {{ jdatetime(ticket.created_at) }}</p></div><Status :value="ticket.status" /></div>
                    <h2 class="mt-4 text-xl font-black">{{ ticket.title }}</h2>
                    <p class="mt-3 whitespace-pre-line leading-8 text-ink-200">{{ ticket.body }}</p>
                    <div v-if="ticket.media.length" class="mt-4 flex flex-wrap gap-2"><a v-for="m in ticket.media" :key="m.id" :href="m.url" target="_blank"><img v-if="m.thumb_url" :src="m.thumb_url" class="size-24 rounded-xl object-cover" /><span v-else class="chip"><Icon name="paperclip" :size="12" />{{ m.name }}</span></a></div>
                    <div v-if="ticket.links.length" class="mt-4 flex flex-wrap gap-2"><span v-for="l in ticket.links" :key="l.type + l.id" class="chip"><Icon :name="icons[l.type]" :size="12" />{{ l.label }}</span></div>
                </div>
                <div v-for="m in ticket.messages" :key="m.id" class="flex gap-3"><Avatar :user="m.author" :size="34" /><div class="glass flex-1 p-4"><p class="text-xs"><b>{{ m.author?.name }}</b> <span class="text-ink-500">· {{ m.author?.title }} · {{ ago(m.created_at) }}</span></p><p class="mt-1 whitespace-pre-line text-sm leading-7">{{ m.body }}</p></div></div>
                <form @submit.prevent="send" class="glass flex gap-2 p-3"><textarea v-model="reply.body" rows="2" class="input" placeholder="پاسخ…"></textarea><button class="btn-primary self-end" :disabled="!reply.body">ارسال</button></form>
            </div>
            <aside class="glass h-fit space-y-4 p-5 text-sm">
                <div><p class="label">مسیر</p><p><span :style="{ color: ticket.unit?.color }">{{ ticket.unit?.title }}</span><span v-if="ticket.target_unit"> ← <span :style="{ color: ticket.target_unit.color }">{{ ticket.target_unit.title }}</span></span></p></div>
                <div><p class="label">وضعیت</p><select class="input" :value="ticket.status" @change="update({ status: $event.target.value })"><option value="open">باز</option><option value="in_progress">در حال انجام</option><option value="resolved">حل‌شده</option><option value="closed">بسته</option></select></div>
                <div><p class="label">اولویت</p><select class="input" :value="ticket.priority" @change="update({ priority: $event.target.value })"><option v-for="(l, k) in priorities" :key="k" :value="k">{{ l }}</option></select></div>
                <div><p class="label">مسئول</p><select class="input" :value="ticket.assignee?.member_id ?? ''" @change="update({ assignee_id: $event.target.value || null })"><option value="">بدون مسئول</option><option v-for="m in assignees" :key="m.member_id" :value="m.member_id">{{ m.name }} — {{ m.title }}</option></select></div>
            </aside>
        </div>
    </AppLayout>
</template>
