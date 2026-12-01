<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Tabs from '@/Components/Tabs.vue';
import Icon from '@/Components/Icon.vue';
import { fa } from '@/lib/fa';
const props = defineProps({ project: Object, details: Object, requestTypes: Array, allUnits: Array, roles: Array, modules: Array });
const tab = ref('general');
const form = useForm({ ...props.details, cover: null, request_types: props.requestTypes.map((r) => ({ ...r })) });
form.settings.reminder_offsets = [...(form.settings.reminder_offsets || [])];
const save = () => form.transform((d) => ({ ...d, _method: 'post' })).post(route('projects.update', props.project.id), { forceFormData: true, preserveScroll: true });
const toggleUnit = (u) => router.patch(route('units.update', [props.project.id, u.id]), { is_active: !u.is_active }, { preserveScroll: true });
const toggleModule = (u, k) => router.patch(route('units.update', [props.project.id, u.id]), { modules: u.modules?.includes(k) ? u.modules.filter((x) => x !== k) : [...(u.modules || []), k] }, { preserveScroll: true });
const newUnit = useForm({ title: '', color: '#8b7bff', stages: ['production'] });
const offsetLabel = (m) => (m >= 1440 ? fa(m / 1440) + ' روز' : m >= 60 ? fa(m / 60) + ' ساعت' : fa(m) + ' دقیقه');
const newOffset = ref(30);
</script>
<template>
    <Head title="تنظیمات پروژه" />
    <AppLayout title="تنظیمات پروژه">
        <Tabs v-model="tab" :tabs="[{ key: 'general', label: 'عمومی', icon: 'settings' }, { key: 'units', label: 'واحدها و ماژول‌ها', icon: 'layers' }, { key: 'approvals', label: 'تأییدکننده‌ها', icon: 'stamp' }, { key: 'calltime', label: 'آفیش و ردیابی', icon: 'clock' }]" class="mb-6" />
        <form v-if="tab !== 'units'" @submit.prevent="save" class="glass max-w-3xl space-y-4 p-6">
            <template v-if="tab === 'general'">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">نام</label><input v-model="form.title" class="input" /></div>
                    <div><label class="label">مرحله‌ی فعلی</label><select v-model="form.stage" class="input"><option value="pre">پیش‌تولید</option><option value="production">تولید</option><option value="post">پس‌تولید</option><option value="release">پخش</option><option value="done">پایان‌یافته</option></select></div>
                    <div><label class="label">نوع</label><select v-model="form.type" class="input"><option value="feature">سینمایی</option><option value="series">سریال</option><option value="short">کوتاه</option><option value="documentary">مستند</option><option value="commercial">تبلیغاتی</option></select></div>
                    <div><label class="label">پوستر / کاور</label><input type="file" accept="image/*" class="text-sm" @change="form.cover = $event.target.files[0]" /></div>
                    <div><label class="label">شروع</label><input v-model="form.starts_on" type="date" class="input" /></div>
                    <div><label class="label">پایان</label><input v-model="form.ends_on" type="date" class="input" /></div>
                </div>
                <div><label class="label">لاگ‌لاین</label><textarea v-model="form.logline" rows="3" class="input"></textarea></div>
            </template>
            <template v-if="tab === 'approvals'">
                <p class="text-sm text-ink-400">برای هر نوع درخواست، بازبین و تأییدکننده‌ی نهایی را تعیین کنید. زنجیره: عضو ← سرپرست زیرگروه ← سرپرست واحد ← بازبین ← تأیید نهایی.</p>
                <div v-for="r in form.request_types" :key="r.id" class="grid items-center gap-3 rounded-xl bg-white/[.03] p-3 sm:grid-cols-3">
                    <p class="font-medium">{{ r.title }}</p>
                    <select v-model="r.review_role" class="input"><option v-for="x in roles" :key="x.key" :value="x.key">بازبین: {{ x.label }}</option></select>
                    <select v-model="r.final_approver" class="input"><option v-for="x in roles" :key="x.key" :value="x.key">نهایی: {{ x.label }}</option></select>
                </div>
            </template>
            <template v-if="tab === 'calltime'">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="label">شروع ردیابی (دقیقه قبل از آفیش)</label><input v-model.number="form.settings.tracking_before_minutes" type="number" class="input" /></div>
                    <div><label class="label">پایان ردیابی (دقیقه بعد از آفیش)</label><input v-model.number="form.settings.tracking_after_minutes" type="number" class="input" /></div>
                    <div><label class="label">شعاع ژئوفنس (متر)</label><input v-model.number="form.settings.geofence_radius_m" type="number" class="input" /></div>
                    <div><label class="label">مهلت تأیید آفیش (دقیقه)</label><input v-model.number="form.settings.confirm_deadline_minutes" type="number" class="input" /></div>
                </div>
                <div><label class="label">یادآوری‌ها قبل از آفیش</label>
                    <div class="flex flex-wrap items-center gap-2"><span v-for="(o, i) in form.settings.reminder_offsets" :key="i" class="chip">{{ offsetLabel(o) }} قبل<button type="button" @click="form.settings.reminder_offsets.splice(i, 1)"><Icon name="x" :size="12" /></button></span>
                        <input v-model.number="newOffset" type="number" class="input !w-24" /><button type="button" class="btn-ghost btn-sm" @click="form.settings.reminder_offsets.push(newOffset)">افزودن (دقیقه)</button></div></div>
                <div><label class="label">کانال‌های یادآوری</label><div class="flex gap-4 text-sm"><label v-for="(l, c) in { push: 'نوتیفیکیشن', sms: 'پیامک', in_app: 'داخل برنامه', chat: 'پیام‌رسان' }" :key="c" class="flex items-center gap-2"><input type="checkbox" :value="c" v-model="form.settings.reminder_channels" />{{ l }}</label></div></div>
                <p class="rounded-xl bg-white/[.03] p-3 text-xs text-ink-400">موقعیت عوامل فقط در همین بازه و با رضایت خودشان ثبت می‌شود؛ بیرون از بازه هیچ داده‌ای جمع نمی‌شود.</p>
            </template>
            <button class="btn-primary" :disabled="form.processing">ذخیره‌ی تنظیمات</button>
        </form>
        <div v-else class="space-y-6">
            <div class="glass overflow-x-auto"><table class="table-cine"><thead><tr><th>واحد</th><th>فعال</th><th>ماژول‌های اختصاصی</th></tr></thead>
                <tbody><tr v-for="u in allUnits" :key="u.id"><td><span class="ml-2 inline-block size-2.5 rounded-full" :style="{ background: u.color }"></span>{{ u.title }}</td>
                    <td><button class="rounded-full px-3 py-1 text-xs" :class="u.is_active ? 'bg-emerald-400/15 text-emerald-300' : 'bg-white/5 text-ink-500'" @click="toggleUnit(u)">{{ u.is_active ? 'فعال' : 'غیرفعال' }}</button></td>
                    <td><div class="flex flex-wrap gap-1"><button v-for="m in modules" :key="m.key" class="rounded-full border px-2 py-0.5 text-[11px]" :class="u.modules?.includes(m.key) ? 'border-gold-400/40 bg-gold-400/10 text-gold-200' : 'border-white/5 text-ink-500 hover:text-ink-300'" @click="toggleModule(u, m.key)">{{ m.title }}</button></div></td></tr></tbody></table></div>
            <form @submit.prevent="newUnit.post(route('units.store', project.id))" class="glass flex flex-wrap items-end gap-3 p-5">
                <div class="flex-1"><label class="label">واحد سفارشی جدید</label><input v-model="newUnit.title" class="input" placeholder="مثلاً واحد پهپاد" /></div>
                <input v-model="newUnit.color" type="color" class="h-11 w-14 rounded-xl bg-transparent" />
                <select v-model="newUnit.stages" multiple class="input !w-40"><option value="pre">پیش‌تولید</option><option value="production">تولید</option><option value="post">پس‌تولید</option></select>
                <button class="btn-primary">افزودن واحد</button>
            </form>
        </div>
    </AppLayout>
</template>
