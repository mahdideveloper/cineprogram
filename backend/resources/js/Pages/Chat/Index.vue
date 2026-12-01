<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import ChatPanel from '@/Components/ChatPanel.vue';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import { fa, ago } from '@/lib/fa';
const props = defineProps({ project: Object, conversations: Array, activeId: Number, directory: Array });
const active = ref(props.activeId);
const current = computed(() => props.conversations.find((c) => c.id === active.value));
const q = ref(''), newDm = ref(false), newGroup = ref(false), mobileList = ref(!props.activeId);
const group = useForm({ title: '', member_ids: [] });
const filtered = computed(() => props.directory.filter((m) => !q.value || m.name.includes(q.value) || (m.title || '').includes(q.value) || (m.unit || '').includes(q.value)));
const typeIcon = { project: 'film', unit: 'layers', cross_unit: 'users', direct: 'chat' };
const open = (c) => { active.value = c.id; c.unread = 0; mobileList.value = false; history.replaceState(null, '', route('chat.index', props.project.id) + '?c=' + c.id); };
</script>
<template>
    <Head title="پیام‌رسان" />
    <AppLayout title="پیام‌رسان" wide>
        <div class="glass flex h-[calc(100vh-9rem)] overflow-hidden">
            <aside class="w-full shrink-0 border-l border-white/5 sm:w-80" :class="mobileList ? 'block' : 'hidden sm:block'">
                <div class="flex gap-2 border-b border-white/5 p-3">
                    <button class="btn-ghost btn-sm flex-1" @click="newDm = true"><Icon name="chat" :size="14" />پیام خصوصی</button>
                    <button class="btn-ghost btn-sm flex-1" @click="newGroup = true"><Icon name="users" :size="14" />گروه جدید</button>
                </div>
                <div class="h-[calc(100%-3.5rem)] overflow-y-auto">
                    <button v-for="c in conversations" :key="c.id" @click="open(c)" class="flex w-full items-center gap-3 border-b border-white/[.03] px-3 py-3 text-start transition" :class="active === c.id ? 'bg-gold-400/10' : 'hover:bg-white/[.03]'">
                        <Avatar v-if="c.avatar" :user="c.avatar" :size="44" />
                        <div v-else class="grid size-11 shrink-0 place-items-center rounded-full" :style="{ background: (c.color || '#8b7bff') + '33', color: c.color || '#8b7bff' }"><Icon :name="typeIcon[c.type]" /></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2"><p class="truncate text-sm font-bold">{{ c.title }}</p><span class="shrink-0 text-[10px] text-ink-500">{{ c.last ? ago(c.last.at) : '' }}</span></div>
                            <div class="flex items-center justify-between gap-2"><p class="truncate text-xs text-ink-400"><span v-if="c.last && c.type !== 'direct'">{{ c.last.sender }}: </span>{{ c.last?.body || c.subtitle }}</p>
                                <span v-if="c.unread" class="grid min-w-5 place-items-center rounded-full bg-gold-400 px-1.5 text-[10px] font-bold text-ink-950">{{ fa(c.unread) }}</span></div>
                        </div>
                    </button>
                </div>
            </aside>
            <section class="min-w-0 flex-1 flex-col" :class="mobileList ? 'hidden sm:flex' : 'flex'">
                <template v-if="current">
                    <header class="flex items-center gap-3 border-b border-white/5 px-4 py-3">
                        <button class="sm:hidden" @click="mobileList = true"><Icon name="chevron" class="rotate-180" /></button>
                        <Avatar v-if="current.avatar" :user="current.avatar" :size="36" />
                        <div class="flex-1"><p class="font-bold">{{ current.title }}</p><p class="text-[11px] text-ink-400">{{ current.subtitle }} · {{ fa(current.members_count) }} عضو</p></div>
                    </header>
                    <div class="min-h-0 flex-1"><ChatPanel :key="current.id" :project-id="project.id" :conversation-id="current.id" :units="project.units" /></div>
                </template>
                <div v-else class="grid flex-1 place-items-center text-ink-500">یک گفتگو را انتخاب کنید</div>
            </section>
        </div>

        <Modal :show="newDm" title="پیام خصوصی به…" @close="newDm = false">
            <input v-model="q" class="input mb-3" placeholder="جستجوی نام، نقش یا واحد" />
            <div class="max-h-96 space-y-1 overflow-y-auto">
                <button v-for="m in filtered" :key="m.member_id" class="flex w-full items-center gap-3 rounded-xl p-2 text-start hover:bg-white/5" @click="router.post(route('chat.direct', [project.id, m.member_id]))">
                    <Avatar :user="m" :size="36" /><div><p class="text-sm">{{ m.name }}</p><p class="text-[11px] text-ink-400">{{ m.title }} · {{ m.unit }}</p></div></button>
            </div>
        </Modal>
        <Modal :show="newGroup" title="گروه بین‌واحدی جدید" @close="newGroup = false">
            <form @submit.prevent="group.post(route('chat.group', project.id))" class="space-y-3">
                <input v-model="group.title" class="input" placeholder="نام گروه (مثلاً هماهنگی صحنه‌ی تصادف)" />
                <input v-model="q" class="input" placeholder="جستجوی اعضا" />
                <div class="max-h-72 space-y-1 overflow-y-auto">
                    <label v-for="m in filtered" :key="m.member_id" class="flex items-center gap-3 rounded-xl p-2 hover:bg-white/5"><input type="checkbox" :value="m.member_id" v-model="group.member_ids" /><Avatar :user="m" :size="28" /><span class="text-sm">{{ m.name }}</span><span class="text-[11px] text-ink-400">{{ m.unit }}</span></label>
                </div>
                <button class="btn-primary w-full" :disabled="!group.title || !group.member_ids.length">ساخت گروه ({{ fa(group.member_ids.length) }} نفر)</button>
            </form>
        </Modal>
    </AppLayout>
</template>
