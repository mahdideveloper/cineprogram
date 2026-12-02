<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Status from '@/Components/Status.vue';
import Empty from '@/Components/Empty.vue';
import { fa, jshort, time } from '@/lib/fa';

const props = defineProps({ project: Object, days: Array, unscheduled: Array, locations: Array });
// Industry strip colours: INT/DAY white, EXT/DAY yellow, INT/NIGHT blue, EXT/NIGHT green.
const stripColor = (s) => {
    const night = ['night', 'dusk'].includes(s.day_night);
    if (s.int_ext === 'ext') return night ? { bg: '#14532d', fg: '#dcfce7' } : { bg: '#fde68a', fg: '#422006' };
    return night ? { bg: '#1e3a8a', fg: '#dbeafe' } : { bg: '#f8fafc', fg: '#0f172a' };
};
const ie = { int: 'داخلی', ext: 'خارجی', int_ext: 'د/خ' };
const dn = { day: 'روز', night: 'شب', dawn: 'سحر', dusk: 'غروب' };
const pages = (list) => list.reduce((a, s) => a + Number(s.pages || 0), 0);

const drag = ref(null);
const over = ref(null);
const onDrag = (scene) => (drag.value = scene);
const drop = (dayId, index = null) => {
    if (!drag.value) return;
    router.post(route('stripboard.move', props.project.id), { scene_id: drag.value.id, shoot_day_id: dayId, sort: index }, { preserveScroll: true, preserveState: true });
    drag.value = null; over.value = null;
};

const dayModal = ref(false);
const dayForm = useForm({ id: null, date: '', location_id: null, general_call: '07:00', wrap_estimate: '19:00', notes: '' });
const openDay = (d = null) => {
    dayForm.reset(); dayForm.clearErrors();
    if (d) Object.assign(dayForm, { id: d.id, date: d.date, location_id: d.location_id, general_call: d.general_call?.slice(0, 5), wrap_estimate: d.wrap_estimate?.slice(0, 5), notes: d.notes });
    else { const last = props.days.at(-1)?.date; const n = last ? new Date(last) : new Date(); n.setDate(n.getDate() + 1); dayForm.date = n.toISOString().slice(0, 10); }
    dayModal.value = true;
};
const saveDay = () => dayForm.id
    ? dayForm.patch(route('days.update', [props.project.id, dayForm.id]), { preserveScroll: true, onSuccess: () => (dayModal.value = false) })
    : dayForm.post(route('days.store', props.project.id), { preserveScroll: true, onSuccess: () => (dayModal.value = false) });
const removeDay = (d) => confirm(`روز ${fa(d.day_number)} حذف شود؟ سکانس‌هایش به فهرست برنامه‌ریزی‌نشده برمی‌گردند.`) && router.delete(route('days.destroy', [props.project.id, d.id]), { preserveScroll: true });
const totalScheduled = computed(() => props.days.reduce((a, d) => a + d.strips.length, 0));
</script>

<template>
    <Head title="استریپ‌بورد" />
    <AppLayout title="استریپ‌بورد" wide>
        <template #actions><button class="btn-primary" @click="openDay()"><Icon name="plus" :size="16" />روز فیلمبرداری</button></template>

        <div class="mb-5 flex flex-wrap items-center gap-3 text-xs text-ink-400">
            <span class="chip">{{ fa(days.length) }} روز</span><span class="chip">{{ fa(totalScheduled) }} سکانس برنامه‌ریزی‌شده</span><span class="chip">{{ fa(unscheduled.length) }} سکانس در صف</span>
            <span class="mr-auto flex items-center gap-3">
                <span class="flex items-center gap-1"><i class="size-3 rounded-sm bg-[#f8fafc]"></i>داخلی روز</span><span class="flex items-center gap-1"><i class="size-3 rounded-sm bg-[#fde68a]"></i>خارجی روز</span>
                <span class="flex items-center gap-1"><i class="size-3 rounded-sm bg-[#1e3a8a]"></i>داخلی شب</span><span class="flex items-center gap-1"><i class="size-3 rounded-sm bg-[#14532d]"></i>خارجی شب</span>
            </span>
        </div>

        <div class="flex gap-4 overflow-x-auto pb-6">
            <!-- Unscheduled pool -->
            <div class="glass flex w-72 shrink-0 flex-col" :class="over === 'pool' ? 'ring-2 ring-gold-400/50' : ''" @dragover.prevent="over = 'pool'" @dragleave="over = null" @drop="drop(null)">
                <div class="border-b border-white/5 p-4"><p class="font-bold">برنامه‌ریزی‌نشده</p><p class="text-xs text-ink-400">{{ fa(pages(unscheduled).toFixed(1)) }} صفحه — بکشید و روی یک روز رها کنید</p></div>
                <div class="max-h-[68vh] flex-1 space-y-1.5 overflow-y-auto p-3">
                    <div v-for="s in unscheduled" :key="s.id" draggable="true" @dragstart="onDrag(s)" class="strip" :style="{ background: stripColor(s).bg, color: stripColor(s).fg }">
                        <b class="w-8 text-center text-base">{{ fa(s.number) }}</b>
                        <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold">{{ s.heading || s.location }}</span><span class="block truncate text-[10px] opacity-70">{{ ie[s.int_ext] }} · {{ dn[s.day_night] }} · {{ s.cast.join('، ') }}</span></span>
                        <span class="text-[10px] font-bold opacity-80">{{ fa(s.pages) }}</span>
                    </div>
                    <Empty v-if="!unscheduled.length" icon="check" title="همه‌ی سکانس‌ها برنامه‌ریزی شده‌اند" />
                </div>
            </div>

            <!-- Shoot days -->
            <div v-for="d in days" :key="d.id" class="glass flex w-72 shrink-0 flex-col" :class="over === d.id ? 'ring-2 ring-gold-400/50' : ''" @dragover.prevent="over = d.id" @dragleave="over = null" @drop="drop(d.id)">
                <div class="relative overflow-hidden border-b border-white/5 p-4">
                    <div class="pointer-events-none absolute -top-8 -left-8 size-24 rounded-full bg-gold-400/10 blur-2xl"></div>
                    <div class="flex items-center gap-3">
                        <div class="grid size-11 place-items-center rounded-xl bg-gradient-to-br from-gold-400 to-rose-400 text-lg font-black text-ink-950">{{ fa(d.day_number) }}</div>
                        <div class="min-w-0 flex-1"><p class="font-bold">{{ jshort(d.date) }}</p><p class="truncate text-xs text-ink-400">{{ d.location || 'لوکیشن؟' }} · کال {{ time(d.general_call) || '—' }}</p></div>
                        <Status :value="d.status" />
                    </div>
                    <div class="mt-3 flex items-center gap-1 text-[11px] text-ink-400">
                        <span>{{ fa(d.strips.length) }} سکانس · {{ fa(pages(d.strips.map((x) => x.scene)).toFixed(1)) }} صفحه · {{ fa(d.call_times_count) }} آفیش</span>
                        <span class="mr-auto flex gap-0.5">
                            <Link :href="route('callsheet.show', [project.id, d.id])" class="rounded p-1 hover:bg-white/10 hover:text-gold-300" title="کال‌شیت"><Icon name="report" :size="14" /></Link>
                            <Link v-if="route().has('calltimes.index')" :href="route('calltimes.index', project.id) + '?day=' + d.id" class="rounded p-1 hover:bg-white/10 hover:text-gold-300" title="آفیش"><Icon name="clock" :size="14" /></Link>
                            <button class="rounded p-1 hover:bg-white/10" @click="openDay(d)" title="ویرایش"><Icon name="edit" :size="14" /></button>
                            <button class="rounded p-1 hover:bg-white/10 hover:text-rose-300" @click="removeDay(d)" title="حذف"><Icon name="trash" :size="14" /></button>
                        </span>
                    </div>
                </div>
                <div class="max-h-[60vh] min-h-32 flex-1 space-y-1.5 overflow-y-auto p-3">
                    <div v-for="(st, i) in d.strips" :key="st.id" draggable="true" @dragstart="onDrag(st.scene)" @drop.stop="drop(d.id, i)" @dragover.prevent class="strip" :style="{ background: stripColor(st.scene).bg, color: stripColor(st.scene).fg }">
                        <b class="w-8 text-center text-base">{{ fa(st.scene.number) }}</b>
                        <span class="min-w-0 flex-1"><span class="block truncate text-xs font-bold">{{ st.scene.heading || st.scene.location }}</span><span class="block truncate text-[10px] opacity-70">{{ ie[st.scene.int_ext] }} · {{ dn[st.scene.day_night] }} · {{ st.scene.cast.join('، ') }}</span></span>
                        <span class="text-[10px] font-bold opacity-80">{{ fa(st.scene.pages) }}</span>
                    </div>
                    <p v-if="!d.strips.length" class="grid h-24 place-items-center rounded-xl border border-dashed border-white/10 text-xs text-ink-500">سکانس را اینجا رها کنید</p>
                </div>
            </div>

            <button class="grid w-48 shrink-0 place-items-center rounded-2xl border border-dashed border-white/10 text-ink-400 transition hover:border-gold-400/40 hover:text-gold-300" @click="openDay()">
                <span class="text-center"><Icon name="plus" :size="28" class="mx-auto" /><span class="mt-2 block text-sm">روز جدید</span></span>
            </button>
        </div>

        <Modal :show="dayModal" :title="dayForm.id ? 'ویرایش روز فیلمبرداری' : 'روز فیلمبرداری جدید'" @close="dayModal = false">
            <form @submit.prevent="saveDay" class="grid grid-cols-2 gap-3">
                <label class="col-span-2"><span class="label">تاریخ</span><input v-model="dayForm.date" type="date" class="input" dir="ltr" /></label>
                <select v-model="dayForm.location_id" class="input col-span-2"><option :value="null">لوکیشن اصلی روز</option><option v-for="l in locations" :key="l.id" :value="l.id">{{ l.title }}</option></select>
                <label><span class="label">کال عمومی</span><input v-model="dayForm.general_call" type="time" class="input" dir="ltr" /></label>
                <label><span class="label">پایان تقریبی</span><input v-model="dayForm.wrap_estimate" type="time" class="input" dir="ltr" /></label>
                <textarea v-model="dayForm.notes" rows="2" class="input col-span-2" placeholder="یادداشت (پارکینگ، ناهار، نکات ایمنی…)"></textarea>
                <p v-if="dayForm.id" class="col-span-2 text-xs text-ink-400">اگر تاریخ عوض شود، آفیش همه جابه‌جا و دوباره برایشان ارسال می‌شود.</p>
                <p v-if="Object.keys(dayForm.errors).length" class="col-span-2 text-xs text-rose-300">{{ Object.values(dayForm.errors)[0] }}</p>
                <button class="btn-primary col-span-2" :disabled="dayForm.processing">ذخیره</button>
            </form>
        </Modal>
    </AppLayout>
</template>

<style scoped>
.strip { display: flex; align-items: center; gap: .5rem; border-radius: .6rem; padding: .45rem .6rem; cursor: grab; box-shadow: 0 2px 10px rgb(0 0 0 / .35), inset 0 -2px 0 rgb(0 0 0 / .12); transition: transform .15s; }
.strip:hover { transform: translateX(-3px) scale(1.01); }
.strip:active { cursor: grabbing; }
</style>
