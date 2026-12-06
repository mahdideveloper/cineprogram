<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Icon from '@/Components/Icon.vue';
import Avatar from '@/Components/Avatar.vue';
import Status from '@/Components/Status.vue';
import Modal from '@/Components/Modal.vue';
import Empty from '@/Components/Empty.vue';
import FileDrop from '@/Components/FileDrop.vue';
import LinkPicker from '@/Components/LinkPicker.vue';
import ApprovalChain from '@/Components/ApprovalChain.vue';
import KanbanBoard from '@/Components/KanbanBoard.vue';
import ChatPanel from '@/Components/ChatPanel.vue';
import ModulePanel from '@/Components/ModulePanel.vue';
import { fa, ago } from '@/lib/fa';
import { unitGuides, moduleGuides, commonUnitTabs } from '@/lib/guide';

const props = defineProps({ project: Object, unit: Object, tab: String, data: [Array, Object], modulesMeta: Object });
const tabs = computed(() => [
    { key: 'reports', label: 'گزارش‌ها', icon: 'report', count: props.unit.counts.reports },
    { key: 'tickets', label: 'تیکت‌ها', icon: 'ticket', count: props.unit.counts.tickets },
    { key: 'gallery', label: 'گالری', icon: 'image', count: props.unit.counts.gallery },
    { key: 'board', label: 'کانبان', icon: 'kanban' },
    { key: 'chat', label: 'گفتگوی واحد', icon: 'chat' },
    ...Object.entries(props.modulesMeta || {}).map(([k, m]) => ({ key: 'm:' + k, label: m.title, icon: m.icon })),
    { key: 'members', label: 'اعضا', icon: 'users', count: props.unit.counts.members },
]);
const go = (t) => router.get(route('units.show', [props.project.id, props.unit.id]), { tab: t }, { preserveState: true, preserveScroll: true, only: ['tab', 'data', 'unit'] });

const kinds = { daily: 'گزارش روزانه', progress: 'پیشرفت کار', issue: 'مشکل', request: 'درخواست', location_scout: 'بازدید لوکیشن' };
const priorities = { low: 'کم', normal: 'معمولی', high: 'زیاد', urgent: 'فوری' };
const reportModal = ref(false), ticketModal = ref(false), uploadModal = ref(false), groupModal = ref(false);
const report = useForm({ kind: 'daily', title: '', body: '', pct: null, urgent: false, for_approval: false, files: [], links: [] });
const ticket = useForm({ title: '', body: '', priority: 'normal', target_unit_id: null, files: [], links: [] });
const upload = useForm({ files: [], caption: '' });
const group = useForm({ title: '', roles: '' });
const lightbox = ref(null);
const submitReport = () => report.transform(({ pct, ...d }) => ({ ...d, progress: pct, links: d.links.map((l) => ({ type: l.type, id: l.id })) })).post(route('reports.store', [props.project.id, props.unit.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => { reportModal.value = false; report.reset(); } });
const submitTicket = () => ticket.transform((d) => ({ ...d, links: d.links.map((l) => ({ type: l.type, id: l.id })) })).post(route('tickets.store', [props.project.id, props.unit.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => { ticketModal.value = false; ticket.reset(); } });
const submitUpload = () => upload.post(route('gallery.store', [props.project.id, props.unit.id]), { forceFormData: true, preserveScroll: true, onSuccess: () => { uploadModal.value = false; upload.reset(); } });
const submitGroup = () => group.transform((d) => ({ title: d.title, roles: d.roles.split('،').map((s) => s.trim()).filter(Boolean) })).post(route('units.subgroups.store', [props.project.id, props.unit.id]), { preserveScroll: true, onSuccess: () => { groupModal.value = false; group.reset(); } });
const guideModal = ref(false);
const guide = computed(() => unitGuides[props.unit.key] || null);
const otherUnits = computed(() => props.project.units.filter((u) => u.id !== props.unit.id));
</script>

<template>
    <Head :title="unit.title" />
    <AppLayout :title="unit.title">
        <section class="relative mb-6 overflow-hidden rounded-3xl border border-white/10 p-6" data-tour="unit-head">
            <div class="absolute inset-0 opacity-30" :style="{ background: `radial-gradient(circle at 85% 20%, ${unit.color}, transparent 55%)` }"></div>
            <div class="relative flex flex-wrap items-center gap-4">
                <div class="grid size-14 place-items-center rounded-2xl text-ink-950" :style="{ background: unit.color, boxShadow: `0 10px 40px -8px ${unit.color}` }"><Icon :name="unit.icon" :size="26" /></div>
                <div class="flex-1">
                    <h2 class="text-2xl font-black">{{ unit.title }}</h2>
                    <p class="mt-1 flex items-center gap-2 text-sm text-ink-300" v-if="unit.head"><Avatar :user="unit.head" :size="20" />سرپرست: {{ unit.head.name }}</p>
                </div>
                <div class="flex flex-wrap gap-2" data-tour="unit-actions">
                    <button class="btn-ghost" data-tour="unit-guide" @click="guideModal = true"><Icon name="book" :size="16" />راهنمای این واحد</button>
                    <button class="btn-primary" @click="reportModal = true"><Icon name="report" :size="16" />گزارش جدید</button>
                    <button class="btn-ghost" @click="ticketModal = true"><Icon name="ticket" :size="16" />تیکت</button>
                    <button class="btn-ghost" @click="uploadModal = true"><Icon name="upload" :size="16" />آپلود</button>
                </div>
            </div>
        </section>

        <Tabs :tabs="tabs" :model-value="tab" @update:model-value="go" class="mb-6" data-tour="unit-tabs" />

        <!-- Reports -->
        <div v-if="tab === 'reports'" class="space-y-4">
            <Empty v-if="!data.length" icon="report" title="هنوز گزارشی ثبت نشده" text="گزارش روزانه، پیشرفت کار یا مشکل‌ها را با متن، عکس و ویدیو ثبت کنید." />
            <article v-for="r in data" :key="r.id" class="glass p-5">
                <div class="flex items-start gap-3">
                    <Avatar :user="r.author" :size="40" />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link :href="route('reports.show', [project.id, r.id])" class="font-bold hover:text-gold-300">{{ r.title }}</Link>
                            <span class="chip">{{ kinds[r.kind] }}</span><span v-if="r.urgent" class="chip !border-rose-400/30 !text-rose-300">فوری</span>
                        </div>
                        <p class="text-xs text-ink-400">{{ r.author?.name }} · {{ r.author?.title }} · {{ ago(r.created_at) }}</p>
                    </div>
                    <Status :value="r.status" />
                </div>
                <p v-if="r.body" class="mt-3 line-clamp-4 whitespace-pre-line text-sm leading-7 text-ink-200">{{ r.body }}</p>
                <div v-if="r.progress !== null" class="mt-3 flex items-center gap-3 text-xs"><div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/5"><div class="h-full rounded-full" :style="{ width: r.progress + '%', background: unit.color }"></div></div>{{ fa(r.progress) }}٪</div>
                <div v-if="r.media.length" class="mt-3 flex gap-2 overflow-x-auto">
                    <button v-for="m in r.media" :key="m.id" @click="lightbox = m" class="shrink-0"><img v-if="m.thumb_url" :src="m.thumb_url" class="size-24 rounded-xl object-cover" /><span v-else class="grid size-24 place-items-center rounded-xl bg-white/5 text-xs"><Icon :name="m.kind === 'video' ? 'play' : 'paperclip'" /></span></button>
                </div>
                <div v-if="r.approval" class="mt-4 border-t border-white/5 pt-3"><ApprovalChain :approval="r.approval" :project-id="project.id" compact /></div>
                <Link :href="route('reports.show', [project.id, r.id])" class="mt-3 inline-block text-xs text-ink-400 hover:text-gold-300">💬 {{ fa(r.comments_count) }} نظر</Link>
            </article>
        </div>

        <!-- Tickets -->
        <div v-else-if="tab === 'tickets'" class="glass overflow-x-auto">
            <Empty v-if="!data.length" icon="ticket" title="تیکتی وجود ندارد" class="m-4" />
            <table v-else class="table-cine">
                <thead><tr><th>عنوان</th><th>از / به</th><th>اولویت</th><th>مسئول</th><th>وضعیت</th><th></th></tr></thead>
                <tbody><tr v-for="t in data" :key="t.id" class="cursor-pointer" @click="router.visit(route('tickets.show', [project.id, t.id]))">
                    <td class="font-medium">{{ t.title }}<p class="text-[11px] text-ink-500">{{ t.author?.name }} · {{ ago(t.created_at) }}</p></td>
                    <td class="text-xs"><span :style="{ color: t.unit?.color }">{{ t.unit?.title }}</span><span v-if="t.target_unit"> ← <span :style="{ color: t.target_unit.color }">{{ t.target_unit.title }}</span></span></td>
                    <td><span class="chip" :class="t.priority === 'urgent' ? '!text-rose-300' : ''">{{ priorities[t.priority] }}</span></td>
                    <td><span v-if="t.assignee" class="flex items-center gap-1.5 text-xs"><Avatar :user="t.assignee" :size="22" />{{ t.assignee.name }}</span></td>
                    <td><Status :value="t.status" /></td><td class="text-xs text-ink-500">💬 {{ fa(t.messages_count) }}</td>
                </tr></tbody>
            </table>
        </div>

        <!-- Gallery -->
        <div v-else-if="tab === 'gallery'">
            <Empty v-if="!data.length" icon="image" title="گالری خالی است" text="عکس، ویدیو و فایل‌های واحد اینجا جمع می‌شوند."><button class="btn-primary" @click="uploadModal = true">آپلود</button></Empty>
            <div class="columns-2 gap-3 sm:columns-3 lg:columns-4">
                <Link v-for="m in data" :key="m.id" :href="route('media.view', [project.id, m.id])" class="group relative mb-3 block break-inside-avoid overflow-hidden rounded-2xl border border-white/5">
                    <img v-if="m.thumb_url" :src="m.thumb_url" class="w-full transition duration-500 group-hover:scale-105" loading="lazy" />
                    <div v-else class="grid aspect-video place-items-center bg-gradient-to-br from-violet-400/20 to-rose-400/10"><Icon :name="m.kind === 'video' ? 'play' : m.kind === 'audio' ? 'music' : 'paperclip'" :size="30" /></div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 p-2 text-[11px] opacity-0 transition group-hover:opacity-100">{{ m.caption || m.name }}</div>
                </Link>
            </div>
        </div>

        <KanbanBoard v-else-if="tab === 'board'" :data="data" />
        <div v-else-if="tab === 'chat'" class="glass h-[70vh] overflow-hidden"><ChatPanel :project-id="project.id" :conversation-id="data.conversation_id" :units="project.units" /></div>
        <ModulePanel v-else-if="tab.startsWith('m:')" :project-id="project.id" :unit-id="unit.id" :def="modulesMeta[data.module]" :data="data" />

        <!-- Members -->
        <div v-else-if="tab === 'members'" class="space-y-4">
            <div class="flex justify-end gap-2" v-if="unit.can_manage">
                <button class="btn-ghost" @click="groupModal = true"><Icon name="plus" :size="16" />زیرگروه</button>
                <Link :href="route('members.index', project.id)" class="btn-primary"><Icon name="users" :size="16" />دعوت عضو</Link>
            </div>
            <div v-for="g in data.groups" :key="g.id" class="glass p-5">
                <h4 class="mb-3 font-bold">{{ g.title }}</h4>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="m in g.members" :key="m.member_id" class="flex items-center gap-3 rounded-xl bg-white/[.03] p-2.5">
                        <Avatar :user="m" :size="36" />
                        <div class="min-w-0 flex-1"><p class="truncate text-sm">{{ m.name }}</p><p class="text-[11px] text-ink-400">{{ m.title }}</p></div>
                        <Link :href="route('chat.direct', [project.id, m.member_id])" method="post" as="button" class="rounded-lg p-1.5 text-ink-400 hover:text-gold-300" title="پیام خصوصی"><Icon name="chat" :size="16" /></Link>
                    </div>
                    <p v-if="!g.members.length" class="text-xs text-ink-500">هنوز عضوی ندارد · نقش‌ها: {{ data.roles.filter((r) => r.sub_group_id === g.id).map((r) => r.title).join('، ') }}</p>
                </div>
            </div>
            <div v-if="data.unassigned.length" class="glass p-5"><h4 class="mb-3 font-bold">سرپرستی و سایر</h4>
                <div class="grid gap-2 sm:grid-cols-3"><div v-for="m in data.unassigned" :key="m.member_id" class="flex items-center gap-3 rounded-xl bg-white/[.03] p-2.5"><Avatar :user="m" :size="36" /><div><p class="text-sm">{{ m.name }}</p><p class="text-[11px] text-ink-400">{{ m.title }}</p></div></div></div></div>
        </div>

        <!-- Modals -->
        <Modal :show="reportModal" title="گزارش جدید" wide @close="reportModal = false">
            <form @submit.prevent="submitReport" class="space-y-3">
                <div class="grid gap-3 sm:grid-cols-3">
                    <select v-model="report.kind" class="input"><option v-for="(l, k) in kinds" :key="k" :value="k">{{ l }}</option></select>
                    <input v-model="report.title" class="input sm:col-span-2" placeholder="عنوان گزارش" />
                </div>
                <p v-if="report.errors.title" class="text-xs text-rose-300">{{ report.errors.title }}</p>
                <textarea v-model="report.body" rows="5" class="input" placeholder="شرح کار انجام‌شده، مشکل یا درخواست…"></textarea>
                <div class="flex items-center gap-3 text-sm"><span class="text-ink-400">پیشرفت</span><input type="range" min="0" max="100" step="5" v-model.number="report.pct" class="flex-1 accent-amber-400" /><span>{{ fa(report.pct ?? 0) }}٪</span></div>
                <FileDrop v-model="report.files" />
                <LinkPicker v-model="report.links" :project-id="project.id" />
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" v-model="report.for_approval" />ارسال در زنجیره‌ی تأیید</label>
                    <label class="flex items-center gap-2 text-rose-300"><input type="checkbox" v-model="report.urgent" />فوری (مستقیم به تأییدکننده‌ی نهایی)</label>
                </div>
                <button class="btn-primary w-full" :disabled="report.processing">ثبت گزارش</button>
            </form>
        </Modal>
        <Modal :show="ticketModal" title="تیکت جدید" wide @close="ticketModal = false">
            <form @submit.prevent="submitTicket" class="space-y-3">
                <input v-model="ticket.title" class="input" placeholder="عنوان تیکت" />
                <textarea v-model="ticket.body" rows="4" class="input" placeholder="شرح"></textarea>
                <div class="grid grid-cols-2 gap-3">
                    <select v-model="ticket.priority" class="input"><option v-for="(l, k) in priorities" :key="k" :value="k">اولویت {{ l }}</option></select>
                    <select v-model="ticket.target_unit_id" class="input"><option :value="null">داخل همین واحد</option><option v-for="u in otherUnits" :key="u.id" :value="u.id">به واحد {{ u.title }}</option></select>
                </div>
                <FileDrop v-model="ticket.files" />
                <LinkPicker v-model="ticket.links" :project-id="project.id" />
                <button class="btn-primary w-full" :disabled="ticket.processing">ثبت تیکت</button>
            </form>
        </Modal>
        <Modal :show="uploadModal" title="آپلود به گالری واحد" @close="uploadModal = false">
            <form @submit.prevent="submitUpload" class="space-y-3"><FileDrop v-model="upload.files" /><input v-model="upload.caption" class="input" placeholder="توضیح (اختیاری)" />
                <p v-if="Object.keys(upload.errors).length" class="text-xs text-rose-300">{{ Object.values(upload.errors)[0] }}</p>
                <button class="btn-primary w-full" :disabled="upload.processing || !upload.files.length">آپلود</button></form>
        </Modal>
        <Modal :show="groupModal" title="زیرگروه جدید" @close="groupModal = false">
            <form @submit.prevent="submitGroup" class="space-y-3"><input v-model="group.title" class="input" placeholder="نام زیرگروه" /><input v-model="group.roles" class="input" placeholder="نقش‌ها (با ، جدا کنید؛ اولی سرپرست زیرگروه)" /><button class="btn-primary w-full">افزودن</button></form>
        </Modal>
        <Modal :show="!!lightbox" :title="lightbox?.name" wide @close="lightbox = null">
            <img v-if="lightbox?.kind === 'image'" :src="lightbox.url" class="w-full rounded-xl" />
            <video v-else-if="lightbox?.kind === 'video'" :src="lightbox.url" controls class="w-full rounded-xl"></video>
            <a v-else-if="lightbox" :href="lightbox.url" class="btn-primary" target="_blank">دانلود</a>
        </Modal>
        <Modal :show="guideModal" :title="'راهنمای واحد ' + unit.title" wide @close="guideModal = false">
            <div class="space-y-5 text-sm leading-7">
                <div v-if="guide">
                    <p class="mb-2 font-bold text-gold-200">کارهای این واحد در سینه‌پروگرام</p>
                    <ul class="list-disc space-y-1 pr-5 text-ink-200"><li v-for="d in guide.duties" :key="d">{{ d }}</li></ul>
                    <p class="mt-3 rounded-xl bg-white/[.04] p-3 text-ink-300">نکته: {{ guide.tips }}</p>
                </div>
                <div v-if="Object.keys(modulesMeta || {}).length">
                    <p class="mb-2 font-bold text-gold-200">ابزارهای اختصاصی</p>
                    <div v-for="(m, k) in modulesMeta" :key="k" class="mb-2 rounded-xl border border-white/5 p-3"><p class="font-medium">{{ m.title }}</p><p class="text-ink-300">{{ moduleGuides[k] }}</p></div>
                </div>
                <div>
                    <p class="mb-2 font-bold text-gold-200">تب‌های مشترک همه‌ی واحدها</p>
                    <div v-for="[t, d] in commonUnitTabs" :key="t" class="mb-1.5"><span class="font-medium">{{ t }}:</span> <span class="text-ink-300">{{ d }}</span></div>
                </div>
                <div class="flex gap-2">
                    <Link :href="route('help', { topic: 'unit:' + unit.key })" class="btn-ghost text-xs">راهنمای کامل</Link>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
