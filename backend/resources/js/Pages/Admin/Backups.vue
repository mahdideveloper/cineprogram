<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import { fa, jdatetime } from '@/lib/fa';
defineProps({ exports: Array, tenants: Array });
const run = useForm({ tenant_id: null });
const restore = useForm({ file: null });
const kinds = { tenant: 'فضای کاری', project: 'پروژه', contract_end: 'پایان قرارداد', system_backup: 'کل سیستم' };
const size = (b) => (b ? fa((b / 1048576).toFixed(1)) + ' MB' : '—');
</script>
<template>
    <Head title="پشتیبان سیستم" />
    <AppLayout title="پشتیبان‌گیری و بازیابی (مدیر کل)">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6">
                <form @submit.prevent="run.post(route('admin.backups.run'), { preserveScroll: true })" class="glass space-y-3 p-5">
                    <h3 class="font-bold">پشتیبان‌گیری</h3>
                    <select v-model="run.tenant_id" class="input"><option :value="null">کل سیستم (همه‌ی فضاهای کاری)</option><option v-for="t in tenants" :key="t.id" :value="t.id">{{ t.name }}</option></select>
                    <button class="btn-primary w-full"><Icon name="db" />شروع</button>
                    <p class="text-[11px] text-ink-400">پشتیبان کامل سیستم هر شب ساعت ۳ خودکار گرفته می‌شود.</p>
                </form>
                <form @submit.prevent="confirm('بازیابی، ردیف‌های موجود با همان شناسه را بازنویسی می‌کند. ادامه می‌دهید؟') && restore.post(route('admin.restore'), { forceFormData: true })" class="glass space-y-3 p-5">
                    <h3 class="font-bold">بازیابی از فایل</h3>
                    <input type="file" accept=".zip" class="text-sm" @change="restore.file = $event.target.files[0]" />
                    <p v-if="restore.errors.file" class="text-xs text-rose-300">{{ restore.errors.file }}</p>
                    <button class="btn-danger w-full" :disabled="!restore.file || restore.processing">بازیابی</button>
                </form>
            </div>
            <div class="glass overflow-x-auto lg:col-span-2"><table class="table-cine"><thead><tr><th>نوع</th><th>فضای کاری</th><th>وضعیت</th><th>حجم</th><th>تاریخ</th><th></th></tr></thead>
                <tbody><tr v-for="e in exports" :key="e.id"><td>{{ kinds[e.kind] }}</td><td>{{ e.tenant || '—' }}</td><td><Status :value="e.status" :label="e.error ? 'ناموفق' : undefined" /></td><td>{{ size(e.size) }}</td><td>{{ jdatetime(e.created_at) }}</td>
                    <td><a v-if="e.url" :href="e.url" class="btn-ghost btn-sm"><Icon name="download" :size="14" /></a><button v-else class="text-xs text-ink-400" @click="router.reload()">↻</button></td></tr></tbody></table></div>
        </div>
    </AppLayout>
</template>
