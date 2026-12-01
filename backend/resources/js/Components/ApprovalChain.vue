<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Avatar from './Avatar.vue';
import Status from './Status.vue';
import Icon from './Icon.vue';
import { jdatetime } from '@/lib/fa';
const props = defineProps({ approval: Object, projectId: Number, canAct: Boolean, compact: Boolean });
const form = useForm({ action: '', reason: '' });
const asking = ref(null);
const act = (action) => {
    if (action !== 'approve' && !form.reason) { asking.value = action; return; }
    form.action = action;
    form.post(route('approvals.act', [props.projectId, props.approval.id]), { preserveScroll: true, onSuccess: () => { form.reset(); asking.value = null; } });
};
const dot = { approved: 'bg-emerald-400 shadow-[0_0_12px] shadow-emerald-400', pending: 'bg-gold-400 animate-pulse shadow-[0_0_12px] shadow-gold-400', rejected: 'bg-rose-400', returned: 'bg-amber-400', waiting: 'bg-ink-600', skipped: 'bg-ink-600 opacity-50' };
</script>
<template>
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <template v-for="(s, i) in approval.steps" :key="s.id">
                <div class="flex items-center gap-2 rounded-full border border-white/10 bg-white/[.03] py-1 pr-1 pl-3" :title="s.reason || ''">
                    <span class="relative"><Avatar :user="s.approver" :size="24" /><span class="absolute -bottom-0.5 -left-0.5 size-2.5 rounded-full ring-2 ring-ink-900" :class="dot[s.status]"></span></span>
                    <span class="text-xs"><span class="text-ink-200">{{ s.approver?.name }}</span><span v-if="!compact" class="text-ink-500"> · {{ s.label }}</span></span>
                </div>
                <Icon v-if="i < approval.steps.length - 1" name="chevron" :size="14" class="text-ink-500" />
            </template>
            <Status :value="approval.status" class="mr-auto" />
        </div>
        <div v-for="s in approval.steps.filter((x) => x.reason)" :key="'r' + s.id" class="mt-2 rounded-lg bg-white/[.03] px-3 py-2 text-xs text-ink-300"><b>{{ s.approver?.name }}:</b> {{ s.reason }} <span class="text-ink-500">({{ jdatetime(s.acted_at) }})</span></div>
        <div v-if="canAct && approval.status === 'pending'" class="mt-3 space-y-2">
            <textarea v-if="asking" v-model="form.reason" rows="2" class="input" :placeholder="asking === 'reject' ? 'دلیل رد…' : 'چه چیزی باید اصلاح شود؟'"></textarea>
            <p v-if="form.errors.action || form.errors.reason" class="text-xs text-rose-300">{{ form.errors.action || form.errors.reason }}</p>
            <div class="flex gap-2">
                <button class="btn-primary btn-sm" @click="act('approve')" :disabled="form.processing"><Icon name="check" :size="14" />تأیید</button>
                <button class="btn-ghost btn-sm" @click="act('return')" :disabled="form.processing">برگشت برای اصلاح</button>
                <button class="btn-danger btn-sm" @click="act('reject')" :disabled="form.processing">رد</button>
            </div>
        </div>
    </div>
</template>
