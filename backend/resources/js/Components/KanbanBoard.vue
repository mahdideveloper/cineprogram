<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Avatar from './Avatar.vue';
import Icon from './Icon.vue';
import Modal from './Modal.vue';
import { jshort } from '@/lib/fa';
const props = defineProps({ data: Object });
const cols = ref(JSON.parse(JSON.stringify(props.data.columns)));
watch(() => props.data, (d) => (cols.value = JSON.parse(JSON.stringify(d.columns))), { deep: true });
const dragging = ref(null), overCol = ref(null);
const pri = { urgent: 'border-r-rose-400', high: 'border-r-amber-400', normal: 'border-r-sky-400/60', low: 'border-r-white/10' };
const priLabel = { urgent: 'فوری', high: 'زیاد', normal: 'معمولی', low: 'کم' };
const drop = (col, index = col.tasks.length) => {
    const t = dragging.value; if (!t) return;
    cols.value.forEach((c) => (c.tasks = c.tasks.filter((x) => x.id !== t.id)));
    col.tasks.splice(index, 0, t);
    router.patch(route('tasks.update', t.id), { board_column_id: col.id, sort: index }, { preserveScroll: true, preserveState: true });
    dragging.value = null; overCol.value = null;
};
const show = ref(false), editing = ref(null);
const form = useForm({ title: '', description: '', priority: 'normal', assignee_id: null, starts_on: '', due_on: '', board_column_id: null, on_gantt: false, is_milestone: false, points: null });
const openNew = (col) => { editing.value = null; form.reset(); form.board_column_id = col.id; show.value = true; };
const openEdit = (t) => { editing.value = t; Object.assign(form, { title: t.title, description: t.description || '', priority: t.priority, assignee_id: t.assignee?.member_id || null, starts_on: t.starts_on || '', due_on: t.due_on || '', on_gantt: t.on_gantt, is_milestone: t.is_milestone, points: t.points }); show.value = true; };
const save = () => {
    const opts = { preserveScroll: true, onSuccess: () => (show.value = false) };
    editing.value ? form.patch(route('tasks.update', editing.value.id), opts) : form.post(route('tasks.store', props.data.board.id), opts);
};
const remove = () => router.delete(route('tasks.destroy', editing.value.id), { preserveScroll: true, onSuccess: () => (show.value = false) });
</script>
<template>
    <div class="flex gap-4 overflow-x-auto pb-4">
        <div v-for="col in cols" :key="col.id" class="w-72 shrink-0 rounded-2xl border border-white/5 bg-white/[.02] p-3 transition" :class="overCol === col.id ? 'border-gold-400/40 bg-gold-400/5' : ''"
            @dragover.prevent="overCol = col.id" @dragleave="overCol = null" @drop="drop(col)">
            <div class="mb-3 flex items-center justify-between px-1"><p class="text-sm font-bold">{{ col.title }} <span class="text-ink-500">{{ col.tasks.length }}</span></p>
                <button class="rounded-lg p-1 text-ink-400 hover:bg-white/5" @click="openNew(col)"><Icon name="plus" :size="16" /></button></div>
            <div class="min-h-16 space-y-2">
                <div v-for="(t, i) in col.tasks" :key="t.id" draggable="true" @dragstart="dragging = t" @drop.stop="drop(col, i)" @dragover.prevent @click="openEdit(t)"
                    class="cursor-grab rounded-xl border border-r-4 border-white/5 bg-ink-850 p-3 shadow-lg transition hover:-translate-y-0.5 hover:border-white/10 active:cursor-grabbing" :class="pri[t.priority]">
                    <p class="text-sm font-medium leading-6"><span v-if="t.is_milestone">◆ </span>{{ t.title }}</p>
                    <div class="mt-2 flex items-center gap-2 text-[11px] text-ink-400">
                        <span v-if="t.due_on" :class="t.overdue ? 'text-rose-300' : ''"><Icon name="calendar" :size="12" class="inline" /> {{ jshort(t.due_on) }}</span>
                        <span v-if="t.comments_count">💬 {{ t.comments_count }}</span>
                        <span class="flex-1"></span><Avatar v-if="t.assignee" :user="t.assignee" :size="22" />
                    </div>
                </div>
            </div>
        </div>
    </div>
    <Modal :show="show" :title="editing ? 'ویرایش کار' : 'کار جدید'" @close="show = false">
        <form @submit.prevent="save" class="space-y-3">
            <input v-model="form.title" class="input" placeholder="عنوان کار" />
            <textarea v-model="form.description" class="input" rows="3" placeholder="توضیحات"></textarea>
            <div class="grid grid-cols-2 gap-3">
                <select v-model="form.priority" class="input"><option v-for="(l, k) in priLabel" :key="k" :value="k">اولویت {{ l }}</option></select>
                <select v-model="form.assignee_id" class="input"><option :value="null">بدون مسئول</option><option v-for="m in data.members" :key="m.member_id" :value="m.member_id">{{ m.name }} — {{ m.title }}</option></select>
                <label class="text-xs text-ink-400">شروع<input v-model="form.starts_on" type="date" class="input mt-1" /></label>
                <label class="text-xs text-ink-400">موعد<input v-model="form.due_on" type="date" class="input mt-1" /></label>
            </div>
            <div class="flex gap-4 text-sm"><label class="flex items-center gap-2"><input type="checkbox" v-model="form.on_gantt" />نمایش در گانت</label><label class="flex items-center gap-2"><input type="checkbox" v-model="form.is_milestone" />نقطه‌ی عطف</label></div>
            <div class="flex gap-2 pt-2"><button class="btn-primary flex-1" :disabled="form.processing">ذخیره</button><button v-if="editing" type="button" class="btn-danger" @click="remove">حذف</button></div>
        </form>
    </Modal>
</template>
