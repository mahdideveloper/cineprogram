<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Status from '@/Components/Status.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import { post } from '@/lib/http';
import { fa, num, money, jdate } from '@/lib/fa';
const props = defineProps({ subscription: Object, usage: Object, plans: Array, invoices: Array, contract: Object });
const yearly = ref(props.subscription?.cycle === 'yearly');
const chosen = ref(null), coupon = ref(''), quote = ref(null), err = ref(''), paying = ref(false);
const limits = computed(() => props.subscription?.plan?.limits || {});
const bars = computed(() => [['پروژه‌ها', props.usage.projects, limits.value.projects], ['کاربران', props.usage.users, limits.value.users], ['فضای فایل (مگابایت)', props.usage.storage_mb, (limits.value.storage_gb || 0) * 1024]]);
const choose = async (p) => { chosen.value = p; await refresh(); };
const refresh = async () => { err.value = ''; try { quote.value = await post(route('billing.quote'), { plan_id: chosen.value.id, cycle: yearly.value ? 'yearly' : 'monthly', coupon: coupon.value || null }); } catch (e) { err.value = e.data?.errors?.coupon?.[0] || e.message; } };
const pay = () => { paying.value = true; router.post(route('billing.checkout'), { plan_id: chosen.value.id, cycle: yearly.value ? 'yearly' : 'monthly', coupon: coupon.value || null }, { onFinish: () => (paying.value = false) }); };
const kinds = { new: 'خرید', renew: 'تمدید', upgrade: 'ارتقا', downgrade: 'تغییر به پلن پایین‌تر' };
</script>
<template>
    <Head title="اشتراک و پرداخت" />
    <AppLayout title="اشتراک و پرداخت">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="glass p-6">
                <p class="text-sm text-ink-400">پلن فعلی</p>
                <p class="mt-1 text-3xl font-black">{{ subscription?.plan?.title || 'بدون اشتراک' }}</p>
                <div class="mt-3 flex items-center gap-2" v-if="subscription"><Status :value="subscription.status" /><span class="text-xs text-ink-400">تا {{ jdate(subscription.ends_at) }}</span></div>
                <p v-if="subscription?.status === 'grace'" class="mt-3 rounded-lg bg-amber-400/10 p-2 text-xs text-amber-200">مهلت تمدید تا {{ jdate(subscription.grace_ends_at) }}؛ بعد از آن فضای کاری فقط‌خواندنی می‌شود.</p>
                <p v-if="contract.ends" class="mt-3 text-xs text-ink-400">پایان قرارداد: {{ jdate(contract.ends) }}</p>
            </div>
            <div class="glass space-y-4 p-6 lg:col-span-2">
                <div v-for="b in bars" :key="b[0]">
                    <div class="mb-1 flex justify-between text-xs"><span>{{ b[0] }}</span><span class="text-ink-400">{{ num(b[1]) }} از {{ b[2] ? num(b[2]) : 'نامحدود' }}</span></div>
                    <div class="h-2 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full bg-gradient-to-l from-gold-400 to-rose-400" :style="{ width: Math.min(100, b[2] ? (b[1] / b[2]) * 100 : 3) + '%' }"></div></div>
                </div>
            </div>
        </div>

        <div class="my-8 flex items-center justify-between"><h2 class="text-xl font-black">تمدید یا تغییر پلن</h2>
            <div class="inline-flex rounded-xl border border-white/10 bg-white/5 p-1 text-sm"><button @click="yearly = false" class="rounded-lg px-4 py-1.5" :class="!yearly ? 'bg-gold-400 text-ink-950' : ''">ماهانه</button><button @click="yearly = true" class="rounded-lg px-4 py-1.5" :class="yearly ? 'bg-gold-400 text-ink-950' : ''">سالانه</button></div></div>
        <div class="grid gap-4 md:grid-cols-3">
            <div v-for="p in plans" :key="p.id" class="glass flex flex-col p-6" :class="p.is_highlighted ? 'ring-1 ring-gold-400/40' : ''">
                <h3 class="text-xl font-black">{{ p.title }}</h3><p class="text-xs text-ink-400">{{ p.tagline }}</p>
                <p class="my-4 text-2xl font-black">{{ money(yearly ? p.price_yearly : p.price_monthly) }}</p>
                <ul class="mb-6 flex-1 space-y-1.5 text-sm text-ink-300"><li v-for="f in p.features" :key="f">✓ {{ f }}</li></ul>
                <button class="btn-primary" @click="choose(p)">{{ subscription?.plan?.id === p.id ? 'تمدید' : 'انتخاب' }}</button>
            </div>
        </div>

        <h2 class="mt-10 mb-4 text-xl font-black">صورتحساب‌ها</h2>
        <div class="glass overflow-x-auto"><table class="table-cine"><thead><tr><th>شماره</th><th>نوع</th><th>مبلغ</th><th>وضعیت</th><th>تاریخ</th><th>کد پیگیری</th></tr></thead>
            <tbody><tr v-for="i in invoices" :key="i.id"><td dir="ltr" class="text-start">{{ i.number }}</td><td>{{ kinds[i.kind] }}</td><td>{{ money(i.total) }}</td><td><Status :value="i.status" /></td><td>{{ jdate(i.paid_at || i.created_at) }}</td><td>{{ fa(i.ref || '—') }}</td></tr>
                <tr v-if="!invoices.length"><td colspan="6" class="py-8 text-center text-ink-500">صورتحسابی ندارید.</td></tr></tbody></table></div>

        <Modal :show="!!chosen" :title="'پرداخت پلن ' + (chosen?.title || '')" @close="chosen = null">
            <div v-if="quote" class="space-y-2 text-sm">
                <div class="flex justify-between"><span>مبلغ پلن ({{ yearly ? 'سالانه' : 'ماهانه' }})</span><b>{{ money(quote.subtotal) }}</b></div>
                <div v-if="quote.credit" class="flex justify-between text-emerald-300"><span>اعتبار باقی‌مانده‌ی پلن فعلی</span><b>− {{ money(quote.credit) }}</b></div>
                <div v-if="quote.discount" class="flex justify-between text-emerald-300"><span>تخفیف</span><b>− {{ money(quote.discount) }}</b></div>
                <div class="flex justify-between border-t border-white/10 pt-2 text-lg"><span>قابل پرداخت</span><b class="text-gold-300">{{ money(quote.total) }}</b></div>
            </div>
            <div class="mt-4 flex gap-2"><input v-model="coupon" class="input" placeholder="کد تخفیف" /><button class="btn-ghost" @click="refresh">اعمال</button></div>
            <p v-if="err" class="mt-2 text-xs text-rose-300">{{ err }}</p>
            <button class="btn-primary mt-4 w-full !py-3" :disabled="paying" @click="pay"><Icon name="wallet" />پرداخت امن با زیبال</button>
        </Modal>
    </AppLayout>
</template>
