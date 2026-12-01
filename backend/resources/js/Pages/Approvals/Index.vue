<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Avatar from '@/Components/Avatar.vue';
import Empty from '@/Components/Empty.vue';
import ApprovalChain from '@/Components/ApprovalChain.vue';
import { ago } from '@/lib/fa';
const props = defineProps({ project: Object, inbox: Array, mine: Array, all: Array });
const tab = ref('inbox');
const tabs = [{ key: 'inbox', label: 'منتظر من', icon: 'stamp', count: props.inbox.length }, { key: 'mine', label: 'درخواست‌های من', icon: 'send' }, ...(props.project.can.manage ? [{ key: 'all', label: 'همه‌ی درخواست‌ها', icon: 'layers' }] : [])];
const subjectLink = (a) => a.subject_type === 'report' ? route('reports.show', [props.project.id, a.subject_id]) : a.subject_type === 'location' ? route('locations.show', [props.project.id, a.subject_id]) : a.subject_type === 'module_record' ? route('modules.show', [props.project.id, a.subject_id]) : a.subject_type === 'expense' && route().has('budget.index') ? route('budget.index', props.project.id) : null;
</script>
<template>
    <Head title="تأییدها" />
    <AppLayout title="زنجیره‌ی تأیید">
        <Tabs :tabs="tabs" v-model="tab" class="mb-6" />
        <Empty v-if="!props[tab].length" icon="stamp" :title="tab === 'inbox' ? 'چیزی منتظر تأیید شما نیست' : 'درخواستی نیست'" />
        <div class="space-y-4">
            <div v-for="a in props[tab]" :key="a.id" class="glass p-5" :class="a.urgent ? 'ring-1 ring-rose-400/40' : ''">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <Avatar :user="a.requester" :size="38" />
                    <div class="flex-1"><component :is="subjectLink(a) ? Link : 'span'" :href="subjectLink(a)" class="font-bold hover:text-gold-300">{{ a.title }}</component>
                        <p class="text-xs text-ink-400">{{ a.requester?.name }} · {{ a.requester?.unit }} · {{ a.type }} · {{ ago(a.created_at) }}</p></div>
                    <span v-if="a.urgent" class="chip !border-rose-400/30 !text-rose-300">فوری</span>
                    <button v-if="tab === 'mine' && a.status === 'returned'" class="btn-primary btn-sm" @click="router.post(route('approvals.resubmit', [project.id, a.id]), {}, { preserveScroll: true })">ارسال دوباره</button>
                </div>
                <ApprovalChain :approval="a" :project-id="project.id" :can-act="tab === 'inbox'" />
            </div>
        </div>
    </AppLayout>
</template>
