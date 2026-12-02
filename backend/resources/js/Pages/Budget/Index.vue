<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Stat from '@/Components/Stat.vue';
import Status from '@/Components/Status.vue';
import Avatar from '@/Components/Avatar.vue';
import Empty from '@/Components/Empty.vue';
import FileDrop from '@/Components/FileDrop.vue';
import ApprovalChain from '@/Components/ApprovalChain.vue';
import { fa, money, num, ago } from '@/lib/fa';

const props = defineProps({ project: Object, finance: Boolean, lines: Array, byUnit: Array, totals: Object, expenses: Array, units: Array, lineOptions: Array, myUnits: Array });
const tab = ref(props.finance ? 'overview' : 'expenses');
const tabs = computed(() => [...(props.finance ? [{ key: 'overview', label: 'نمای کلی', icon: 'chart' }, { key: 'lines', label: 'سرفصل‌ها', icon: 'layers', count: props.lines.length }] : []), { key: 'expenses', label: 'هزینه‌ها و تنخواه', icon: 'wallet', count: props.expenses.length }]);
const pct = (a, b) => (b ? Math.min(999, Math.round((a / b) * 100)) : 0);
const filter = ref('all');
const list = computed(() => props.expenses.filter((e) => filter.value === 'all' || e.status === filter.value || e.kind === filter.value));

// Donut of spend per unit
const donut = computed(() => {
    const items = props.byUnit.filter((u) => u.spent > 0), total = items.reduce((a, u) => a + u.spent, 0) || 1;
    let acc = 0; const R = 70, C = 2 * Math.PI * R;
    return items.map((u) => { const len = (u.spent / total) * C; const seg = { ...u, dash: `${len} ${C - len}`, offset: -acc }; acc += len; return seg; });
});

const lineModal = ref(false);
const lineForm = useForm({ id: null, title: '', planned: null, unit_id: null });
const openLine = (l = null) => { lineForm.reset(); if (l) Object.assign(lineForm, { id: l.id, title: l.title, planned: l.planned, unit_id: l.unit_id }); lineModal.value = true; };
const saveLine = () => lineForm.post(lineForm.id ? route('budget.lines.update', [props.project.id, lineForm.id]) : route('budget.lines.store', props.project.id), { preserveScroll: true, onSuccess: () => (lineModal.value = false) });

const expModal = ref(false);
const exp = useForm({ title: '', amount: null, kind: 'invoice', unit_id: props.myUnits[0] ?? null, budget_line_id: null, spent_on: new Date().toISOString().slice(0, 10), urgent: false, files: [] });
const saveExp = () => exp.post(route('expenses.store', props.project.id), { forceFormData: true, preserveScroll: true, onSuccess: () => { expModal.value = false; exp.reset('title', 'amount', 'files', 'urgent'); } });
const pay = (e) => confirm('پرداخت این هزینه ثبت شود؟') && router.post(route('expenses.pay', [props.project.id, e.id]), {}, { preserveScroll: true });
const remove = (e) => confirm('حذف شود؟') && router.delete(route('expenses.destroy', [props.project.id, e.id]), { preserveScroll: true });
const open = ref(null);
</script>

<template>
    <Head title="بودجه و هزینه" />
    <AppLayout title="بودجه و هزینه">
        <template #actions>
            <button v-if="finance && tab === 'lines'" class="btn-ghost" @click="openLine()"><Icon name="plus" :size="14" />سرفصل</button>
            <button class="btn-primary" @click="expModal = true"><Icon name="plus" :size="16" />درخواست هزینه / تنخواه</button>
        </template>
        <Tabs :tabs="tabs" v-model="tab" class="mb-6" />

        <template v-if="tab === 'overview'">
            <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Stat label="بودجه‌ی مصوب" :value="num(totals.planned)" icon="wallet" hint="تومان" />
                <Stat label="هزینه‌شده" :value="num(totals.spent)" icon="chart" :tone="totals.spent > totals.planned ? 'rose' : 'emerald'" :hint="fa(pct(totals.spent, totals.planned)) + '٪ بودجه'" />
                <Stat label="در انتظار تأیید" :value="num(totals.pending)" icon="stamp" tone="violet" hint="تومان" />
                <Stat label="تنخواه مصرف‌شده" :value="num(totals.petty)" icon="box" tone="cyan" hint="تومان" />
            </div>
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="glass grid place-items-center p-6"><div class="relative">
                    <svg viewBox="0 0 200 200" class="size-56 -rotate-90 drop-shadow-[0_0_25px_rgba(255,181,71,.15)]">
                        <circle cx="100" cy="100" r="70" fill="none" stroke="rgba(255,255,255,.05)" stroke-width="26" />
                        <circle v-for="s in donut" :key="s.id" cx="100" cy="100" r="70" fill="none" :stroke="s.color" stroke-width="26" :stroke-dasharray="s.dash" :stroke-dashoffset="s.offset"><title>{{ s.title }}</title></circle>
                    </svg>
                    <p class="absolute inset-0 grid place-content-center text-center"><span class="block text-3xl font-black">{{ fa(pct(totals.spent, totals.planned)) }}٪</span><span class="text-xs text-ink-400">مصرف بودجه</span></p>
                </div></div>
                <div class="glass p-5 lg:col-span-2">
                    <p class="mb-4 font-bold">بودجه و هزینه به تفکیک یونیت</p>
                    <Empty v-if="!byUnit.length" icon="wallet" title="هنوز سرفصل بودجه‌ای تعریف نشده" />
                    <div v-for="u in byUnit" :key="u.id" class="mb-3">
                        <div class="mb-1 flex items-center gap-2 text-sm"><span class="size-2 rounded-full" :style="{ background: u.color }"></span><span class="flex-1">{{ u.title }}</span><span class="text-xs text-ink-400">{{ money(u.spent) }} از {{ money(u.planned) }}</span></div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full transition-all" :style="{ width: Math.min(100, pct(u.spent, u.planned)) + '%', background: pct(u.spent, u.planned) > 100 ? '#ff4f8b' : u.color, boxShadow: `0 0 12px ${u.color}` }"></div></div>
                    </div>
                </div>
            </div>
        </template>

        <div v-else-if="tab === 'lines'" class="glass overflow-hidden">
            <table class="table-cine w-full text-sm">
                <thead><tr><th>سرفصل</th><th>یونیت</th><th>مصوب</th><th>هزینه‌شده</th><th>مانده</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="l in lines" :key="l.id">
                        <td class="font-bold">{{ l.title }}</td><td><span v-if="l.unit" :style="{ color: l.unit.color }">{{ l.unit.title }}</span></td>
                        <td>{{ money(l.planned) }}</td><td>{{ money(l.spent) }}</td><td :class="l.planned - l.spent < 0 ? 'text-rose-300' : 'text-emerald-300'">{{ money(l.planned - l.spent) }}</td>
                        <td class="text-left"><button class="btn-ghost btn-sm" @click="openLine(l)"><Icon name="edit" :size="14" /></button></td>
                    </tr>
                    <tr v-if="!lines.length"><td colspan="6" class="text-center text-ink-500">سرفصلی تعریف نشده</td></tr>
                </tbody>
            </table>
        </div>

        <template v-else>
            <div class="mb-3 flex flex-wrap gap-1.5 text-xs">
                <button v-for="(l, k) in { all: 'همه', pending: 'در انتظار', approved: 'تأییدشده', paid: 'پرداخت‌شده', rejected: 'ردشده', petty_cash: 'تنخواه' }" :key="k" @click="filter = k" class="rounded-full border px-3 py-1" :class="filter === k ? 'border-gold-400/40 bg-gold-400/10 text-gold-200' : 'border-white/10 text-ink-400'">{{ l }}</button>
            </div>
            <Empty v-if="!list.length" icon="wallet" title="هزینه‌ای ثبت نشده" text="هر هزینه یا تنخواه با فاکتور ثبت می‌شود و از زنجیره‌ی تأیید (سرپرست، مدیر تولید، تهیه‌کننده) می‌گذرد." />
            <div class="space-y-3">
                <div v-for="e in list" :key="e.id" class="glass p-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <Avatar :user="e.requester" :size="36" />
                        <div class="min-w-0 flex-1">
                            <p class="font-bold">{{ e.title }} <span v-if="e.kind === 'petty_cash'" class="chip mr-1 !py-0 text-[10px]">تنخواه</span></p>
                            <p class="text-xs text-ink-400">{{ e.requester?.name }} · <span v-if="e.unit" :style="{ color: e.unit.color }">{{ e.unit.title }}</span>{{ e.line ? ' · ' + e.line : '' }} · {{ ago(e.created_at) }}</p>
                        </div>
                        <p class="text-lg font-black text-gold-200">{{ money(e.amount) }}</p>
                        <Status :value="e.status" />
                        <button v-if="finance && e.status === 'approved'" class="btn-primary btn-sm" @click="pay(e)">ثبت پرداخت</button>
                        <button class="btn-ghost btn-sm" @click="open = open === e.id ? null : e.id"><Icon name="stamp" :size="14" /></button>
                        <button v-if="(e.mine && e.status === 'pending') || finance" class="btn-ghost btn-sm hover:!text-rose-300" @click="remove(e)"><Icon name="trash" :size="14" /></button>
                    </div>
                    <div v-if="e.files.length" class="mt-3 flex flex-wrap gap-2"><a v-for="f in e.files" :key="f.id" :href="f.url" target="_blank" class="chip"><Icon name="paperclip" :size="12" />{{ f.name || 'فاکتور' }}</a></div>
                    <div v-if="open === e.id && e.approval" class="mt-4 border-t border-white/5 pt-4"><ApprovalChain :approval="e.approval" :project-id="project.id" /></div>
                </div>
            </div>
        </template>

        <Modal :show="lineModal" :title="lineForm.id ? 'ویرایش سرفصل' : 'سرفصل بودجه'" @close="lineModal = false">
            <form @submit.prevent="saveLine" class="grid gap-3">
                <input v-model="lineForm.title" class="input" placeholder="عنوان (مثلاً: اجاره‌ی تجهیزات نور)" />
                <input v-model.number="lineForm.planned" type="number" class="input" placeholder="مبلغ مصوب (تومان)" />
                <p v-if="lineForm.planned" class="-mt-2 text-xs text-ink-400">{{ money(lineForm.planned) }}</p>
                <select v-model="lineForm.unit_id" class="input"><option :value="null">یونیت</option><option v-for="u in units" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                <div class="flex gap-2"><button class="btn-primary flex-1" :disabled="lineForm.processing">ذخیره</button>
                    <button v-if="lineForm.id" type="button" class="btn-danger" @click="router.delete(route('budget.lines.destroy', [project.id, lineForm.id]), { onSuccess: () => (lineModal = false) })"><Icon name="trash" :size="14" /></button></div>
            </form>
        </Modal>

        <Modal :show="expModal" title="درخواست هزینه" wide @close="expModal = false">
            <form @submit.prevent="saveExp" class="grid gap-3 sm:grid-cols-2">
                <div class="flex gap-2 sm:col-span-2"><button type="button" v-for="(l, k) in { invoice: 'هزینه / فاکتور', petty_cash: 'تنخواه' }" :key="k" @click="exp.kind = k" class="flex-1 rounded-xl border py-2 text-sm" :class="exp.kind === k ? 'border-gold-400/50 bg-gold-400/10 text-gold-200' : 'border-white/10 text-ink-400'">{{ l }}</button></div>
                <input v-model="exp.title" class="input sm:col-span-2" placeholder="شرح (مثلاً: خرید اکسسوار سکانس ۱۲)" />
                <label><input v-model.number="exp.amount" type="number" class="input" placeholder="مبلغ (تومان)" /><span v-if="exp.amount" class="mt-1 block text-xs text-ink-400">{{ money(exp.amount) }}</span></label>
                <input v-model="exp.spent_on" type="date" class="input" dir="ltr" />
                <select v-model="exp.unit_id" class="input"><option :value="null">یونیت</option><option v-for="u in units" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                <select v-model="exp.budget_line_id" class="input"><option :value="null">سرفصل بودجه</option><option v-for="l in lineOptions.filter((l) => !exp.unit_id || !l.unit_id || l.unit_id === exp.unit_id)" :key="l.id" :value="l.id">{{ l.title }}</option></select>
                <div class="sm:col-span-2"><FileDrop v-model="exp.files" accept="image/*,application/pdf" label="فاکتور / رسید" /></div>
                <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" v-model="exp.urgent" />فوری (مستقیم به تأییدکننده‌ی نهایی؛ سرپرست‌ها مطلع می‌شوند)</label>
                <p v-if="Object.keys(exp.errors).length" class="text-xs text-rose-300 sm:col-span-2">{{ Object.values(exp.errors)[0] }}</p>
                <button class="btn-primary sm:col-span-2" :disabled="exp.processing">ارسال به زنجیره‌ی تأیید</button>
            </form>
        </Modal>
    </AppLayout>
</template>
