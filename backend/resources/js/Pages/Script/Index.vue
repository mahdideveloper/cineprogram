<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Modal from '@/Components/Modal.vue';
import Icon from '@/Components/Icon.vue';
import Empty from '@/Components/Empty.vue';
import Status from '@/Components/Status.vue';
import FileDrop from '@/Components/FileDrop.vue';
import { fa, ago } from '@/lib/fa';

const props = defineProps({ project: Object, versions: Array, scenes: Array, locations: Array, cast: Array, units: Array, categories: Object, canEdit: Boolean });
const tab = ref('scenes');
const tabs = computed(() => [
    { key: 'scenes', label: 'سکانس‌ها و بریک‌داون', icon: 'layers', count: props.scenes.length },
    { key: 'versions', label: 'نسخه‌های فیلمنامه', icon: 'script', count: props.versions.length },
    { key: 'cast', label: 'بازیگران و نقش‌ها', icon: 'users', count: props.cast.length },
]);
const revColors = { white: '#f4f4f5', blue: '#60a5fa', pink: '#f9a8d4', yellow: '#fde047', green: '#86efac', goldenrod: '#daa520', buff: '#f0dc82', salmon: '#fa8072', cherry: '#de3163' };
const revLabels = { white: 'سفید', blue: 'آبی', pink: 'صورتی', yellow: 'زرد', green: 'سبز', goldenrod: 'طلایی', buff: 'نخودی', salmon: 'سالمونی', cherry: 'گیلاسی' };
const catColors = { props: '#a78bfa', costume: '#f472b6', makeup: '#fb7185', sfx: '#f97316', vfx: '#22d3ee', vehicle: '#facc15', animal: '#a3e635', extras: '#94a3b8', set_dressing: '#c084fc', sound: '#38bdf8', camera: '#fbbf24', stunt: '#ef4444' };
const ie = { int: 'داخلی', ext: 'خارجی', int_ext: 'داخلی/خارجی' };
const dn = { day: 'روز', night: 'شب', dawn: 'سحر', dusk: 'غروب' };
const stripTone = (s) => (s.int_ext === 'ext' ? (s.day_night === 'night' ? '#1e3a8a' : '#fde68a') : s.day_night === 'night' ? '#14532d' : '#f8fafc');

const q = ref('');
const selectedId = ref(props.scenes[0]?.id ?? null);
const filtered = computed(() => props.scenes.filter((s) => !q.value || `${s.number} ${s.heading} ${s.location ?? ''} ${s.synopsis ?? ''}`.includes(q.value)));
const selected = computed(() => props.scenes.find((s) => s.id === selectedId.value));
const totalPages = computed(() => props.scenes.reduce((a, s) => a + Number(s.pages || 0), 0));
const grouped = computed(() => {
    const g = {};
    (selected.value?.elements || []).forEach((e) => (g[e.category] ||= []).push(e));
    return g;
});

// Scene modal
const sceneModal = ref(false);
const sceneForm = useForm({ id: null, number: '', heading: '', int_ext: 'int', day_night: 'day', location_id: null, pages: 1, synopsis: '', cast_ids: [] });
const openScene = (s = null) => {
    sceneForm.reset(); sceneForm.clearErrors();
    if (s) Object.assign(sceneForm, { id: s.id, number: s.number, heading: s.heading, int_ext: s.int_ext, day_night: s.day_night, location_id: s.location_id, pages: s.pages, synopsis: s.synopsis, cast_ids: [...s.cast_ids] });
    else sceneForm.number = String((props.scenes.length || 0) + 1);
    sceneModal.value = true;
};
const saveScene = () => sceneForm.post(sceneForm.id ? route('scenes.update', [props.project.id, sceneForm.id]) : route('scenes.store', props.project.id), { preserveScroll: true, onSuccess: () => (sceneModal.value = false) });
const removeScene = (s) => confirm(`سکانس ${fa(s.number)} حذف شود؟`) && router.delete(route('scenes.destroy', [props.project.id, s.id]), { preserveScroll: true });

// Element
const el = useForm({ category: 'props', name: '', quantity: 1, unit_id: null, status: 'needed', notes: '' });
const addElement = () => el.post(route('elements.store', [props.project.id, selectedId.value]), { preserveScroll: true, onSuccess: () => el.reset('name', 'notes', 'quantity') });
const cycle = (e) => router.post(route('elements.update', [props.project.id, selectedId.value, e.id]), { ...e, status: { needed: 'sourcing', sourcing: 'ready', ready: 'needed' }[e.status] }, { preserveScroll: true });
const removeElement = (e) => router.delete(route('elements.destroy', [props.project.id, e.id]), { preserveScroll: true });

// Version
const verModal = ref(false);
const ver = useForm({ label: '', revision_color: 'white', content: '', change_notes: '', file: null, extract_scenes: true });
const fileList = ref([]);
const saveVersion = () => ver.transform((d) => ({ ...d, file: fileList.value[0] || null })).post(route('scripts.store', props.project.id), { forceFormData: true, onSuccess: () => { verModal.value = false; ver.reset(); fileList.value = []; } });

// Cast
const castModal = ref(false);
const castForm = useForm({ id: null, name: '', character_name: '', category: 'lead', status: 'candidate' });
const openCast = (c = null) => { castForm.reset(); if (c) Object.assign(castForm, c); castModal.value = true; };
const saveCast = () => castForm.post(route('cast.save', props.project.id), { preserveScroll: true, onSuccess: () => (castModal.value = false) });
const castCats = { lead: 'نقش اصلی', supporting: 'نقش مکمل', child: 'کودک', double: 'بدل', extra: 'سیاهی‌لشکر' };
const castStatus = { candidate: 'کاندید', shortlisted: 'فهرست نهایی', cast: 'قطعی', rejected: 'رد' };
</script>

<template>
    <Head title="فیلمنامه و بریک‌داون" />
    <AppLayout title="فیلمنامه و بریک‌داون" wide>
        <template #actions>
            <button v-if="canEdit && tab === 'versions'" class="btn-primary" @click="verModal = true"><Icon name="upload" :size="16" />نسخه‌ی جدید</button>
            <button v-else-if="canEdit && tab === 'scenes'" class="btn-primary" @click="openScene()"><Icon name="plus" :size="16" />سکانس جدید</button>
            <button v-else-if="tab === 'cast'" class="btn-primary" @click="openCast()"><Icon name="plus" :size="16" />بازیگر</button>
        </template>

        <div class="mb-6 grid gap-4 sm:grid-cols-4">
            <div class="glass p-4"><p class="text-xs text-ink-400">سکانس‌ها</p><p class="mt-1 text-2xl font-black">{{ fa(scenes.length) }}</p></div>
            <div class="glass p-4"><p class="text-xs text-ink-400">مجموع صفحات</p><p class="mt-1 text-2xl font-black">{{ fa(totalPages.toFixed(1)) }}</p></div>
            <div class="glass p-4"><p class="text-xs text-ink-400">فیلمبرداری‌شده</p><p class="mt-1 text-2xl font-black text-emerald-300">{{ fa(scenes.filter((s) => s.status === 'shot').length) }}</p></div>
            <div class="glass p-4"><p class="text-xs text-ink-400">آخرین نسخه</p><p class="mt-1 flex items-center gap-2 text-lg font-bold"><span v-if="versions[0]" class="size-3 rounded-full" :style="{ background: revColors[versions[0].revision_color] }"></span>{{ versions[0]?.label || '—' }}</p></div>
        </div>

        <Tabs :tabs="tabs" v-model="tab" class="mb-6" />

        <!-- Scenes + breakdown sheet -->
        <div v-if="tab === 'scenes'">
            <Empty v-if="!scenes.length" icon="layers" title="هنوز سکانسی نیست" text="یک نسخه‌ی متنی فیلمنامه (Fountain یا متن ساده) بارگذاری کنید تا سکانس‌ها خودکار استخراج شوند، یا دستی اضافه کنید." />
            <div v-else class="grid gap-6 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <input v-model="q" class="input mb-3" placeholder="جستجوی سکانس، لوکیشن…" />
                    <div class="max-h-[70vh] space-y-1.5 overflow-y-auto pl-1">
                        <button v-for="s in filtered" :key="s.id" @click="selectedId = s.id" class="flex w-full items-stretch overflow-hidden rounded-xl border text-right transition" :class="selectedId === s.id ? 'border-gold-400/50 bg-gold-400/5' : 'border-white/5 bg-white/[.02] hover:border-white/15'">
                            <span class="w-1.5 shrink-0" :style="{ background: stripTone(s) }"></span>
                            <span class="grid w-12 shrink-0 place-items-center text-lg font-black text-gold-300">{{ fa(s.number) }}</span>
                            <span class="min-w-0 flex-1 py-2 pl-3">
                                <span class="block truncate text-sm font-bold">{{ s.heading || s.location || 'بدون عنوان' }}</span>
                                <span class="block text-[11px] text-ink-400">{{ ie[s.int_ext] }} · {{ dn[s.day_night] }} · {{ fa(s.pages) }} صفحه · {{ fa(s.cast.length) }} بازیگر · {{ fa(s.elements.length) }} آیتم</span>
                            </span>
                            <span v-if="s.status === 'shot'" class="self-center pl-3 text-emerald-300"><Icon name="check" :size="16" /></span>
                        </button>
                    </div>
                </div>

                <div v-if="selected" class="glass lg:col-span-3">
                    <div class="flex flex-wrap items-start gap-4 border-b border-white/5 p-5">
                        <div class="grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-gold-400 to-rose-400 text-2xl font-black text-ink-950 shadow-lg shadow-gold-500/20">{{ fa(selected.number) }}</div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-xl font-black">{{ selected.heading || 'سکانس ' + fa(selected.number) }}</h2>
                            <p class="mt-1 text-sm text-ink-400">{{ ie[selected.int_ext] }} · {{ dn[selected.day_night] }} · {{ selected.location || 'لوکیشن تعیین نشده' }} · {{ fa(selected.pages) }} صفحه</p>
                            <p v-if="selected.synopsis" class="mt-2 text-sm leading-7 text-ink-200">{{ selected.synopsis }}</p>
                        </div>
                        <div v-if="canEdit" class="flex gap-1">
                            <button class="btn-ghost btn-sm" @click="openScene(selected)"><Icon name="edit" :size="14" /></button>
                            <button class="btn-ghost btn-sm hover:!text-rose-300" @click="removeScene(selected)"><Icon name="trash" :size="14" /></button>
                        </div>
                    </div>
                    <div class="p-5">
                        <p class="mb-2 text-xs font-bold text-ink-400">بازیگران سکانس</p>
                        <div class="mb-5 flex flex-wrap gap-2">
                            <span v-for="c in selected.cast" :key="c.id" class="chip">{{ c.character_name || c.name }} <span class="text-ink-500">· {{ c.name }}</span></span>
                            <span v-if="!selected.cast.length" class="text-xs text-ink-500">—</span>
                        </div>
                        <p class="mb-3 text-xs font-bold text-ink-400">برگه‌ی بریک‌داون</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-for="(items, cat) in grouped" :key="cat" class="rounded-xl border border-white/5 bg-white/[.02] p-3" :style="{ borderTopColor: catColors[cat], borderTopWidth: '3px' }">
                                <p class="mb-2 text-xs font-bold" :style="{ color: catColors[cat] }">{{ categories[cat] }}</p>
                                <div v-for="e in items" :key="e.id" class="group flex items-center gap-2 py-1 text-sm">
                                    <span class="flex-1">{{ e.name }} <span v-if="e.quantity > 1" class="text-ink-500">×{{ fa(e.quantity) }}</span></span>
                                    <span v-if="e.unit" class="hidden text-[10px] sm:inline" :style="{ color: e.unit.color }">{{ e.unit.title }}</span>
                                    <button @click="cycle(e)" title="تغییر وضعیت"><Status :value="e.status" /></button>
                                    <button class="opacity-0 transition group-hover:opacity-100 hover:text-rose-300" @click="removeElement(e)"><Icon name="x" :size="14" /></button>
                                </div>
                            </div>
                            <p v-if="!selected.elements.length" class="text-sm text-ink-500 sm:col-span-2">هنوز آیتمی برای این سکانس ثبت نشده.</p>
                        </div>
                        <form @submit.prevent="addElement" class="mt-5 grid gap-2 rounded-xl border border-dashed border-white/10 p-3 sm:grid-cols-6">
                            <select v-model="el.category" class="input sm:col-span-2"><option v-for="(l, k) in categories" :key="k" :value="k">{{ l }}</option></select>
                            <input v-model="el.name" class="input sm:col-span-2" placeholder="نام آیتم (مثلاً: چمدان قدیمی)" />
                            <input v-model="el.quantity" type="number" min="1" class="input" />
                            <select v-model="el.unit_id" class="input"><option :value="null">یونیت مسئول</option><option v-for="u in units" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                            <button class="btn-primary sm:col-span-6" :disabled="!el.name || el.processing"><Icon name="plus" :size="14" />افزودن به بریک‌داون</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Versions -->
        <div v-else-if="tab === 'versions'" class="space-y-3">
            <Empty v-if="!versions.length" icon="script" title="نسخه‌ای بارگذاری نشده" text="هر بازنویسی را با رنگ استاندارد بازبینی (سفید، آبی، صورتی، زرد…) ثبت کنید." />
            <Link v-for="v in versions" :key="v.id" :href="route('scripts.version', [project.id, v.id])" class="glass flex items-center gap-4 p-4 transition hover:border-white/15">
                <div class="relative h-16 w-12 shrink-0 rounded-md shadow-lg" :style="{ background: revColors[v.revision_color] }"><span class="absolute inset-x-2 top-3 h-0.5 bg-black/20"></span><span class="absolute inset-x-2 top-5 h-0.5 bg-black/20"></span><span class="absolute inset-x-2 top-7 h-0.5 w-5 bg-black/20"></span></div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ v.label }} <span class="mr-2 text-xs text-ink-400">({{ revLabels[v.revision_color] }})</span></p>
                    <p class="truncate text-xs text-ink-400">{{ v.change_notes || 'بدون یادداشت تغییرات' }}</p>
                    <p class="mt-1 text-[11px] text-ink-500">{{ v.author?.name }} · {{ ago(v.created_at) }}</p>
                </div>
                <a v-if="v.file" :href="v.file.url" target="_blank" class="btn-ghost btn-sm" @click.stop><Icon name="download" :size="14" />فایل</a>
                <span v-if="v.has_content" class="chip">متن آنلاین</span>
            </Link>
        </div>

        <!-- Cast -->
        <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Empty v-if="!cast.length" icon="users" title="بازیگری ثبت نشده" class="sm:col-span-3" />
            <button v-for="c in cast" :key="c.id" @click="openCast(c)" class="glass flex items-center gap-3 p-4 text-right transition hover:border-white/15">
                <div class="grid size-12 place-items-center rounded-full bg-gradient-to-br from-violet-400/40 to-rose-400/30 text-lg font-black">{{ c.name[0] }}</div>
                <div class="min-w-0 flex-1"><p class="font-bold">{{ c.name }}</p><p class="text-xs text-ink-400">در نقش {{ c.character_name || '—' }} · {{ castCats[c.category] }}</p></div>
                <span class="chip" :class="c.status === 'cast' ? '!text-emerald-300' : ''">{{ castStatus[c.status] }}</span>
            </button>
        </div>

        <Modal :show="sceneModal" :title="sceneForm.id ? 'ویرایش سکانس' : 'سکانس جدید'" wide @close="sceneModal = false">
            <form @submit.prevent="saveScene" class="grid gap-3 sm:grid-cols-4">
                <input v-model="sceneForm.number" class="input" placeholder="شماره" />
                <input v-model="sceneForm.heading" class="input sm:col-span-3" placeholder="عنوان (مثلاً: خانه‌ی مادربزرگ - آشپزخانه)" />
                <select v-model="sceneForm.int_ext" class="input"><option v-for="(l, k) in ie" :key="k" :value="k">{{ l }}</option></select>
                <select v-model="sceneForm.day_night" class="input"><option v-for="(l, k) in dn" :key="k" :value="k">{{ l }}</option></select>
                <select v-model="sceneForm.location_id" class="input"><option :value="null">لوکیشن</option><option v-for="l in locations" :key="l.id" :value="l.id">{{ l.title }}</option></select>
                <input v-model="sceneForm.pages" type="number" step="0.125" class="input" placeholder="صفحه" />
                <textarea v-model="sceneForm.synopsis" rows="3" class="input sm:col-span-4" placeholder="خلاصه‌ی سکانس"></textarea>
                <div class="sm:col-span-4"><p class="label">بازیگران</p>
                    <div class="flex flex-wrap gap-2"><label v-for="c in cast" :key="c.id" class="chip cursor-pointer" :class="sceneForm.cast_ids.includes(c.id) ? '!border-gold-400/50 !text-gold-200' : ''"><input type="checkbox" class="hidden" :value="c.id" v-model="sceneForm.cast_ids" />{{ c.character_name || c.name }}</label></div>
                </div>
                <p v-if="Object.keys(sceneForm.errors).length" class="text-xs text-rose-300 sm:col-span-4">{{ Object.values(sceneForm.errors)[0] }}</p>
                <button class="btn-primary sm:col-span-4" :disabled="sceneForm.processing">ذخیره</button>
            </form>
        </Modal>

        <Modal :show="verModal" title="نسخه‌ی جدید فیلمنامه" wide @close="verModal = false">
            <form @submit.prevent="saveVersion" class="grid gap-3">
                <div class="grid gap-3 sm:grid-cols-2"><input v-model="ver.label" class="input" placeholder="عنوان نسخه (مثلاً: بازنویسی سوم)" />
                    <div class="flex flex-wrap items-center gap-1.5"><button v-for="(c, k) in revColors" :key="k" type="button" @click="ver.revision_color = k" class="size-7 rounded-full border-2 transition" :class="ver.revision_color === k ? 'scale-110 border-white' : 'border-transparent'" :style="{ background: c }" :title="revLabels[k]"></button></div>
                </div>
                <FileDrop v-model="fileList" accept=".pdf,.doc,.docx,.fdx,.txt,.fountain" label="فایل فیلمنامه (PDF، Word، Final Draft یا Fountain)" />
                <textarea v-model="ver.content" rows="8" class="input font-mono text-xs" placeholder="یا متن فیلمنامه را اینجا بچسبانید. سرصحنه‌ها مثل «۱. داخلی - خانه - روز» یا INT. HOUSE - DAY خودکار تشخیص داده می‌شوند."></textarea>
                <textarea v-model="ver.change_notes" rows="2" class="input" placeholder="یادداشت تغییرات این نسخه"></textarea>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" v-model="ver.extract_scenes" />استخراج خودکار سکانس‌ها از متن</label>
                <p v-if="Object.keys(ver.errors).length" class="text-xs text-rose-300">{{ Object.values(ver.errors)[0] }}</p>
                <button class="btn-primary" :disabled="ver.processing || !ver.label">ثبت نسخه</button>
            </form>
        </Modal>

        <Modal :show="castModal" :title="castForm.id ? 'ویرایش بازیگر' : 'بازیگر جدید'" @close="castModal = false">
            <form @submit.prevent="saveCast" class="grid gap-3">
                <input v-model="castForm.name" class="input" placeholder="نام بازیگر" />
                <input v-model="castForm.character_name" class="input" placeholder="نام نقش" />
                <div class="grid grid-cols-2 gap-3">
                    <select v-model="castForm.category" class="input"><option v-for="(l, k) in castCats" :key="k" :value="k">{{ l }}</option></select>
                    <select v-model="castForm.status" class="input"><option v-for="(l, k) in castStatus" :key="k" :value="k">{{ l }}</option></select>
                </div>
                <button class="btn-primary" :disabled="castForm.processing">ذخیره</button>
            </form>
        </Modal>
    </AppLayout>
</template>
