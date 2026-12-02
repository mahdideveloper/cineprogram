<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import MapView from '@/Components/MapView.vue';
import Icon from '@/Components/Icon.vue';
import Status from '@/Components/Status.vue';
import Avatar from '@/Components/Avatar.vue';
import Empty from '@/Components/Empty.vue';
import { fa, jshort, time, ago } from '@/lib/fa';
import { get } from '@/lib/http';
import { useEcho } from '@/lib/echo';

const props = defineProps({ project: Object, days: Array, day: Object, rows: Array, locations: Array, scope: String, settings: Object });
const page = usePage();
const tab = ref(new URLSearchParams(location.search).get('tab') || 'plan');
const tabs = [{ key: 'plan', label: 'تعیین آفیش', icon: 'clock' }, { key: 'live', label: 'حضور زنده و نقشه', icon: 'map' }];
const pickDay = (id) => router.get(route('calltimes.index', props.project.id), { day: id, tab: tab.value }, { preserveScroll: true });

// ---------- Planner ----------
const hhmm = (v) => (v ? new Date(v).toTimeString().slice(0, 5) : '');
const draft = reactive({});
const reset = () => props.rows.forEach((g) => g.people.forEach((p) => (draft[p.member_id] = { time: hhmm(p.call?.call_at), location_id: p.call?.location?.id ?? null, note: p.call?.note ?? '' })));
reset();
watch(() => props.rows, reset);
const dirty = computed(() => props.rows.flatMap((g) => g.people).filter((p) => (draft[p.member_id]?.time || '') !== hhmm(p.call?.call_at) || (draft[p.member_id]?.note || '') !== (p.call?.note || '') || (draft[p.member_id]?.location_id ?? null) !== (p.call?.location?.id ?? null)));
const bulk = reactive({});
const applyUnit = (g) => g.people.forEach((p) => bulk[g.unit] && (draft[p.member_id].time = bulk[g.unit]));
const shift = (g, min) => g.people.forEach((p) => {
    const t = draft[p.member_id].time; if (!t) return;
    const [h, m] = t.split(':').map(Number); const v = (h * 60 + m + min + 1440) % 1440;
    draft[p.member_id].time = String(Math.floor(v / 60)).padStart(2, '0') + ':' + String(v % 60).padStart(2, '0');
});
const saving = ref(false);
const save = () => {
    saving.value = true;
    router.post(route('calltimes.save', [props.project.id, props.day.id]), { entries: dirty.value.map((p) => ({ member_id: p.member_id, ...draft[p.member_id] })) }, { preserveScroll: true, onFinish: () => (saving.value = false) });
};

// ---------- Live ----------
const live = ref([]);
const now = ref(Date.now());
let poll, channel, clock;
const load = async () => { if (!props.day) return; const r = await get(route('calltimes.live', [props.project.id, props.day.id])); live.value = r.calls; };
const upsert = (c) => { const i = live.value.findIndex((x) => x.id === c.id); i >= 0 ? (live.value[i] = c) : live.value.push(c); };
onMounted(() => {
    load();
    clock = setInterval(() => (now.value = Date.now()), 30000);
    const echo = useEcho(page.props.app.reverb);
    if (echo && props.day) channel = echo.private('shoot-day.' + props.day.id).listen('.call-time', (e) => upsert(e.callTime));
    else poll = setInterval(load, 5000);
});
onBeforeUnmount(() => { clearInterval(poll); clearInterval(clock); if (channel) useEcho(page.props.app.reverb)?.leave('shoot-day.' + props.day.id); });
const colors = { arrived: '#34d399', en_route: '#3fd5ff', late: '#ff4f8b', absent: '#ff4f8b', problem: '#ff4f8b', confirmed: '#a78bfa', notified: '#ffb547', scheduled: '#8b8ba7' };
const counts = computed(() => live.value.reduce((a, c) => ((a[c.status] = (a[c.status] || 0) + 1), a), {}));
const markers = computed(() => [
    ...(props.day?.location?.lat ? [{ lat: +props.day.location.lat, lng: +props.day.location.lng, color: '#ffb547', label: '🎬', popup: `<b>${props.day.location.title}</b>` }] : []),
    ...live.value.filter((c) => c.last && !c.arrived_at).map((c) => ({ id: c.id, lat: +c.last.lat, lng: +c.last.lng, color: colors[c.status] || '#3fd5ff', label: c.member.name[0], popup: `<b>${c.member.name}</b><br>${c.member.title}<br>${c.eta_minutes ? 'ETA ' + c.eta_minutes + ' min' : ''}` })),
]);
const circles = computed(() => (props.day?.location?.lat ? [{ lat: +props.day.location.lat, lng: +props.day.location.lng, radius: props.settings.geofence }] : []));
const sorted = computed(() => [...live.value].sort((a, b) => (['late', 'problem', 'absent', 'en_route', 'notified', 'scheduled', 'confirmed', 'arrived'].indexOf(a.status) - ['late', 'problem', 'absent', 'en_route', 'notified', 'scheduled', 'confirmed', 'arrived'].indexOf(b.status)) || new Date(a.call_at) - new Date(b.call_at)));
const minsTo = (c) => Math.round((new Date(c.call_at) - now.value) / 60000);
const map = ref(null);
const checkIn = (c) => router.post(route('calltimes.checkin', [props.project.id, c.id]), {}, { preserveScroll: true, onSuccess: load });
</script>

<template>
    <Head title="آفیش و حضور" />
    <AppLayout title="آفیش و حضور" wide>
        <template #actions>
            <Link :href="route('calltimes.mine', project.id)" class="btn-ghost"><Icon name="clock" :size="14" />آفیش‌های من</Link>
            <Link v-if="day" :href="route('callsheet.show', [project.id, day.id])" class="btn-ghost"><Icon name="report" :size="14" />کال‌شیت</Link>
        </template>

        <Empty v-if="!days.length" icon="calendar" title="هنوز روز فیلمبرداری تعریف نشده" text="ابتدا در استریپ‌بورد روزهای فیلمبرداری را بسازید." />
        <template v-else>
            <!-- Day strip -->
            <div class="mb-5 flex gap-2 overflow-x-auto pb-2">
                <button v-for="d in days" :key="d.id" @click="pickDay(d.id)" class="shrink-0 rounded-2xl border px-4 py-2.5 text-right transition" :class="day?.id === d.id ? 'border-gold-400/50 bg-gradient-to-br from-gold-400/15 to-rose-400/10' : 'border-white/5 bg-white/[.02] hover:border-white/15'">
                    <p class="text-xs text-ink-400">روز {{ fa(d.day_number) }}</p><p class="font-bold">{{ jshort(d.date) }}</p>
                    <p class="text-[10px] text-ink-500">{{ fa(d.count) }} آفیش · {{ d.location || '—' }}</p>
                </button>
            </div>

            <div v-if="day" class="mb-5 flex flex-wrap items-center gap-3">
                <Tabs :tabs="tabs" v-model="tab" />
                <span class="chip"><Icon name="pin" :size="12" />{{ day.location?.title || 'لوکیشن تعیین نشده' }}</span>
                <span class="chip">کال عمومی {{ time(day.general_call) || '—' }}</span>
                <Status :value="day.status" />
                <span v-if="!day.published_at" class="text-xs text-amber-300">کال‌شیت هنوز منتشر نشده؛ آفیش‌ها بعد از انتشار ارسال می‌شوند.</span>
                <span v-if="scope === 'unit'" class="text-xs text-ink-400">شما فقط آفیش یونیت خودتان را تعیین می‌کنید.</span>
            </div>

            <!-- Planner -->
            <div v-if="tab === 'plan' && day" class="space-y-4 pb-24">
                <div v-for="g in rows" :key="g.unit" class="glass overflow-hidden">
                    <div class="flex flex-wrap items-center gap-3 border-b border-white/5 px-5 py-3" :style="{ background: `linear-gradient(90deg, transparent, ${g.color}18)` }">
                        <span class="size-2.5 rounded-full" :style="{ background: g.color, boxShadow: `0 0 12px ${g.color}` }"></span><b>{{ g.unit }}</b><span class="text-xs text-ink-400">{{ fa(g.people.length) }} نفر</span>
                        <span class="mr-auto flex items-center gap-1.5 text-xs">
                            <input v-model="bulk[g.unit]" type="time" class="input !w-28 !py-1" dir="ltr" /><button class="btn-ghost btn-sm" @click="applyUnit(g)">برای همه</button>
                            <button class="btn-ghost btn-sm" @click="shift(g, -15)">−۱۵′</button><button class="btn-ghost btn-sm" @click="shift(g, 15)">+۱۵′</button>
                        </span>
                    </div>
                    <div class="divide-y divide-white/[.03]">
                        <div v-for="p in g.people" :key="p.member_id" class="grid items-center gap-3 px-5 py-2 sm:grid-cols-12">
                            <div class="flex items-center gap-3 sm:col-span-4"><Avatar :user="p" :size="32" /><div class="min-w-0"><p class="truncate text-sm font-bold">{{ p.name }}</p><p class="truncate text-[11px] text-ink-400">{{ p.title }}</p></div></div>
                            <input v-model="draft[p.member_id].time" type="time" class="input !py-1.5 sm:col-span-2" dir="ltr" />
                            <select v-model="draft[p.member_id].location_id" class="input !py-1.5 text-xs sm:col-span-2"><option :value="null">لوکیشن روز</option><option v-for="l in locations" :key="l.id" :value="l.id">{{ l.title }}</option></select>
                            <input v-model="draft[p.member_id].note" class="input !py-1.5 text-xs sm:col-span-2" placeholder="یادداشت" />
                            <div class="flex items-center gap-2 sm:col-span-2"><Status v-if="p.call" :value="p.call.status" /><span v-if="p.call?.problem" class="truncate text-[10px] text-rose-300" :title="p.call.problem">{{ p.call.problem }}</span></div>
                        </div>
                    </div>
                </div>
                <Transition enter-from-class="translate-y-full opacity-0" leave-to-class="translate-y-full opacity-0" enter-active-class="transition" leave-active-class="transition">
                    <div v-if="dirty.length" class="glass-strong fixed inset-x-4 bottom-4 z-40 mx-auto flex max-w-xl items-center gap-3 p-3 shadow-2xl sm:inset-x-auto sm:left-8">
                        <Icon name="clock" class="text-gold-300" /><span class="flex-1 text-sm">{{ fa(dirty.length) }} آفیش تغییر کرده</span>
                        <button class="btn-ghost btn-sm" @click="reset">انصراف</button><button class="btn-primary btn-sm" :disabled="saving" @click="save">ذخیره{{ day.published_at ? ' و ارسال' : '' }}</button>
                    </div>
                </Transition>
            </div>

            <!-- Live -->
            <div v-else-if="tab === 'live' && day" class="grid gap-5 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <div class="mb-3 grid grid-cols-4 gap-2 text-center">
                        <div class="glass p-3"><p class="text-2xl font-black text-emerald-300">{{ fa(counts.arrived || 0) }}</p><p class="text-[11px] text-ink-400">رسیده</p></div>
                        <div class="glass p-3"><p class="text-2xl font-black text-cyan-300">{{ fa(counts.en_route || 0) }}</p><p class="text-[11px] text-ink-400">در مسیر</p></div>
                        <div class="glass p-3"><p class="text-2xl font-black text-rose-300">{{ fa((counts.late || 0) + (counts.absent || 0) + (counts.problem || 0)) }}</p><p class="text-[11px] text-ink-400">تأخیر / مشکل</p></div>
                        <div class="glass p-3"><p class="text-2xl font-black text-violet-300">{{ fa(counts.confirmed || 0) }}</p><p class="text-[11px] text-ink-400">تأییدکرده</p></div>
                    </div>
                    <div class="glass h-[62vh] overflow-hidden"><MapView ref="map" :markers="markers" :circles="circles" :zoom="12" /></div>
                    <p class="mt-2 text-[11px] text-ink-500">موقعیت فقط با رضایت فرد و فقط از {{ fa(settings.before) }} دقیقه قبل تا {{ fa(settings.after) }} دقیقه بعد از آفیش ثبت می‌شود. شعاع ورود: {{ fa(settings.geofence) }} متر.</p>
                </div>
                <div class="max-h-[78vh] space-y-2 overflow-y-auto lg:col-span-2">
                    <Empty v-if="!live.length" icon="clock" title="آفیشی برای این روز ثبت نشده" />
                    <div v-for="c in sorted" :key="c.id" class="glass flex items-center gap-3 p-3" :class="['late', 'problem', 'absent'].includes(c.status) ? 'ring-1 ring-rose-400/40' : ''" @mouseenter="c.last && map?.flyTo(+c.last.lat, +c.last.lng)">
                        <div class="relative"><Avatar :user="c.member" :size="38" /><span class="absolute -bottom-0.5 -left-0.5 size-3 rounded-full ring-2 ring-ink-950" :style="{ background: colors[c.status] || '#8b8ba7' }"></span></div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold">{{ c.member.name }} <span class="text-[11px] font-normal text-ink-400">· {{ c.member.title }}</span></p>
                            <p class="text-[11px] text-ink-400">آفیش <b class="text-gold-200">{{ time(c.call_at) }}</b>
                                <template v-if="c.arrived_at"> · رسید {{ time(c.arrived_at) }}</template>
                                <template v-else-if="c.eta_minutes"> · {{ fa(c.eta_minutes) }} دقیقه تا رسیدن · {{ fa((c.last_distance_m / 1000).toFixed(1)) }} کیلومتر</template>
                                <template v-else-if="minsTo(c) > 0"> · {{ fa(minsTo(c)) }} دقیقه مانده</template>
                            </p>
                            <p v-if="c.problem" class="text-[11px] text-rose-300">⚠ {{ c.problem }}</p>
                            <p v-if="c.last_ping_at && !c.arrived_at" class="text-[10px] text-ink-500">آخرین موقعیت {{ ago(c.last_ping_at) }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1"><Status :value="c.status" /><button v-if="!c.arrived_at" class="text-[10px] text-ink-400 hover:text-emerald-300" @click="checkIn(c)">ثبت دستی حضور</button></div>
                    </div>
                </div>
            </div>
        </template>
    </AppLayout>
</template>
