<script setup>
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { computed, ref, watch, nextTick } from 'vue';
import CinemaScene from '@/Components/three/CinemaScene.vue';
import Toast from '@/Components/Toast.vue';
import { fa } from '@/lib/fa';

defineProps({ invitation: Object });
const page = usePage();
const step = ref('phone');
const isNew = ref(false);
const phoneForm = useForm({ phone: '' });
const codeForm = useForm({ phone: '', code: '', name: '' });
const digits = ref(['', '', '', '', '']);
const inputs = ref([]);
const timer = ref(0);
let t;

const startTimer = () => { timer.value = 120; clearInterval(t); t = setInterval(() => timer.value > 0 ? timer.value-- : clearInterval(t), 1000); };
watch(() => page.props.flash?.otp, (otp) => {
    if (!otp) return;
    step.value = 'code'; isNew.value = otp.new; codeForm.phone = otp.phone; startTimer();
    nextTick(() => inputs.value[0]?.focus());
}, { immediate: true });

const send = () => phoneForm.post(route('login.otp'), { preserveScroll: true });
const onDigit = (i, e) => {
    const v = e.target.value.replace(/[^\d۰-۹]/g, '').slice(-1);
    digits.value[i] = v;
    if (v && i < 4) inputs.value[i + 1]?.focus();
    if (digits.value.every(Boolean) && !isNew.value) verify();
};
const onPaste = (e) => { const s = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 5); s.split('').forEach((c, i) => (digits.value[i] = c)); if (s.length === 5) verify(); };
const back = (i, e) => { if (e.key === 'Backspace' && !digits.value[i] && i > 0) inputs.value[i - 1]?.focus(); };
const verify = () => { codeForm.code = digits.value.join(''); codeForm.post(route('login.verify')); };
const mmss = computed(() => fa(`${Math.floor(timer.value / 60)}:${String(timer.value % 60).padStart(2, '0')}`));
</script>

<template>
    <Head title="ورود" />
    <Toast />
    <div class="relative grid min-h-screen place-items-center overflow-hidden px-4">
        <CinemaScene variant="ambient" />
        <div class="absolute inset-0 bg-gradient-to-b from-ink-950/30 via-ink-950/50 to-ink-950"></div>

        <div class="relative w-full max-w-md">
            <Link href="/" class="mb-8 flex items-center justify-center gap-3">
                <img src="/favicon.svg" class="size-11 animate-[spin_14s_linear_infinite]" alt="" />
                <span class="text-3xl font-black">سینه‌<span class="text-gradient">پروگرام</span></span>
            </Link>

            <div class="glass-strong p-8 shadow-[0_40px_120px_-30px_rgba(255,181,71,.25)]">
                <div v-if="invitation" class="mb-5 rounded-xl border border-gold-400/20 bg-gold-400/10 p-3 text-sm text-gold-200">
                    به پروژه‌ی «{{ invitation.project }}» دعوت شده‌اید. برای پذیرش وارد شوید.
                </div>

                <Transition mode="out-in" enter-from-class="opacity-0 translate-x-6" leave-to-class="opacity-0 -translate-x-6" enter-active-class="transition duration-300" leave-active-class="transition duration-200">
                    <form v-if="step === 'phone'" key="p" @submit.prevent="send" class="space-y-5">
                        <div><h1 class="text-2xl font-black">ورود یا ثبت‌نام</h1><p class="mt-1 text-sm text-ink-400">شماره موبایل خود را وارد کنید تا کد ورود برایتان پیامک شود.</p></div>
                        <div>
                            <input v-model="phoneForm.phone" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="09xx xxx xxxx" class="input !py-3.5 text-center text-lg tracking-[.2em]" autofocus />
                            <p v-if="phoneForm.errors.phone" class="mt-2 text-xs text-rose-300">{{ phoneForm.errors.phone }}</p>
                        </div>
                        <button class="btn-primary w-full !py-3.5 text-base" :disabled="phoneForm.processing">دریافت کد ورود</button>
                        <p class="text-center text-[11px] leading-6 text-ink-500">با ورود، شرایط استفاده و حریم خصوصی را می‌پذیرید. شماره‌ی شما به هیچ کاربر دیگری نمایش داده نمی‌شود.</p>
                    </form>

                    <form v-else key="c" @submit.prevent="verify" class="space-y-5">
                        <div>
                            <h1 class="text-2xl font-black">کد تأیید</h1>
                            <p class="mt-1 text-sm text-ink-400">کد ۵ رقمی ارسال‌شده به <span dir="ltr" class="text-ink-200">{{ fa(codeForm.phone) }}</span> را وارد کنید.</p>
                        </div>
                        <p v-if="page.props.flash?.otp?.dev_code" class="rounded-lg border border-cyan-400/20 bg-cyan-400/10 px-3 py-2 text-center text-xs text-cyan-200">حالت توسعه‌ی محلی — کد: <b dir="ltr" class="tracking-widest">{{ page.props.flash.otp.dev_code }}</b></p>
                        <div v-if="isNew"><label class="label">نام و نام خانوادگی</label><input v-model="codeForm.name" class="input" placeholder="مثلاً سارا رضایی" /></div>
                        <div class="flex justify-center gap-2.5" dir="ltr" @paste.prevent="onPaste">
                            <input v-for="(d, i) in digits" :key="i" :ref="(el) => (inputs[i] = el)" :value="d" @input="onDigit(i, $event)" @keydown="back(i, $event)"
                                inputmode="numeric" maxlength="1" class="input !w-14 !px-0 !py-4 text-center text-2xl font-bold" />
                        </div>
                        <p v-if="codeForm.errors.code" class="text-center text-xs text-rose-300">{{ codeForm.errors.code }}</p>
                        <button class="btn-primary w-full !py-3.5 text-base" :disabled="codeForm.processing || digits.some((d) => !d)">ورود به سینه‌پروگرام</button>
                        <div class="flex items-center justify-between text-xs text-ink-400">
                            <button type="button" class="hover:text-gold-300" @click="step = 'phone'">تغییر شماره</button>
                            <span v-if="timer">ارسال دوباره تا {{ mmss }}</span>
                            <button v-else type="button" class="text-gold-300" @click="phoneForm.phone = codeForm.phone; send()">ارسال دوباره‌ی کد</button>
                        </div>
                    </form>
                </Transition>
            </div>
        </div>
    </div>
</template>
