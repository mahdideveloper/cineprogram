<script setup>
// Telegram-like conversation view. Live via Reverb when available, otherwise polls every 4s.
import { ref, onMounted, onBeforeUnmount, nextTick, watch, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { get, post, patch, del } from '@/lib/http';
import { useEcho } from '@/lib/echo';
import Avatar from './Avatar.vue';
import Icon from './Icon.vue';
import Modal from './Modal.vue';
import { fa, time, jshort } from '@/lib/fa';

const props = defineProps({ projectId: Number, conversationId: Number, units: { type: Array, default: () => [] } });
const page = usePage();
const messages = ref([]), pinned = ref([]), members = ref([]), me = ref(null), moderator = ref(false), mutedUntil = ref(null);
const body = ref(''), files = ref([]), replyTo = ref(null), sending = ref(false), loadingOld = ref(false), error = ref('');
const list = ref(null), fileInput = ref(null);
const ticketModal = ref(null), ticketTitle = ref(''), ticketUnit = ref(null), ticketPriority = ref('normal');
const recording = ref(false); let recorder, chunks = [];
let poll, channel;

const url = (n, id = props.conversationId) => route(n, [props.projectId, id]);
const scrollDown = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
const upsert = (m) => { const i = messages.value.findIndex((x) => x.id === m.id); i >= 0 ? (messages.value[i] = m) : messages.value.push(m); };

async function load() {
    const d = await get(url('chat.messages'));
    messages.value = d.messages; pinned.value = d.pinned; members.value = d.members; me.value = d.me; moderator.value = d.moderator; mutedUntil.value = d.muted_until;
    scrollDown();
}
async function loadNew() {
    const last = messages.value.at(-1)?.id || 0;
    const d = await get(url('chat.messages') + '?after=' + last);
    if (d.messages.length) { d.messages.forEach(upsert); scrollDown(); }
}
async function loadOld() {
    if (loadingOld.value || !messages.value.length) return;
    loadingOld.value = true;
    const h = list.value.scrollHeight;
    const d = await get(url('chat.messages') + '?before=' + messages.value[0].id);
    messages.value = [...d.messages, ...messages.value];
    nextTick(() => (list.value.scrollTop = list.value.scrollHeight - h));
    loadingOld.value = false;
}
function subscribe() {
    const echo = useEcho(page.props.app.reverb);
    if (echo) {
        channel = echo.private('conversation.' + props.conversationId).listen('.message', (e) => {
            if (e.action === 'deleted') upsert({ ...e.message, deleted: true }); else upsert(e.message);
            scrollDown();
        });
    } else poll = setInterval(loadNew, 4000);
}
function unsubscribe() { clearInterval(poll); if (channel) { useEcho(page.props.app.reverb)?.leave('conversation.' + props.conversationId); channel = null; } }

async function send(extra = {}) {
    if (!body.value.trim() && !files.value.length && !extra.files) return;
    sending.value = true; error.value = '';
    const fd = new FormData();
    if (body.value.trim()) fd.append('body', body.value.trim());
    if (replyTo.value) fd.append('reply_to_id', replyTo.value.id);
    members.value.filter((m) => body.value.includes('@' + m.name)).forEach((m) => fd.append('mentions[]', m.member_id));
    (extra.files || files.value).forEach((f) => fd.append('files[]', f));
    if (extra.voice) fd.append('voice', 1);
    try { const d = await post(url('chat.send'), fd); upsert(d.message); body.value = ''; files.value = []; replyTo.value = null; scrollDown(); }
    catch (e) { error.value = e.message; }
    sending.value = false;
}
async function toggleRecord() {
    if (recording.value) { recorder.stop(); return; }
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    recorder = new MediaRecorder(stream); chunks = [];
    recorder.ondataavailable = (e) => chunks.push(e.data);
    recorder.onstop = () => { stream.getTracks().forEach((t) => t.stop()); recording.value = false; send({ files: [new File(chunks, 'voice.webm', { type: 'audio/webm' })], voice: true }); };
    recorder.start(); recording.value = true;
}
const remove = async (m) => { const d = await del(route('chat.destroy', [props.projectId, m.id])); upsert(d.message); };
const pin = async (m) => { const d = await patch(route('chat.update', [props.projectId, m.id]), { pinned: !m.pinned }); upsert(d.message); load(); };
const edit = async (m) => { const b = prompt('ویرایش پیام', m.body); if (b) { const d = await patch(route('chat.update', [props.projectId, m.id]), { body: b }); upsert(d.message); } };
const mute = async (m) => { await post(url('chat.mute'), { member_id: m.sender.member_id, minutes: 60 }); alert('ارسال پیام این فرد برای یک ساعت بسته شد.'); };
const makeTicket = () => router.post(route('chat.ticket', [props.projectId, ticketModal.value.id]), { title: ticketTitle.value, target_unit_id: ticketUnit.value, priority: ticketPriority.value });

const grouped = computed(() => {
    const out = []; let day = null;
    messages.value.forEach((m, i) => {
        const d = new Date(m.created_at).toDateString();
        if (d !== day) { out.push({ divider: jshort(m.created_at), key: 'd' + m.id }); day = d; }
        const prev = messages.value[i - 1];
        out.push({ ...m, key: m.id, mine: m.sender?.user_id === page.props.auth.user.id, cont: prev && prev.sender?.user_id === m.sender?.user_id && new Date(m.created_at) - new Date(prev.created_at) < 300000 });
    });
    return out;
});

onMounted(async () => { await load(); subscribe(); });
watch(() => props.conversationId, async () => { unsubscribe(); messages.value = []; await load(); subscribe(); });
onBeforeUnmount(unsubscribe);
</script>

<template>
    <div class="flex h-full flex-col">
        <div v-if="pinned.length" class="flex items-center gap-2 border-b border-white/5 bg-gold-400/5 px-4 py-2 text-xs"><Icon name="pin" :size="14" class="text-gold-300" /><b>{{ pinned[0].sender }}:</b><span class="truncate text-ink-300">{{ pinned[0].body }}</span></div>
        <div ref="list" class="flex-1 space-y-1 overflow-y-auto px-3 py-4 sm:px-6" @scroll="$event.target.scrollTop < 40 && loadOld()">
            <template v-for="m in grouped" :key="m.key">
                <div v-if="m.divider" class="my-4 text-center"><span class="chip">{{ m.divider }}</span></div>
                <div v-else class="group flex items-end gap-2" :class="[m.mine ? 'flex-row-reverse' : '', m.cont ? '' : 'mt-3']">
                    <div class="w-8 shrink-0"><Avatar v-if="!m.cont && !m.mine" :user="m.sender" :size="32" /></div>
                    <div class="max-w-[78%] rounded-2xl px-3.5 py-2 shadow" :class="m.mine ? 'rounded-bl-sm bg-gradient-to-br from-gold-400/25 to-rose-400/15 border border-gold-400/20' : 'rounded-br-sm bg-ink-800 border border-white/5'">
                        <p v-if="!m.cont && !m.mine" class="mb-0.5 text-[11px] font-bold" :style="{ color: `hsl(${(m.sender?.user_id * 47) % 360} 70% 70%)` }">{{ m.sender?.name }} <span class="font-normal text-ink-500">· {{ m.sender?.title }} · {{ m.sender?.unit }}</span></p>
                        <div v-if="m.reply_to" class="mb-1 rounded-lg border-r-2 border-gold-400 bg-black/20 px-2 py-1 text-[11px]"><b>{{ m.reply_to.sender }}</b><p class="truncate text-ink-300">{{ m.reply_to.body }}</p></div>
                        <p v-if="m.deleted" class="text-xs italic text-ink-500">این پیام حذف شد</p>
                        <template v-else>
                            <div v-for="f in m.media" :key="f.id" class="mb-1">
                                <a v-if="f.kind === 'image'" :href="f.url" target="_blank"><img :src="f.thumb_url" class="max-h-72 rounded-xl" /></a>
                                <video v-else-if="f.kind === 'video'" :src="f.url" controls class="max-h-72 rounded-xl"></video>
                                <audio v-else-if="f.kind === 'audio'" :src="f.url" controls class="w-60"></audio>
                                <a v-else :href="f.url" target="_blank" class="flex items-center gap-2 rounded-lg bg-black/20 px-3 py-2 text-xs"><Icon name="paperclip" :size="14" />{{ f.name }}</a>
                            </div>
                            <p v-if="m.body" class="whitespace-pre-line text-sm leading-7">{{ m.body }}</p>
                        </template>
                        <div class="mt-0.5 flex items-center justify-end gap-1.5 text-[10px] text-ink-400">
                            <span v-if="m.ticket_id" class="text-sky-300">🎫 تیکت شد</span><span v-if="m.pinned">📌</span><span v-if="m.edited">ویرایش‌شده</span>{{ time(m.created_at) }}
                        </div>
                    </div>
                    <div v-if="!m.deleted" class="flex gap-0.5 opacity-0 transition group-hover:opacity-100">
                        <button class="rounded p-1 text-ink-400 hover:text-gold-300" title="پاسخ" @click="replyTo = m"><Icon name="arrow" :size="14" /></button>
                        <button class="rounded p-1 text-ink-400 hover:text-sky-300" title="تبدیل به تیکت" @click="ticketModal = m; ticketTitle = (m.body || '').slice(0, 80)"><Icon name="ticket" :size="14" /></button>
                        <button v-if="m.mine" class="rounded p-1 text-ink-400 hover:text-gold-300" title="ویرایش" @click="edit(m)"><Icon name="edit" :size="14" /></button>
                        <button v-if="moderator" class="rounded p-1 text-ink-400 hover:text-gold-300" title="سنجاق" @click="pin(m)"><Icon name="pin" :size="14" /></button>
                        <button v-if="moderator && !m.mine" class="rounded p-1 text-ink-400 hover:text-amber-300" title="سکوت یک‌ساعته" @click="mute(m)"><Icon name="bell" :size="14" /></button>
                        <button v-if="m.mine || moderator" class="rounded p-1 text-ink-400 hover:text-rose-300" title="حذف" @click="remove(m)"><Icon name="trash" :size="14" /></button>
                    </div>
                </div>
            </template>
            <p v-if="!messages.length" class="py-16 text-center text-sm text-ink-500">اولین پیام را بفرستید 👋</p>
        </div>

        <div class="border-t border-white/5 p-3">
            <div v-if="mutedUntil" class="mb-2 rounded-lg bg-amber-400/10 px-3 py-2 text-xs text-amber-200">ارسال پیام برای شما موقتاً بسته است.</div>
            <div v-if="replyTo" class="mb-2 flex items-center gap-2 rounded-lg border-r-2 border-gold-400 bg-white/5 px-3 py-1.5 text-xs"><span class="flex-1 truncate">پاسخ به {{ replyTo.sender?.name }}: {{ replyTo.body }}</span><button @click="replyTo = null"><Icon name="x" :size="14" /></button></div>
            <div v-if="files.length" class="mb-2 flex flex-wrap gap-1.5"><span v-for="(f, i) in files" :key="i" class="chip">{{ f.name }}<button @click="files.splice(i, 1)"><Icon name="x" :size="12" /></button></span></div>
            <p v-if="error" class="mb-2 text-xs text-rose-300">{{ error }}</p>
            <form @submit.prevent="send()" class="flex items-end gap-2">
                <button type="button" class="rounded-xl p-2.5 text-ink-400 hover:bg-white/5 hover:text-gold-300" @click="fileInput.click()"><Icon name="paperclip" /></button>
                <input ref="fileInput" type="file" multiple class="hidden" @change="files = [...files, ...$event.target.files]; $event.target.value = ''" />
                <textarea v-model="body" rows="1" class="input max-h-40 resize-none" placeholder="پیام… (Enter ارسال، Shift+Enter خط جدید، @ برای نام بردن)" @keydown.enter.exact.prevent="send()"></textarea>
                <button type="button" class="rounded-xl p-2.5" :class="recording ? 'animate-pulse bg-rose-500/20 text-rose-300' : 'text-ink-400 hover:bg-white/5'" @click="toggleRecord" title="پیام صوتی"><Icon name="mic" /></button>
                <button class="btn-primary !px-3" :disabled="sending"><Icon name="send" /></button>
            </form>
        </div>

        <Modal :show="!!ticketModal" title="تبدیل پیام به تیکت" @close="ticketModal = null">
            <form @submit.prevent="makeTicket" class="space-y-3">
                <input v-model="ticketTitle" class="input" placeholder="عنوان تیکت" />
                <select v-model="ticketUnit" class="input"><option :value="null">واحد مقصد (اختیاری)</option><option v-for="u in units" :key="u.id" :value="u.id">{{ u.title }}</option></select>
                <select v-model="ticketPriority" class="input"><option value="low">کم</option><option value="normal">معمولی</option><option value="high">زیاد</option><option value="urgent">فوری</option></select>
                <button class="btn-primary w-full">ساخت تیکت</button>
            </form>
        </Modal>
    </div>
</template>
