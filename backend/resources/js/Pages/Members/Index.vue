<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import { fa, ago } from '@/lib/fa';
const props = defineProps({ project: Object, units: Array, invitations: Array, accessRoles: Array, canManage: Boolean });
const q = ref(''), show = ref(false);
const form = useForm({ phone: '', name: '', unit_id: null, sub_group_id: null, project_role_id: null, access_role: 'member', title: '' });
const unit = computed(() => props.units.find((u) => u.id === form.unit_id));
const filtered = computed(() => props.units.map((u) => ({ ...u, members: u.members.filter((m) => !q.value || m.name?.includes(q.value) || m.title?.includes(q.value)) })).filter((u) => u.members.length || !q.value));
const invite = (u) => { form.reset(); form.unit_id = u?.id ?? props.units.find((x) => x.can_invite)?.id; show.value = true; };
const pickRole = () => { const r = unit.value?.roles.find((x) => x.id === form.project_role_id); if (r) { form.sub_group_id = r.sub_group_id; if (r.level === 1 && props.canManage) form.access_role = 'unit_head'; else if (r.level === 2) form.access_role = 'subgroup_head'; } };
const submit = () => form.post(route('members.store', props.project.id), { preserveScroll: true, onSuccess: () => (show.value = false) });
const total = computed(() => new Set(props.units.flatMap((u) => u.members.map((m) => m.user_id))).size);
</script>
<template>
    <Head title="عوامل" />
    <AppLayout title="عوامل پروژه">
        <template #actions><button v-if="units.some((u) => u.can_invite)" class="btn-primary" @click="invite()"><Icon name="plus" :size="16" />دعوت عضو</button></template>
        <div class="mb-6 flex flex-wrap items-center gap-3">
            <div class="relative flex-1"><Icon name="search" class="absolute top-3 right-3 text-ink-500" /><input v-model="q" class="input !pr-10" placeholder="جستجوی نام یا نقش…" /></div>
            <span class="chip">{{ fa(total) }} نفر در {{ fa(units.length) }} واحد</span>
        </div>
        <p class="mb-4 rounded-xl border border-white/5 bg-white/[.02] px-4 py-2.5 text-xs text-ink-400">🔒 شماره‌ی تلفن و ایمیل اعضا به هیچ‌کس نمایش داده نمی‌شود؛ ارتباط فقط از طریق پیام‌رسان داخلی است.</p>

        <div v-if="invitations.length" class="glass mb-6 p-5">
            <h3 class="mb-3 font-bold">دعوت‌های در انتظار</h3>
            <div class="flex flex-wrap gap-2"><span v-for="i in invitations" :key="i.id" class="chip">{{ i.name || 'بی‌نام' }} · {{ ago(i.created_at) }}
                <button v-if="canManage" @click="router.delete(route('invitations.cancel', [project.id, i.id]), { preserveScroll: true })"><Icon name="x" :size="12" /></button></span></div>
        </div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <section v-for="u in filtered" :key="u.id" class="glass overflow-hidden">
                <div class="flex items-center gap-2 border-b border-white/5 px-4 py-3" :style="{ background: `linear-gradient(90deg, transparent, ${u.color}22)` }">
                    <span class="size-2.5 rounded-full" :style="{ background: u.color }"></span><h3 class="flex-1 font-bold">{{ u.title }}</h3>
                    <button v-if="u.can_invite" class="rounded-lg p-1 text-ink-400 hover:text-gold-300" @click="invite(u)"><Icon name="plus" :size="16" /></button>
                </div>
                <div class="space-y-1 p-2">
                    <div v-for="m in u.members" :key="m.member_id" class="flex items-center gap-3 rounded-xl p-2 hover:bg-white/[.03]">
                        <Avatar :user="m" :size="34" />
                        <div class="min-w-0 flex-1"><p class="truncate text-sm">{{ m.name }} <span v-if="m.level === 1" class="text-gold-300">★</span></p><p class="truncate text-[11px] text-ink-400">{{ m.title }}</p></div>
                        <Link v-if="m.user_id !== $page.props.auth.user.id" :href="route('chat.direct', [project.id, m.member_id])" method="post" as="button" class="rounded-lg p-1.5 text-ink-500 hover:text-gold-300"><Icon name="chat" :size="15" /></Link>
                        <button v-if="u.can_invite && m.user_id !== $page.props.auth.user.id" class="rounded-lg p-1.5 text-ink-500 hover:text-rose-300" @click="confirm('از این واحد حذف شود؟') && router.delete(route('members.destroy', [project.id, m.member_id]), { preserveScroll: true })"><Icon name="trash" :size="15" /></button>
                    </div>
                    <p v-if="!u.members.length" class="p-3 text-xs text-ink-500">هنوز عضوی ندارد.</p>
                </div>
            </section>
        </div>

        <Modal :show="show" title="دعوت عضو به پروژه" @close="show = false">
            <form @submit.prevent="submit" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <input v-model="form.phone" dir="ltr" class="input" placeholder="09xxxxxxxxx" />
                    <input v-model="form.name" class="input" placeholder="نام" />
                </div>
                <p v-if="form.errors.phone" class="text-xs text-rose-300">{{ form.errors.phone }}</p>
                <select v-model="form.unit_id" class="input"><option v-for="u in units.filter((x) => x.can_invite)" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                <select v-model="form.project_role_id" class="input" @change="pickRole"><option :value="null">نقش در واحد…</option>
                    <option v-for="r in unit?.roles || []" :key="r.id" :value="r.id">{{ r.title }} {{ r.level === 1 ? '(سرپرست واحد)' : r.level === 2 ? '(سرپرست زیرگروه)' : '' }}</option></select>
                <select v-model="form.access_role" class="input"><option v-for="r in accessRoles.filter((x) => canManage || ['member', 'subgroup_head', 'actor'].includes(x.key))" :key="r.key" :value="r.key">سطح دسترسی: {{ r.label }}</option></select>
                <p class="text-[11px] text-ink-400">اگر این شماره قبلاً در سینه‌پروگرام ثبت‌نام کرده باشد، مستقیم به پروژه اضافه می‌شود؛ وگرنه لینک دعوت پیامک می‌شود.</p>
                <button class="btn-primary w-full" :disabled="form.processing">ارسال دعوت</button>
            </form>
        </Modal>
    </AppLayout>
</template>
