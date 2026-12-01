<script setup>
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Empty from '@/Components/Empty.vue';
import Icon from '@/Components/Icon.vue';
import { ago } from '@/lib/fa';
defineProps({ items: Array });
const icon = (t) => (t?.startsWith('call_time') ? 'clock' : t?.startsWith('approval') ? 'stamp' : t?.startsWith('ticket') ? 'ticket' : t?.startsWith('chat') ? 'chat' : t?.startsWith('task') ? 'kanban' : 'bell');
const link = (n) => { const d = n.data || {}; if (!d.project_id) return null;
    if (d.approval_id) return route('approvals.index', d.project_id); if (d.ticket_id) return route('tickets.show', [d.project_id, d.ticket_id]);
    if (d.conversation_id) return route('chat.index', d.project_id) + '?c=' + d.conversation_id; if (d.call_time_id && route().has('calltimes.mine')) return route('calltimes.mine', d.project_id);
    return route('projects.show', d.project_id); };
const open = (n) => { router.post(route('notifications.read'), { id: n.id }, { preserveScroll: true }); const l = link(n); if (l) router.visit(l); };
</script>
<template>
    <Head title="اعلان‌ها" />
    <AppLayout title="اعلان‌ها">
        <template #actions><button class="btn-ghost btn-sm" @click="router.post(route('notifications.read'))">همه خوانده شد</button></template>
        <Empty v-if="!items.length" icon="bell" title="اعلانی ندارید" />
        <div class="mx-auto max-w-3xl space-y-2">
            <button v-for="n in items" :key="n.id" @click="open(n)" class="glass flex w-full items-start gap-3 p-4 text-start transition hover:border-white/15" :class="n.read ? 'opacity-60' : ''">
                <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-gold-400/10 text-gold-300"><Icon :name="icon(n.type)" /></div>
                <div class="flex-1"><p class="text-sm font-medium">{{ n.title }}</p><p v-if="n.body" class="mt-0.5 text-xs text-ink-400">{{ n.body }}</p></div>
                <span class="text-[11px] text-ink-500">{{ ago(n.created_at) }}</span><span v-if="!n.read" class="mt-1 size-2 rounded-full bg-gold-400"></span>
            </button>
        </div>
    </AppLayout>
</template>
