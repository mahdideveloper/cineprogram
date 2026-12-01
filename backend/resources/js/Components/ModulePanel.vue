<script setup>
// Renders a config-driven unit module (camera reports, props list, casting...) as a table + form.
import { useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Modal from './Modal.vue';
import Icon from './Icon.vue';
import Status from './Status.vue';
import FileDrop from './FileDrop.vue';
import Empty from './Empty.vue';
import { fa, jdate, num } from '@/lib/fa';
const props = defineProps({ projectId: Number, unitId: Number, def: Object, data: Object });
const show = ref(false);
const blank = () => ({ title: '', status: 'open', fields: Object.fromEntries(Object.keys(props.def.fields).map((k) => [k, props.def.fields[k].type === 'bool' ? false : null])), files: [] });
const form = useForm(blank());
const statuses = { open: 'باز', in_progress: 'در حال انجام', ready: 'آماده', closed: 'بسته' };
const sceneLabel = (id) => { const s = props.data.scenes.find((x) => x.id === +id); return s ? `سکانس ${fa(s.number)}` : ''; };
const memberLabel = (id) => props.data.members.find((x) => x.member_id === +id)?.name || '';
const fmt = (k, v) => {
    const f = props.def.fields[k]; if (v === null || v === undefined || v === '') return '—';
    return { scene: sceneLabel, member: memberLabel, date: jdate, number: num, rating: (x) => '★'.repeat(x) + '☆'.repeat(5 - x), bool: (x) => (x ? '✔' : '—') }[f.type]?.(v) ?? fa(v);
};
const save = () => form.transform(({ fields, ...d }) => ({ ...d, data: fields })).post(route('modules.store', [props.projectId, props.unitId, props.data.module]), { forceFormData: true, preserveScroll: true, onSuccess: () => { show.value = false; form.defaults(blank()); form.reset(); } });
</script>
<template>
    <div>
        <div class="mb-4 flex items-center justify-between"><h3 class="flex items-center gap-2 text-lg font-bold"><Icon :name="def.icon" />{{ def.title }}</h3><button class="btn-primary" @click="show = true"><Icon name="plus" :size="16" />مورد جدید</button></div>
        <Empty v-if="!data.records.length" :icon="def.icon" :title="`هنوز ${def.title} ثبت نشده`" />
        <div v-else class="glass overflow-x-auto">
            <table class="table-cine">
                <thead><tr><th>عنوان</th><th v-for="c in def.columns" :key="c">{{ def.fields[c].label }}</th><th>وضعیت</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="r in data.records" :key="r.id">
                        <td class="font-medium">{{ r.title }} <span v-if="r.media.length" class="text-ink-500">📎{{ fa(r.media.length) }}</span></td>
                        <td v-for="c in def.columns" :key="c" class="text-ink-300">{{ fmt(c, r.data[c]) }}</td>
                        <td><Status :value="r.status" :label="statuses[r.status]" /></td>
                        <td><Link :href="route('modules.show', [projectId, r.id])" class="text-xs text-gold-300">جزئیات</Link></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Modal :show="show" :title="def.title + ' — مورد جدید'" wide @close="show = false">
            <form @submit.prevent="save" class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">عنوان</label><input v-model="form.title" class="input" /><p v-if="form.errors.title" class="text-xs text-rose-300">{{ form.errors.title }}</p></div>
                <div v-for="(f, k) in def.fields" :key="k" :class="f.type === 'textarea' ? 'sm:col-span-2' : ''">
                    <label class="label">{{ f.label }}</label>
                    <textarea v-if="f.type === 'textarea'" v-model="form.fields[k]" rows="3" class="input"></textarea>
                    <select v-else-if="f.type === 'select'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="o in f.options" :key="o">{{ o }}</option></select>
                    <select v-else-if="f.type === 'scene'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="s in data.scenes" :key="s.id" :value="s.id">سکانس {{ fa(s.number) }} {{ s.heading }}</option></select>
                    <select v-else-if="f.type === 'member'" v-model="form.fields[k]" class="input"><option :value="null">—</option><option v-for="m in data.members" :key="m.member_id" :value="m.member_id">{{ m.name }}</option></select>
                    <div v-else-if="f.type === 'rating'" class="flex gap-1 text-2xl" dir="ltr"><button v-for="n in 5" :key="n" type="button" @click="form.fields[k] = n" :class="n <= (form.fields[k] || 0) ? 'text-gold-400' : 'text-ink-600'">★</button></div>
                    <label v-else-if="f.type === 'bool'" class="flex items-center gap-2 pt-2 text-sm"><input type="checkbox" v-model="form.fields[k]" />بله</label>
                    <input v-else v-model="form.fields[k]" :type="{ number: 'number', date: 'date', time: 'time' }[f.type] || 'text'" class="input" />
                </div>
                <div><label class="label">وضعیت</label><select v-model="form.status" class="input"><option v-for="(l, k) in statuses" :key="k" :value="k">{{ l }}</option></select></div>
                <div class="sm:col-span-2"><FileDrop v-model="form.files" /></div>
                <button class="btn-primary sm:col-span-2" :disabled="form.processing">ثبت</button>
            </form>
        </Modal>
    </div>
</template>
