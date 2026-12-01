<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Status from '@/Components/Status.vue';
import Modal from '@/Components/Modal.vue';
import { fa, jdate } from '@/lib/fa';
const props = defineProps({ tenants: Array, plans: Array });
const editing = ref(null);
const form = useForm({ status: 'active', contract_starts_at: '', contract_ends_at: '', custom_domain: '', grant_plan_id: null, grant_cycle: 'yearly' });
const edit = (t) => { editing.value = t; Object.assign(form, { status: t.status, contract_starts_at: t.contract_starts_at || '', contract_ends_at: t.contract_ends_at || '', custom_domain: t.custom_domain || '', grant_plan_id: null }); };
const save = () => form.patch(route('admin.tenants.update', editing.value.id), { onSuccess: () => (editing.value = null) });
</script>
<template>
    <Head title="فضاهای کاری" />
    <AppLayout title="فضاهای کاری">
        <div class="glass overflow-x-auto"><table class="table-cine">
            <thead><tr><th>نام</th><th>مالک</th><th>پلن</th><th>پروژه / کاربر</th><th>قرارداد</th><th>وضعیت</th><th></th></tr></thead>
            <tbody><tr v-for="t in tenants" :key="t.id">
                <td class="font-medium">{{ t.name }}<p class="text-[11px] text-ink-500" dir="ltr">{{ t.slug }}.cineprogram.ir</p></td><td>{{ t.owner }}</td>
                <td>{{ t.subscription?.plan?.title || '—' }} <Status v-if="t.subscription" :value="t.subscription.status" /></td>
                <td>{{ fa(t.projects_count) }} / {{ fa(t.users_count) }}</td>
                <td class="text-xs">{{ t.contract_starts_at ? jdate(t.contract_starts_at) : '—' }} تا {{ t.contract_ends_at ? jdate(t.contract_ends_at) : '—' }}</td>
                <td><Status :value="t.status" /></td><td><button class="btn-ghost btn-sm" @click="edit(t)">مدیریت</button></td></tr></tbody></table></div>
        <Modal :show="!!editing" :title="editing?.name" @close="editing = null">
            <form @submit.prevent="save" class="space-y-3">
                <select v-model="form.status" class="input"><option value="active">فعال</option><option value="read_only">فقط‌خواندنی</option><option value="archived">بایگانی</option></select>
                <div class="grid grid-cols-2 gap-3"><label class="text-xs">شروع قرارداد<input v-model="form.contract_starts_at" type="date" class="input mt-1" /></label><label class="text-xs">پایان قرارداد<input v-model="form.contract_ends_at" type="date" class="input mt-1" /></label></div>
                <input v-model="form.custom_domain" dir="ltr" class="input" placeholder="دامنه‌ی اختصاصی (اختیاری)" />
                <div class="grid grid-cols-2 gap-3"><select v-model="form.grant_plan_id" class="input"><option :value="null">فعال‌سازی دستی پلن…</option><option v-for="p in plans" :key="p.id" :value="p.id">{{ p.title }}</option></select>
                    <select v-model="form.grant_cycle" class="input"><option value="monthly">یک ماه</option><option value="yearly">یک سال</option></select></div>
                <button class="btn-primary w-full">ذخیره</button>
            </form>
        </Modal>
    </AppLayout>
</template>
