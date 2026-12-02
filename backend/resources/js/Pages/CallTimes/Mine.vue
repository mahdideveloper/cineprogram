<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Status from '@/Components/Status.vue';
import Empty from '@/Components/Empty.vue';
import { fa, jdate, time } from '@/lib/fa';
import { post } from '@/lib/http';

const props = defineProps({ project: Object, calls: Array, consent: Boolean, canPlan: Boolean });
const now = ref(Date.now());
const next = computed(() => props.calls.find((c) => new Date(c.call_at) > now.value - 3 * 3600000 && !c.arrived_at));
const countdown = (c) => {
    const m = Math.round((new Date(c.call_at) - now.value) / 60000);
    if (m <= 0) return 'زمان آفیش رسیده';
    const d = Math.floor(m / 1440), h = Math.floor((m % 1440) / 60), mm = m % 60;
    return [d && fa(d) + ' روز', h && fa(h) + ' ساعت', fa(mm) + ' دقیقه'].filter(Boolean).join(' و ') + ' مانده';
};
const confirmCall = (c) => router.post(route('calltimes.confirm', [props.project.id, c.id]), {}, { preserveScroll: true });
const problemFor = ref(null), problemText = ref('');
const sendProblem = () => router.post(route('calltimes.problem', [props.project.id, problemFor.value.id]), { text: problemText.value }, { preserveScroll: true, onSuccess: () => { problemFor.value = null; problemText.value = ''; } });
const setConsent = (accept) => router.post(route('calltimes.consent', props.project.id), { accept }, { preserveScroll: true });

// Browser tracking (the mobile app does this in the background). Only inside the window.
const tracking = ref(false), lastSent = ref(null), gpsError = ref('');
let watchId, timer, lastPost = 0;
const inWindow = (c) => now.value >= new Date(c.window[0]) && now.value <= new Date(c.window[1]) && !c.arrived_at;
const active = computed(() => props.consent && next.value && inWindow(next.value) ? next.value : null);
const startGps = () => {
    if (!navigator.geolocation || !active.value) return;
    tracking.value = true;
    watchId = navigator.geolocation.watchPosition(async (p) => {
        if (Date.now() - lastPost < 30000 || !active.value) return;
        lastPost = Date.now();
        try {
            const r = await post(route('calltimes.ping', [props.project.id, active.value.id]), { lat: p.coords.latitude, lng: p.coords.longitude, accuracy: Math.round(p.coords.accuracy), speed: p.coords.speed });
            lastSent.value = r.call; gpsError.value = '';
            if (r.call.arrived_at) { stopGps(); router.reload({ only: ['calls'] }); }
        } catch (e) { gpsError.value = e.message; }
    }, (e) => (gpsError.value = e.message), { enableHighAccuracy: true, maximumAge: 15000 });
};
const stopGps = () => { navigator.geolocation?.clearWatch(watchId); tracking.value = false; };
onMounted(() => { timer = setInterval(() => (now.value = Date.now()), 20000); if (active.value) startGps(); });
onBeforeUnmount(() => { clearInterval(timer); stopGps(); });
</script>

<template>
    <Head title="آفیش‌های من" />
    <AppLayout title="آفیش‌های من">
        <template #actions><Link v-if="canPlan" :href="route('calltimes.index', project.id)" class="btn-ghost"><Icon name="users" :size="14" />تعیین آفیش تیم</Link></template>

        <!-- Hero: next call -->
        <div v-if="next" class="relative mb-6 overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-gold-400/15 via-rose-400/10 to-violet-500/10 p-6 sm:p-8">
            <div class="pointer-events-none absolute -top-24 -left-24 size-72 rounded-full bg-gold-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-10 size-72 rounded-full bg-violet-500/20 blur-3xl"></div>
            <div class="relative grid items-center gap-6 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-ink-300">آفیش بعدی شما · روز {{ fa(next.day_number) }}</p>
                    <p class="mt-1 bg-gradient-to-l from-gold-200 to-rose-300 bg-clip-text text-7xl font-black text-transparent" dir="ltr">{{ time(next.call_at) }}</p>
                    <p class="mt-1 font-bold">{{ jdate(next.call_at) }}</p>
                    <p class="mt-1 text-sm text-ink-300"><Icon name="pin" :size="14" class="inline" /> {{ next.location?.title || 'لوکیشن اعلام می‌شود' }} <span class="text-ink-500">{{ next.location?.address }}</span></p>
                    <p class="mt-3 text-sm text-gold-200">{{ countdown(next) }}</p>
                </div>
                <div class="space-y-3">
                    <Status :value="next.status" />
                    <div v-if="!next.confirmed_at" class="flex gap-2">
                        <button class="btn-primary flex-1 !py-3 text-base" @click="confirmCall(next)"><Icon name="check" />تأیید می‌کنم، می‌آیم</button>
                        <button class="btn-ghost !py-3" @click="problemFor = next">مشکل دارم</button>
                    </div>
                    <p v-else class="text-sm text-emerald-300">✓ حضورتان را تأیید کرده‌اید.</p>
                    <a v-if="next.location?.lat" :href="`https://www.openstreetmap.org/directions?route=%3B${next.location.lat}%2C${next.location.lng}`" target="_blank" class="btn-ghost w-full"><Icon name="map" :size="14" />مسیریابی تا لوکیشن</a>
                    <div v-if="active" class="rounded-xl border border-cyan-400/20 bg-cyan-400/5 p-3 text-xs text-cyan-200">
                        <p class="flex items-center gap-2"><span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-cyan-300 opacity-75"></span><span class="relative size-2 rounded-full bg-cyan-300"></span></span>
                            {{ tracking ? 'ارسال موقعیت فعال است (فقط در بازه‌ی آفیش)' : 'ارسال موقعیت متوقف است' }}</p>
                        <p v-if="lastSent?.eta_minutes" class="mt-1">حدود {{ fa(lastSent.eta_minutes) }} دقیقه تا رسیدن</p>
                        <p v-if="gpsError" class="mt-1 text-rose-300">{{ gpsError }}</p>
                        <button v-if="!tracking" class="mt-2 underline" @click="startGps">شروع ارسال موقعیت</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Consent -->
        <div class="glass mb-6 flex flex-wrap items-center gap-4 p-5">
            <div class="grid size-11 place-items-center rounded-xl bg-cyan-400/10 text-cyan-300"><Icon name="shield" /></div>
            <div class="min-w-0 flex-1">
                <p class="font-bold">رضایت ردیابی موقعیت</p>
                <p class="text-xs leading-6 text-ink-400">موقعیت شما فقط در بازه‌ی کوتاه قبل و بعد از آفیش و تا لحظه‌ی رسیدن به لوکیشن ثبت می‌شود، فقط سرپرست یونیت و برنامه‌ریز آن را می‌بینند و هر وقت بخواهید می‌توانید لغو کنید.</p>
            </div>
            <button v-if="!consent" class="btn-primary" @click="setConsent(true)">موافقم</button>
            <button v-else class="btn-ghost" @click="setConsent(false)">لغو رضایت</button>
        </div>

        <Empty v-if="!calls.length" icon="clock" title="آفیشی برای شما ثبت نشده" text="وقتی سرپرست یا برنامه‌ریز آفیش شما را تعیین و منتشر کند، اینجا و با پیامک و اعلان خبردار می‌شوید." />
        <div class="space-y-2">
            <div v-for="c in calls" :key="c.id" class="glass flex flex-wrap items-center gap-4 p-4">
                <div class="grid size-14 place-items-center rounded-2xl bg-white/5 text-center"><span class="text-[10px] text-ink-400">روز</span><b class="-mt-1 text-xl">{{ fa(c.day_number) }}</b></div>
                <div class="min-w-0 flex-1"><p class="font-bold">{{ jdate(c.call_at) }} — <span class="text-gold-200">{{ time(c.call_at) }}</span></p><p class="text-xs text-ink-400">{{ c.location?.title || '—' }}{{ c.note ? ' · ' + c.note : '' }}</p></div>
                <Status :value="c.status" />
                <template v-if="!c.confirmed_at && !c.arrived_at && new Date(c.call_at) > now"><button class="btn-primary btn-sm" @click="confirmCall(c)">تأیید</button><button class="btn-ghost btn-sm" @click="problemFor = c">مشکل</button></template>
            </div>
        </div>

        <Modal :show="!!problemFor" title="اعلام مشکل برای آفیش" @close="problemFor = null">
            <form @submit.prevent="sendProblem" class="grid gap-3">
                <div class="flex flex-wrap gap-2"><button v-for="t in ['بیمار هستم', 'دیرتر می‌رسم', 'وسیله‌ی رفت‌وآمد ندارم', 'تداخل برنامه دارم']" :key="t" type="button" class="chip" @click="problemText = t">{{ t }}</button></div>
                <textarea v-model="problemText" rows="3" class="input" placeholder="توضیح کوتاه…"></textarea>
                <button class="btn-primary" :disabled="!problemText">ارسال برای سرپرست و برنامه‌ریز</button>
            </form>
        </Modal>
    </AppLayout>
</template>
