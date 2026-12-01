<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import { fa, jdatetime, jdate } from '@/lib/fa';
const props = defineProps({ projects: Array, exports: Array, canWorkspace: Boolean, contract: Object });
const form = useForm({ project_id: null });
const kinds = { tenant: 'کل فضای کاری', project: 'پروژه', contract_end: 'تحویل پایان قرارداد', system_backup: 'پشتیبان سیستم' };
const size = (b) => (b ? fa((b / 1048576).toFixed(1)) + ' مگابایت' : '—');
</script>
<template>
    <Head title="پشتیبان و خروجی" />
    <AppLayout title="پشتیبان‌گیری و خروجی داده">
        <div class="grid gap-6 lg:grid-cols-3">
            <form @submit.prevent="form.post(route('backups.store'), { preserveScroll: true })" class="glass space-y-4 p-6">
                <h3 class="font-bold">تهیه‌ی پشتیبان جدید</h3>
                <p class="text-xs leading-6 text-ink-400">یک فایل ZIP شامل همه‌ی داده‌ها (JSON)، همه‌ی عکس‌ها، ویدیوها و فایل‌ها و یک صفحه‌ی خلاصه. این فایل را می‌توانید نزد خود نگه دارید و در صورت نیاز بازیابی کنید.</p>
                <select v-model="form.project_id" class="input"><option v-if="canWorkspace" :value="null">کل فضای کاری (همه‌ی پروژه‌ها)</option><option v-for="p in projects" :key="p.id" :value="p.id">پروژه: {{ p.title }}</option></select>
                <button class="btn-primary w-full" :disabled="form.processing"><Icon name="db" />شروع پشتیبان‌گیری</button>
                <p v-if="contract.ends" class="rounded-lg bg-white/[.03] p-3 text-xs text-ink-400">داده‌ها تا پایان قرارداد ({{ jdate(contract.ends) }}) نگهداری می‌شود و در پایان، خروجی کامل خودکار برای شما آماده می‌شود.</p>
            </form>
            <div class="glass overflow-x-auto lg:col-span-2">
                <table class="table-cine"><thead><tr><th>نوع</th><th>وضعیت</th><th>حجم</th><th>تاریخ</th><th></th></tr></thead>
                    <tbody><tr v-for="e in exports" :key="e.id"><td>{{ kinds[e.kind] }} <span class="text-ink-400">{{ e.project }}</span></td><td><Status :value="e.status" /></td><td>{{ size(e.size) }}</td><td>{{ jdatetime(e.created_at) }}</td>
                        <td><a v-if="e.url" :href="e.url" class="btn-ghost btn-sm"><Icon name="download" :size="14" />دریافت</a><button v-else-if="['queued','running'].includes(e.status)" class="text-xs text-ink-400" @click="router.reload()">به‌روزرسانی</button></td></tr>
                        <tr v-if="!exports.length"><td colspan="5" class="py-10 text-center text-ink-500">هنوز پشتیبانی تهیه نشده.</td></tr></tbody></table>
            </div>
        </div>
    </AppLayout>
</template>
