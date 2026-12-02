<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Status from '@/Components/Status.vue';
import Avatar from '@/Components/Avatar.vue';
import Empty from '@/Components/Empty.vue';
import { fa, jshort } from '@/lib/fa';

const props = defineProps({ project: Object, phases: Array, tasks: Array, shootDays: Array, sprints: Array, backlog: Array, units: Array, members: Array, project_dates: Object });
const tab = ref('gantt');
const tabs = [{ key: 'gantt', label: 'گانت کلی', icon: 'gantt' }, { key: 'scrum', label: 'اسپرینت‌های پیش‌تولید', icon: 'zap', count: props.sprints.length }];

// ---------- Gantt geometry ----------
const DAY = 86400000;
const zoom = ref(26); // px per day
const toD = (s) => new Date(s + 'T00:00:00');
const range = computed(() => {
    const dates = [...props.tasks.flatMap((t) => [t.starts_on, t.due_on]), ...props.phases.flatMap((p) => [p.starts_on, p.ends_on]), ...props.shootDays.map((d) => d.date), props.project_dates.starts_on, props.project_dates.ends_on].filter(Boolean).map(toD);
    const today = new Date(); today.setHours(0, 0, 0, 0);
    const min = new Date(Math.min(today, ...dates) - 3 * DAY), max = new Date(Math.max(+today + 30 * DAY, ...dates) + 7 * DAY);
    return { min, days: Math.round((max - min) / DAY) };
});
const x = (s) => Math.round((toD(s) - range.value.min) / DAY) * zoom.value;
const width = computed(() => range.value.days * zoom.value);
const todayX = computed(() => Math.round((new Date().setHours(0, 0, 0, 0) - range.value.min) / DAY) * zoom.value);
const months = computed(() => {
    const out = []; const f = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { month: 'long', year: 'numeric' }); const fd = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { day: 'numeric' });
    let last = '';
    for (let i = 0; i < range.value.days; i++) {
        const d = new Date(+range.value.min + i * DAY), m = f.format(d);
        if (m !== last) { out.push({ x: i * zoom.value, label: m }); last = m; }
    }
    return { months: out, day: (i) => fd.format(new Date(+range.value.min + i * DAY)) };
});
const ROW = 40;
const rows = computed(() => {
    const out = [];
    const byPhase = (pid) => props.tasks.filter((t) => t.phase_id === pid);
    props.phases.forEach((p) => {
        out.push({ type: 'phase', phase: p });
        byPhase(p.id).forEach((t) => out.push({ type: 'task', task: t }));
    });
    const loose = props.tasks.filter((t) => !props.phases.some((p) => p.id === t.phase_id));
    if (loose.length) { out.push({ type: 'phase', phase: { id: 0, title: 'سایر' } }); loose.forEach((t) => out.push({ type: 'task', task: t })); }
    return out.map((r, i) => ({ ...r, y: i * ROW }));
});
const rowOf = computed(() => Object.fromEntries(rows.value.filter((r) => r.type === 'task').map((r) => [r.task.id, r])));
const links = computed(() => props.tasks.flatMap((t) => t.depends_on.map((d) => {
    const a = rowOf.value[d], b = rowOf.value[t.id];
    if (!a || !b) return null;
    const x1 = x(a.task.due_on) + zoom.value, y1 = a.y + ROW / 2, x2 = x(b.task.starts_on), y2 = b.y + ROW / 2;
    const crit = a.task.critical && b.task.critical;
    return { d: `M${x1} ${y1} C ${x1 + 24} ${y1}, ${x2 - 24} ${y2}, ${x2} ${y2}`, crit, key: d + '-' + t.id };
}).filter(Boolean)));
const timeline = ref(null);
onMounted(() => timeline.value && (timeline.value.scrollLeft = Math.max(0, todayX.value - 240)));
const criticalCount = computed(() => props.tasks.filter((t) => t.critical).length);

// Drag to move / resize
const dragging = ref(null);
const startDrag = (e, t, resize = false) => {
    dragging.value = { t, resize, x0: e.clientX, delta: 0 };
    const move = (ev) => { dragging.value.delta = Math.round((ev.clientX - dragging.value.x0) / zoom.value) * (document.dir === 'rtl' ? 1 : 1); };
    const up = () => {
        removeEventListener('pointermove', move); removeEventListener('pointerup', up);
        const { delta } = dragging.value; dragging.value = null;
        if (delta) router.post(route('schedule.tasks.shift', [props.project.id, t.id]), { days: delta, resize, cascade: true }, { preserveScroll: true, preserveState: true });
    };
    addEventListener('pointermove', move); addEventListener('pointerup', up);
};
const offset = (t) => (dragging.value?.t.id === t.id ? dragging.value.delta * zoom.value : 0);

// Task modal
const modal = ref(false);
const form = useForm({ id: null, title: '', phase_id: null, unit_id: null, assignee_id: null, starts_on: '', due_on: '', pct: 0, is_milestone: false, depends_on: [], on_gantt: true });
const open = (t = null, phaseId = null) => {
    form.reset(); form.clearErrors();
    const today = new Date().toISOString().slice(0, 10);
    if (t) Object.assign(form, { id: t.id, title: t.title, phase_id: t.phase_id, unit_id: t.unit_id, assignee_id: t.assignee_id, starts_on: t.starts_on, due_on: t.due_on, pct: t.progress, is_milestone: t.is_milestone, depends_on: [...t.depends_on] });
    else Object.assign(form, { phase_id: phaseId, starts_on: today, due_on: today });
    modal.value = true;
};
const save = () => form.transform(({ pct, ...d }) => ({ ...d, progress: pct })).post(form.id ? route('schedule.tasks.update', [props.project.id, form.id]) : route('schedule.tasks.store', props.project.id), { preserveScroll: true, onSuccess: () => (modal.value = false) });
const remove = () => confirm('این کار حذف شود؟') && router.delete(route('schedule.tasks.destroy', [props.project.id, form.id]), { preserveScroll: true, onSuccess: () => (modal.value = false) });

// ---------- Scrum ----------
const sprintModal = ref(false);
const sprintForm = useForm({ id: null, title: '', goal: '', starts_on: '', ends_on: '', status: 'planned' });
const openSprint = (s = null) => {
    sprintForm.reset();
    if (s) Object.assign(sprintForm, s);
    else { const d = new Date(); sprintForm.starts_on = d.toISOString().slice(0, 10); d.setDate(d.getDate() + 13); sprintForm.ends_on = d.toISOString().slice(0, 10); sprintForm.title = 'اسپرینت ' + fa(props.sprints.length + 1); }
    sprintModal.value = true;
};
const saveSprint = () => sprintForm.post(sprintForm.id ? route('sprints.update', [props.project.id, sprintForm.id]) : route('sprints.store', props.project.id), { preserveScroll: true, onSuccess: () => (sprintModal.value = false) });
const quick = useForm({ title: '', points: 3, sprint_id: null, unit_id: null, on_gantt: false });
const addToSprint = (s) => { quick.sprint_id = s.id; quick.post(route('schedule.tasks.store', props.project.id), { preserveScroll: true, onSuccess: () => quick.reset('title') }); };
const setTask = (t, data) => router.post(route('schedule.tasks.update', [props.project.id, t.id]), data, { preserveScroll: true, preserveState: true });
const chart = (s) => {
    const W = 320, H = 120, b = s.burndown, max = Math.max(1, ...b.map((p) => p.ideal), ...b.map((p) => p.actual ?? 0));
    const px = (i) => (b.length > 1 ? (i / (b.length - 1)) * W : 0), py = (v) => H - (v / max) * H;
    const ideal = b.map((p, i) => `${i ? 'L' : 'M'}${px(i)} ${py(p.ideal)}`).join(' ');
    const act = b.filter((p) => p.actual !== null);
    const actual = act.map((p, i) => `${i ? 'L' : 'M'}${px(i)} ${py(p.actual)}`).join(' ');
    return { W, H, ideal, actual, area: act.length ? actual + ` L${px(act.length - 1)} ${H} L0 ${H} Z` : '' };
};
</script>

<template>
    <Head title="برنامه‌ریزی و گانت" />
    <AppLayout title="برنامه‌ریزی و گانت" wide>
        <template #actions>
            <button v-if="tab === 'gantt'" class="btn-primary" @click="open()"><Icon name="plus" :size="16" />کار / نقطه‌ی عطف</button>
            <button v-else class="btn-primary" @click="openSprint()"><Icon name="plus" :size="16" />اسپرینت جدید</button>
        </template>
        <Tabs :tabs="tabs" v-model="tab" class="mb-5" />

        <template v-if="tab === 'gantt'">
            <div class="mb-3 flex flex-wrap items-center gap-3 text-xs text-ink-400">
                <span class="chip">{{ fa(tasks.length) }} کار</span>
                <span class="chip !border-rose-400/30 !text-rose-300"><span class="size-2 rounded-full bg-rose-400"></span>{{ fa(criticalCount) }} کار روی مسیر بحرانی</span>
                <span class="flex items-center gap-1"><i class="h-3 w-1 rounded bg-cyan-300"></i>روز فیلمبرداری</span>
                <span>نوار را بکشید تا جابه‌جا شود (وابسته‌ها هم جلو می‌روند)؛ لبه‌ی انتهای نوار برای تغییر مدت.</span>
                <span class="mr-auto flex items-center gap-2">بزرگ‌نمایی<input type="range" min="8" max="60" v-model.number="zoom" class="accent-amber-400" /></span>
            </div>
            <div class="glass flex overflow-hidden">
                <!-- Names column -->
                <div class="w-64 shrink-0 border-l border-white/5">
                    <div class="h-14 border-b border-white/5"></div>
                    <div v-for="r in rows" :key="r.type + (r.task?.id ?? r.phase.id)" class="flex items-center gap-2 border-b border-white/[.03] px-3 text-sm" :style="{ height: ROW + 'px' }">
                        <template v-if="r.type === 'phase'"><b class="flex-1 text-gold-200">{{ r.phase.title }}</b><button class="text-ink-500 hover:text-gold-300" @click="open(null, r.phase.id || null)"><Icon name="plus" :size="14" /></button></template>
                        <button v-else class="flex min-w-0 flex-1 items-center gap-2 text-right hover:text-gold-200" @click="open(r.task)">
                            <span class="size-2 shrink-0 rounded-full" :style="{ background: r.task.unit?.color || '#64748b' }"></span>
                            <span class="truncate" :class="r.task.done ? 'text-ink-500 line-through' : ''">{{ r.task.title }}</span>
                        </button>
                    </div>
                    <Empty v-if="!tasks.length" icon="gantt" title="گانت خالی است" text="کارها و نقاط عطف هر فاز را اضافه کنید و وابستگی‌ها را مشخص کنید؛ مسیر بحرانی خودکار محاسبه می‌شود." />
                </div>
                <!-- Timeline -->
                <div ref="timeline" class="flex-1 overflow-x-auto" dir="ltr">
                    <div class="relative" :style="{ width: width + 'px', height: 56 + rows.length * ROW + 'px' }">
                        <div class="sticky top-0 h-14 border-b border-white/5 bg-ink-950/40">
                            <span v-for="m in months.months" :key="m.x" class="absolute top-1 border-l border-white/10 pl-2 text-[11px] font-bold text-ink-300" :style="{ left: m.x + 'px' }" dir="rtl">{{ m.label }}</span>
                            <template v-if="zoom >= 18"><span v-for="i in range.days" :key="i" class="absolute bottom-1 text-center text-[9px] text-ink-500" :style="{ left: (i - 1) * zoom + 'px', width: zoom + 'px' }">{{ months.day(i - 1) }}</span></template>
                        </div>
                        <div class="absolute inset-x-0 top-14 bottom-0">
                            <!-- grid -->
                            <div class="absolute inset-0" :style="{ backgroundImage: `repeating-linear-gradient(90deg, rgba(255,255,255,.03) 0 1px, transparent 1px ${zoom * 7}px)` }"></div>
                            <div v-for="r in rows.filter((r) => r.type === 'phase')" :key="'p' + r.phase.id" class="absolute inset-x-0 bg-white/[.02]" :style="{ top: r.y + 'px', height: ROW + 'px' }">
                                <div v-if="r.phase.starts_on && r.phase.ends_on" class="absolute top-3 h-3 rounded-full bg-gradient-to-r from-gold-400/50 to-rose-400/40" :style="{ left: x(r.phase.starts_on) + 'px', width: x(r.phase.ends_on) - x(r.phase.starts_on) + zoom + 'px' }"></div>
                            </div>
                            <div v-for="d in shootDays" :key="'sd' + d.id" class="absolute top-0 bottom-0 w-[3px] bg-cyan-300/30" :style="{ left: x(d.date) + zoom / 2 + 'px' }" :title="'روز فیلمبرداری ' + fa(d.day_number)"></div>
                            <div class="absolute top-0 bottom-0 w-0.5 bg-rose-400 shadow-[0_0_12px_#ff4f8b]" :style="{ left: todayX + 'px' }"><span class="absolute -top-0 left-1 rounded bg-rose-400 px-1 text-[9px] font-bold text-ink-950">امروز</span></div>
                            <svg class="pointer-events-none absolute inset-0" :width="width" :height="rows.length * ROW">
                                <defs><marker id="arr" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="6" markerHeight="6" orient="auto"><path d="M0 0 8 4 0 8z" fill="#8b8ba7" /></marker><marker id="arrc" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="6" markerHeight="6" orient="auto"><path d="M0 0 8 4 0 8z" fill="#ff4f8b" /></marker></defs>
                                <path v-for="l in links" :key="l.key" :d="l.d" fill="none" :stroke="l.crit ? '#ff4f8b' : '#8b8ba7'" :stroke-width="l.crit ? 2 : 1.2" :stroke-dasharray="l.crit ? '' : '4 3'" :marker-end="l.crit ? 'url(#arrc)' : 'url(#arr)'" />
                            </svg>
                            <template v-for="r in rows.filter((r) => r.type === 'task')" :key="'t' + r.task.id">
                                <div v-if="r.task.is_milestone" class="absolute grid size-5 rotate-45 cursor-grab place-items-center border-2 border-ink-950 bg-gold-400 shadow-[0_0_14px_#ffb547]" :style="{ left: x(r.task.starts_on) + zoom / 2 - 10 + offset(r.task) + 'px', top: r.y + 10 + 'px' }" @pointerdown.prevent="startDrag($event, r.task)" @dblclick="open(r.task)" :title="r.task.title"></div>
                                <div v-else class="bar group absolute flex cursor-grab items-center overflow-hidden rounded-lg text-[11px] font-bold text-ink-950" @pointerdown.prevent="startDrag($event, r.task)" @dblclick="open(r.task)"
                                    :class="r.task.critical ? 'ring-2 ring-rose-400 shadow-[0_0_18px_rgba(255,79,139,.45)]' : ''"
                                    :style="{ left: x(r.task.starts_on) + (dragging?.t.id === r.task.id && !dragging.resize ? offset(r.task) : 0) + 'px', top: r.y + 8 + 'px', height: ROW - 16 + 'px', width: x(r.task.due_on) - x(r.task.starts_on) + zoom + (dragging?.t.id === r.task.id && dragging.resize ? offset(r.task) : 0) + 'px', background: (r.task.unit?.color || '#8b8ba7') + '55' }" :title="r.task.title">
                                    <div class="absolute inset-y-0 left-0" :style="{ width: r.task.progress + '%', background: r.task.unit?.color || '#ffb547' }"></div>
                                    <span class="relative truncate px-2 text-white drop-shadow" dir="rtl">{{ r.task.title }} · {{ fa(r.task.progress) }}٪</span>
                                    <span class="absolute inset-y-0 right-0 w-2 cursor-ew-resize bg-white/0 group-hover:bg-white/30" @pointerdown.stop.prevent="startDrag($event, r.task, true)"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-4">
                <div v-for="p in phases" :key="p.id" class="glass p-4">
                    <p class="mb-2 text-sm font-bold">{{ p.title }}</p>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="date" :value="p.starts_on" class="input !py-1.5 text-xs" dir="ltr" @change="(e) => router.post(route('schedule.phases.update', [project.id, p.id]), { starts_on: e.target.value, ends_on: p.ends_on }, { preserveScroll: true })" />
                        <input type="date" :value="p.ends_on" class="input !py-1.5 text-xs" dir="ltr" @change="(e) => router.post(route('schedule.phases.update', [project.id, p.id]), { starts_on: p.starts_on, ends_on: e.target.value }, { preserveScroll: true })" />
                    </div>
                </div>
            </div>
        </template>

        <!-- Scrum -->
        <template v-else>
            <Empty v-if="!sprints.length" icon="zap" title="اسپرینتی تعریف نشده" text="در پیش‌تولید کارها را در اسپرینت‌های دوهفته‌ای بچینید و نمودار برن‌داون را دنبال کنید." />
            <div class="grid gap-5 xl:grid-cols-2">
                <div v-for="s in sprints" :key="s.id" class="glass p-5" :class="s.status === 'active' ? 'ring-1 ring-gold-400/40' : ''">
                    <div class="mb-4 flex items-start gap-3">
                        <div class="flex-1"><p class="text-lg font-black">{{ s.title }}</p><p class="text-xs text-ink-400">{{ jshort(s.starts_on) }} تا {{ jshort(s.ends_on) }} · {{ s.goal }}</p></div>
                        <Status :value="s.status" />
                        <button class="btn-ghost btn-sm" @click="openSprint(s)"><Icon name="edit" :size="14" /></button>
                    </div>
                    <svg :viewBox="`-4 -4 ${chart(s).W + 8} ${chart(s).H + 8}`" class="mb-4 h-32 w-full" preserveAspectRatio="none">
                        <defs><linearGradient :id="'g' + s.id" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#ffb547" stop-opacity=".35" /><stop offset="1" stop-color="#ffb547" stop-opacity="0" /></linearGradient></defs>
                        <path :d="chart(s).ideal" fill="none" stroke="#8b8ba7" stroke-dasharray="4 4" stroke-width="1.5" vector-effect="non-scaling-stroke" />
                        <path v-if="chart(s).area" :d="chart(s).area" :fill="`url(#g${s.id})`" />
                        <path :d="chart(s).actual" fill="none" stroke="#ffb547" stroke-width="2.5" vector-effect="non-scaling-stroke" />
                    </svg>
                    <div class="space-y-1.5">
                        <div v-for="t in s.tasks" :key="t.id" class="flex items-center gap-2 rounded-lg bg-white/[.03] px-3 py-2 text-sm">
                            <input type="checkbox" :checked="t.done" @change="setTask(t, { done: !t.done })" class="accent-amber-400" />
                            <span class="flex-1" :class="t.done ? 'text-ink-500 line-through' : ''">{{ t.title }}</span>
                            <span v-if="t.unit" class="text-[10px]" :style="{ color: t.unit.color }">{{ t.unit.title }}</span>
                            <Avatar v-if="t.assignee" :user="t.assignee" :size="22" />
                            <span class="chip !px-2 !py-0 text-[10px]">{{ fa(t.points || 1) }} امتیاز</span>
                        </div>
                    </div>
                    <form @submit.prevent="addToSprint(s)" class="mt-3 flex gap-2">
                        <input v-model="quick.title" class="input flex-1 !py-1.5" placeholder="کار جدید در این اسپرینت…" />
                        <input v-model.number="quick.points" type="number" min="1" class="input w-16 !py-1.5" />
                        <button class="btn-primary btn-sm" :disabled="!quick.title"><Icon name="plus" :size="14" /></button>
                    </form>
                </div>
            </div>
            <div v-if="backlog.length && sprints.length" class="glass mt-6 p-5">
                <p class="mb-3 font-bold">بک‌لاگ (کارهای بدون اسپرینت)</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="t in backlog" :key="t.id" class="flex items-center gap-2 rounded-lg bg-white/[.03] px-3 py-2 text-sm">
                        <span class="flex-1 truncate">{{ t.title }}</span>
                        <select class="input !w-28 !py-1 text-xs" @change="(e) => setTask(t, { sprint_id: +e.target.value })"><option>افزودن به…</option><option v-for="s in sprints.filter((s) => s.status !== 'closed')" :key="s.id" :value="s.id">{{ s.title }}</option></select>
                    </div>
                </div>
            </div>
        </template>

        <Modal :show="modal" :title="form.id ? 'ویرایش کار' : 'کار جدید در گانت'" wide @close="modal = false">
            <form @submit.prevent="save" class="grid gap-3 sm:grid-cols-2">
                <input v-model="form.title" class="input sm:col-span-2" placeholder="عنوان" />
                <select v-model="form.phase_id" class="input"><option :value="null">فاز</option><option v-for="p in phases" :key="p.id" :value="p.id">{{ p.title }}</option></select>
                <select v-model="form.unit_id" class="input"><option :value="null">یونیت</option><option v-for="u in units" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                <label><span class="label">شروع</span><input v-model="form.starts_on" type="date" class="input" dir="ltr" /></label>
                <label v-if="!form.is_milestone"><span class="label">پایان</span><input v-model="form.due_on" type="date" class="input" dir="ltr" /></label>
                <select v-model="form.assignee_id" class="input"><option :value="null">مسئول</option><option v-for="m in members" :key="m.member_id" :value="m.member_id">{{ m.name }} — {{ m.title }}</option></select>
                <label class="flex items-center gap-3"><span class="label !mb-0">پیشرفت {{ fa(form.pct) }}٪</span><input v-model.number="form.pct" type="range" min="0" max="100" step="5" class="flex-1 accent-amber-400" /></label>
                <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" v-model="form.is_milestone" />نقطه‌ی عطف (Milestone)</label>
                <div class="sm:col-span-2"><p class="label">وابسته به (پیش‌نیازها)</p>
                    <div class="flex max-h-32 flex-wrap gap-1.5 overflow-y-auto"><label v-for="t in tasks.filter((t) => t.id !== form.id)" :key="t.id" class="chip cursor-pointer" :class="form.depends_on.includes(t.id) ? '!border-gold-400/50 !text-gold-200' : ''"><input type="checkbox" class="hidden" :value="t.id" v-model="form.depends_on" />{{ t.title }}</label></div></div>
                <p v-if="Object.keys(form.errors).length" class="text-xs text-rose-300 sm:col-span-2">{{ Object.values(form.errors)[0] }}</p>
                <div class="flex gap-2 sm:col-span-2"><button class="btn-primary flex-1" :disabled="form.processing">ذخیره</button><button v-if="form.id" type="button" class="btn-danger" @click="remove"><Icon name="trash" :size="14" /></button></div>
            </form>
        </Modal>
        <Modal :show="sprintModal" :title="sprintForm.id ? 'ویرایش اسپرینت' : 'اسپرینت جدید'" @close="sprintModal = false">
            <form @submit.prevent="saveSprint" class="grid grid-cols-2 gap-3">
                <input v-model="sprintForm.title" class="input col-span-2" placeholder="عنوان" />
                <input v-model="sprintForm.goal" class="input col-span-2" placeholder="هدف اسپرینت" />
                <input v-model="sprintForm.starts_on" type="date" class="input" dir="ltr" /><input v-model="sprintForm.ends_on" type="date" class="input" dir="ltr" />
                <select v-model="sprintForm.status" class="input col-span-2"><option value="planned">برنامه‌ریزی</option><option value="active">فعال</option><option value="closed">بسته</option></select>
                <button class="btn-primary col-span-2" :disabled="sprintForm.processing">ذخیره</button>
            </form>
        </Modal>
    </AppLayout>
</template>
