<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import { fa, jdate } from '@/lib/fa';
const props = defineProps({ profile: Object, consents: Array });
const form = useForm({ name: props.profile.name, avatar: null, prefs: { ...props.profile.prefs } });
const types = { location_tracking: 'ردیابی موقعیت در بازه‌ی آفیش', terms: 'شرایط استفاده' };
</script>
<template>
    <Head title="حساب کاربری" />
    <AppLayout title="حساب کاربری">
        <div class="mx-auto max-w-2xl space-y-6">
            <form @submit.prevent="form.post(route('account.update'), { forceFormData: true })" class="glass space-y-4 p-6">
                <div class="flex items-center gap-4"><Avatar :user="profile" :size="72" /><input type="file" accept="image/*" class="text-sm" @change="form.avatar = $event.target.files[0]" /></div>
                <div><label class="label">نام نمایشی</label><input v-model="form.name" class="input" /></div>
                <div><label class="label">موبایل (فقط برای خودتان نمایش داده می‌شود)</label><input :value="fa(profile.phone)" disabled dir="ltr" class="input opacity-60" /></div>
                <div class="rounded-xl bg-white/[.03] p-4"><p class="mb-2 text-sm font-bold">اعلان‌ها</p>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="form.prefs.push" />اعلان روی گوشی (Push)</label>
                    <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" v-model="form.prefs.sms" />پیامک برای موارد مهم</label>
                    <p class="mt-2 text-[11px] text-ink-400">یادآوری‌های آفیش و حضور همیشه ارسال می‌شوند.</p></div>
                <button class="btn-primary" :disabled="form.processing">ذخیره</button>
            </form>
            <div class="glass p-6"><h3 class="mb-3 font-bold">رضایت‌نامه‌ها</h3>
                <p v-if="!consents.length" class="text-sm text-ink-400">هنوز رضایتی ثبت نکرده‌اید. رضایت ردیابی موقعیت از اپ موبایل گرفته می‌شود.</p>
                <div v-for="c in consents" :key="c.type + c.accepted_at" class="flex justify-between border-b border-white/5 py-2 text-sm"><span>{{ types[c.type] || c.type }} (نسخه {{ fa(c.version) }})</span><span :class="c.revoked_at ? 'text-rose-300' : 'text-emerald-300'">{{ c.revoked_at ? 'لغوشده' : 'فعال از ' + jdate(c.accepted_at) }}</span></div></div>
        </div>
    </AppLayout>
</template>
