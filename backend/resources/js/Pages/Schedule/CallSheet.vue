<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Status from '@/Components/Status.vue';
import { fa, jdate, time } from '@/lib/fa';

const props = defineProps({ project: Object, day: Object, cast: Array, crew: Array, producer: String, director: String, pm: String, dpr: Object, canPlan: Boolean });
const ie = { int: 'داخلی', ext: 'خارجی', int_ext: 'د/خ' };
const dn = { day: 'روز', night: 'شب', dawn: 'سحر', dusk: 'غروب' };
const publish = () => confirm('کال‌شیت منتشر شود؟ آفیش همه‌ی افراد با پیامک، اعلان و پیام‌رسان ارسال می‌شود.') && router.post(route('callsheet.publish', [props.project.id, props.day.id]), {}, { preserveScroll: true });

const dprModal = ref(false);
const d = props.dpr || {};
const dpr = useForm({ first_shot_at: d.first_shot_at?.slice(0, 5) || '', wrap_at: d.wrap_at?.slice(0, 5) || '', pages_shot: d.pages_shot || 0, setups: d.setups || 0, scenes_completed: d.scenes_completed || [], scenes_partial: d.scenes_partial || [], delays: d.delays || '', incidents: d.incidents || '', notes: d.notes || '', wrap_day: false });
const saveDpr = () => dpr.transform((x) => ({ ...x, first_shot_at: x.first_shot_at || null, wrap_at: x.wrap_at || null })).post(route('dpr.save', [props.project.id, props.day.id]), { preserveScroll: true, onSuccess: () => (dprModal.value = false) });
</script>

<template>
    <Head :title="'کال‌شیت روز ' + fa(day.day_number)" />
    <AppLayout :title="'کال‌شیت — روز ' + fa(day.day_number)">
        <template #actions>
            <Link :href="route('stripboard.index', project.id)" class="btn-ghost print:hidden"><Icon name="strip" :size="14" />استریپ‌بورد</Link>
            <button class="btn-ghost print:hidden" onclick="print()"><Icon name="printer" :size="14" />چاپ / PDF</button>
            <button v-if="canPlan" class="btn-ghost print:hidden" @click="dprModal = true"><Icon name="report" :size="14" />گزارش روزانه (DPR)</button>
            <button v-if="canPlan" class="btn-primary print:hidden" @click="publish"><Icon name="send" :size="14" />{{ day.published_at ? 'انتشار دوباره' : 'انتشار و ارسال آفیش' }}</button>
        </template>

        <div class="callsheet mx-auto max-w-5xl space-y-5">
            <!-- Header -->
            <div class="glass relative overflow-hidden p-6">
                <div class="pointer-events-none absolute -top-20 -left-20 size-64 rounded-full bg-gold-400/10 blur-3xl"></div>
                <div class="relative grid gap-6 sm:grid-cols-3">
                    <div><p class="text-xs text-ink-400">پروژه</p><p class="text-2xl font-black">{{ project.title }}</p>
                        <p class="mt-3 text-xs text-ink-400">تهیه‌کننده: <b class="text-ink-100">{{ producer || '—' }}</b></p>
                        <p class="text-xs text-ink-400">کارگردان: <b class="text-ink-100">{{ director || '—' }}</b></p>
                        <p class="text-xs text-ink-400">مدیر تولید: <b class="text-ink-100">{{ pm || '—' }}</b></p></div>
                    <div class="text-center">
                        <p class="text-xs text-ink-400">کال عمومی</p>
                        <p class="bg-gradient-to-l from-gold-300 to-rose-300 bg-clip-text text-6xl font-black text-transparent" dir="ltr">{{ time(day.general_call) || '--:--' }}</p>
                        <p class="mt-1 text-xs text-ink-400">پایان تقریبی {{ time(day.wrap_estimate) || '—' }}</p>
                    </div>
                    <div class="sm:text-left">
                        <p class="text-xs text-ink-400">روز</p><p class="text-2xl font-black">{{ fa(day.day_number) }} <span class="text-sm text-ink-400">از {{ fa(day.total_days) }}</span></p>
                        <p class="mt-1 font-bold">{{ jdate(day.date) }}</p>
                        <div class="mt-2"><Status :value="day.status" /></div>
                    </div>
                </div>
                <div v-if="day.location" class="relative mt-5 flex flex-wrap items-center gap-3 rounded-xl border border-white/5 bg-white/[.03] p-3 text-sm">
                    <Icon name="pin" class="text-gold-300" /><b>{{ day.location.title }}</b><span class="text-ink-400">{{ day.location.address }}</span>
                    <a v-if="day.location.lat" :href="`https://www.openstreetmap.org/?mlat=${day.location.lat}&mlon=${day.location.lng}#map=17/${day.location.lat}/${day.location.lng}`" target="_blank" class="mr-auto text-xs text-cyan-300 hover:underline print:hidden">مسیر روی نقشه</a>
                </div>
                <p v-if="day.notes" class="relative mt-3 whitespace-pre-line text-sm text-ink-300">{{ day.notes }}</p>
            </div>

            <!-- Scenes -->
            <div class="glass overflow-hidden">
                <p class="border-b border-white/5 px-5 py-3 font-bold">سکانس‌های امروز</p>
                <table class="table-cine w-full text-sm">
                    <thead><tr><th>سکانس</th><th>عنوان</th><th>د/خ</th><th>زمان</th><th>صفحه</th><th>بازیگران</th><th class="hidden sm:table-cell">آیتم‌ها</th></tr></thead>
                    <tbody>
                        <tr v-for="s in day.scenes" :key="s.id">
                            <td class="font-black text-gold-300">{{ fa(s.number) }}</td><td>{{ s.heading || s.location }}<p v-if="s.synopsis" class="text-[11px] text-ink-400">{{ s.synopsis }}</p></td>
                            <td>{{ ie[s.int_ext] }}</td><td>{{ dn[s.day_night] }}</td><td>{{ fa(s.pages) }}</td><td class="text-xs">{{ s.cast.join('، ') }}</td>
                            <td class="hidden text-[11px] text-ink-400 sm:table-cell">{{ s.elements.map((e) => e.name).join('، ') }}</td>
                        </tr>
                        <tr v-if="!day.scenes.length"><td colspan="7" class="text-center text-ink-500">سکانسی برای این روز در استریپ‌بورد نیست.</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="glass overflow-hidden">
                    <p class="border-b border-white/5 px-5 py-3 font-bold">بازیگران</p>
                    <table class="table-cine w-full text-sm">
                        <thead><tr><th>بازیگر</th><th>نقش</th><th>آفیش</th><th class="print:hidden">وضعیت</th></tr></thead>
                        <tbody>
                            <tr v-for="(c, i) in cast" :key="i"><td class="font-bold">{{ c.name }}</td><td>{{ c.character || '—' }}</td><td dir="ltr" class="text-right font-bold text-gold-200">{{ time(c.call_at) }}</td><td class="print:hidden"><Status :value="c.status" /></td></tr>
                            <tr v-if="!cast.length"><td colspan="4" class="text-center text-ink-500">آفیش بازیگری ثبت نشده</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="glass overflow-hidden">
                    <p class="border-b border-white/5 px-5 py-3 font-bold">عوامل</p>
                    <div class="max-h-[60vh] overflow-y-auto print:max-h-none">
                        <template v-for="g in crew" :key="g.unit">
                            <p class="bg-white/[.03] px-5 py-1.5 text-xs font-bold text-ink-300">{{ g.unit }}</p>
                            <div v-for="(p, i) in g.people" :key="i" class="flex items-center gap-3 border-b border-white/[.03] px-5 py-1.5 text-sm">
                                <span class="flex-1">{{ p.name }} <span class="text-[11px] text-ink-500">· {{ p.title }}</span></span>
                                <span dir="ltr" class="font-bold text-gold-200">{{ time(p.call_at) }}</span><span class="print:hidden"><Status :value="p.status" /></span>
                            </div>
                        </template>
                        <p v-if="!crew.length" class="p-5 text-center text-sm text-ink-500">آفیش عوامل ثبت نشده</p>
                    </div>
                </div>
            </div>

            <div v-if="dpr" class="glass p-5">
                <p class="mb-3 font-bold">گزارش روزانه‌ی تولید (DPR)</p>
                <div class="grid gap-3 text-sm sm:grid-cols-4">
                    <div><p class="text-xs text-ink-400">اولین برداشت</p><p class="font-bold">{{ time(dpr.first_shot_at) || '—' }}</p></div>
                    <div><p class="text-xs text-ink-400">پایان کار</p><p class="font-bold">{{ time(dpr.wrap_at) || '—' }}</p></div>
                    <div><p class="text-xs text-ink-400">صفحات گرفته‌شده</p><p class="font-bold">{{ fa(dpr.pages_shot) }}</p></div>
                    <div><p class="text-xs text-ink-400">ستاپ‌ها</p><p class="font-bold">{{ fa(dpr.setups) }}</p></div>
                </div>
                <p v-if="dpr.delays" class="mt-3 text-sm"><b class="text-amber-300">تأخیرها:</b> {{ dpr.delays }}</p>
                <p v-if="dpr.incidents" class="mt-1 text-sm"><b class="text-rose-300">حوادث:</b> {{ dpr.incidents }}</p>
                <p v-if="dpr.notes" class="mt-1 text-sm text-ink-300">{{ dpr.notes }}</p>
            </div>
        </div>

        <Modal :show="dprModal" title="گزارش روزانه‌ی تولید" wide @close="dprModal = false">
            <form @submit.prevent="saveDpr" class="grid gap-3 sm:grid-cols-4">
                <label><span class="label">اولین برداشت</span><input v-model="dpr.first_shot_at" type="time" class="input" dir="ltr" /></label>
                <label><span class="label">پایان کار</span><input v-model="dpr.wrap_at" type="time" class="input" dir="ltr" /></label>
                <label><span class="label">صفحات</span><input v-model="dpr.pages_shot" type="number" step="0.125" class="input" /></label>
                <label><span class="label">ستاپ‌ها</span><input v-model="dpr.setups" type="number" class="input" /></label>
                <div class="sm:col-span-4"><p class="label">سکانس‌های کامل‌شده</p>
                    <div class="flex flex-wrap gap-2"><label v-for="s in day.scenes" :key="s.id" class="chip cursor-pointer" :class="dpr.scenes_completed.includes(s.id) ? '!border-emerald-400/50 !text-emerald-300' : ''"><input type="checkbox" class="hidden" :value="s.id" v-model="dpr.scenes_completed" />{{ fa(s.number) }}</label></div></div>
                <div class="sm:col-span-4"><p class="label">نیمه‌کاره</p>
                    <div class="flex flex-wrap gap-2"><label v-for="s in day.scenes" :key="s.id" class="chip cursor-pointer" :class="dpr.scenes_partial.includes(s.id) ? '!border-amber-400/50 !text-amber-300' : ''"><input type="checkbox" class="hidden" :value="s.id" v-model="dpr.scenes_partial" />{{ fa(s.number) }}</label></div></div>
                <textarea v-model="dpr.delays" rows="2" class="input sm:col-span-2" placeholder="تأخیرها و دلیلشان"></textarea>
                <textarea v-model="dpr.incidents" rows="2" class="input sm:col-span-2" placeholder="حوادث / آسیب‌ها"></textarea>
                <textarea v-model="dpr.notes" rows="2" class="input sm:col-span-4" placeholder="یادداشت"></textarea>
                <label class="flex items-center gap-2 text-sm sm:col-span-4"><input type="checkbox" v-model="dpr.wrap_day" />روز فیلمبرداری بسته شود (Wrap)</label>
                <button class="btn-primary sm:col-span-4" :disabled="dpr.processing">ثبت گزارش</button>
            </form>
        </Modal>
    </AppLayout>
</template>
