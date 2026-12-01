<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import { fa, money, jdate } from '@/lib/fa';
const props = defineProps({ plans: Array, coupons: Array, moduleKeys: Array });
const limitKeys = { projects: 'پروژه', users: 'کاربر', storage_gb: 'فضا (گیگ)', sms_per_month: 'پیامک ماهانه', backups_per_month: 'پشتیبان ماهانه' };
const moduleNames = { gantt: 'گانت', kanban: 'کانبان', stripboard: 'استریپ‌بورد', call_sheet: 'کال‌شیت', call_time: 'آفیش GPS', budget: 'بودجه', mobile: 'اپ موبایل', custom_domain: 'دامنه‌ی اختصاصی', unit_modules: 'ماژول واحدها', backups: 'پشتیبان' };
const editing = ref(null);
const form = useForm({});
const open = (p) => { editing.value = p || {}; form.defaults({ key: p?.key || '', title: p?.title || '', tagline: p?.tagline || '', price_monthly: p?.price_monthly || 0, price_yearly: p?.price_yearly || 0, trial_days: p?.trial_days ?? 14,
    limits: { ...Object.fromEntries(Object.keys(limitKeys).map((k) => [k, null])), ...(p?.limits || {}) }, modules: [...(p?.modules || [])], features: [...(p?.features || [])], is_public: p?.is_public ?? true, is_highlighted: p?.is_highlighted ?? false, sort: p?.sort || 0 }); form.reset(); };
const save = () => form.post(editing.value.id ? route('admin.plans.update', editing.value.id) : route('admin.plans.store'), { onSuccess: () => (editing.value = null) });
const coupon = useForm({ code: '', percent: null, amount: null, max_uses: null, expires_on: '' });
</script>
<template>
    <Head title="پلن‌ها" />
    <AppLayout title="پلن‌ها، قیمت‌ها و کدهای تخفیف">
        <template #actions><button class="btn-primary" @click="open(null)"><Icon name="plus" :size="16" />پلن جدید</button></template>
        <div class="grid gap-4 md:grid-cols-3">
            <div v-for="p in plans" :key="p.id" class="glass p-5" :class="p.is_highlighted ? 'ring-1 ring-gold-400/40' : ''">
                <div class="flex items-center justify-between"><h3 class="text-xl font-black">{{ p.title }}</h3><span class="chip">{{ p.is_public ? 'عمومی' : 'مخفی' }}</span></div>
                <p class="mt-2 text-sm">{{ money(p.price_monthly) }} ماهانه · {{ money(p.price_yearly) }} سالانه</p>
                <p class="mt-2 text-xs text-ink-400"><span v-for="(l, k) in limitKeys" :key="k">{{ l }}: {{ p.limits?.[k] ?? '∞' }} · </span></p>
                <button class="btn-ghost btn-sm mt-4" @click="open(p)">ویرایش قیمت و محدودیت‌ها</button>
            </div>
        </div>
        <h2 class="mt-10 mb-4 text-xl font-black">کدهای تخفیف</h2>
        <form @submit.prevent="coupon.post(route('admin.coupons.store'), { onSuccess: () => coupon.reset() })" class="glass mb-4 grid gap-3 p-4 sm:grid-cols-6">
            <input v-model="coupon.code" dir="ltr" class="input" placeholder="CODE" /><input v-model="coupon.percent" type="number" class="input" placeholder="درصد" /><input v-model="coupon.amount" type="number" class="input" placeholder="یا مبلغ (تومان)" />
            <input v-model="coupon.max_uses" type="number" class="input" placeholder="سقف استفاده" /><input v-model="coupon.expires_on" type="date" class="input" /><button class="btn-primary">ساخت</button>
        </form>
        <div class="glass overflow-x-auto"><table class="table-cine"><tbody><tr v-for="c in coupons" :key="c.id"><td dir="ltr" class="text-start font-mono">{{ c.code }}</td><td>{{ c.percent ? fa(c.percent) + '٪' : money(c.amount) }}</td><td>{{ fa(c.used) }} / {{ c.max_uses ? fa(c.max_uses) : '∞' }}</td><td>{{ c.expires_on ? jdate(c.expires_on) : '—' }}</td>
            <td><button class="btn-ghost btn-sm" @click="router.post(route('admin.coupons.toggle', c.id), {}, { preserveScroll: true })">{{ c.is_active ? 'فعال' : 'غیرفعال' }}</button></td></tr></tbody></table></div>

        <Modal :show="!!editing" :title="editing?.id ? 'ویرایش پلن' : 'پلن جدید'" wide @close="editing = null">
            <form @submit.prevent="save" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-3"><input v-model="form.title" class="input" placeholder="عنوان" /><input v-model="form.key" dir="ltr" class="input" placeholder="key" /><input v-model="form.tagline" class="input" placeholder="توضیح کوتاه" /></div>
                <div class="grid gap-3 sm:grid-cols-3"><label class="text-xs">قیمت ماهانه (تومان)<input v-model.number="form.price_monthly" type="number" class="input mt-1" /></label><label class="text-xs">قیمت سالانه (تومان)<input v-model.number="form.price_yearly" type="number" class="input mt-1" /></label><label class="text-xs">روزهای آزمایشی<input v-model.number="form.trial_days" type="number" class="input mt-1" /></label></div>
                <div class="grid gap-3 sm:grid-cols-5"><label v-for="(l, k) in limitKeys" :key="k" class="text-xs">{{ l }}<input v-model.number="form.limits[k]" type="number" class="input mt-1" placeholder="∞" /></label></div>
                <div class="flex flex-wrap gap-2"><label v-for="m in moduleKeys" :key="m" class="chip cursor-pointer"><input type="checkbox" :value="m" v-model="form.modules" />{{ moduleNames[m] }}</label></div>
                <textarea :value="form.features.join('\n')" @input="form.features = $event.target.value.split('\n').filter(Boolean)" rows="5" class="input" placeholder="ویژگی‌ها (هر خط یکی)"></textarea>
                <div class="flex gap-4 text-sm"><label class="flex items-center gap-2"><input type="checkbox" v-model="form.is_public" />نمایش در سایت</label><label class="flex items-center gap-2"><input type="checkbox" v-model="form.is_highlighted" />پیشنهاد ویژه</label></div>
                <p v-if="Object.keys(form.errors).length" class="text-xs text-rose-300">{{ Object.values(form.errors)[0] }}</p>
                <button class="btn-primary w-full">ذخیره</button>
            </form>
        </Modal>
    </AppLayout>
</template>
