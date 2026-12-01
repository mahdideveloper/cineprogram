<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onBeforeUnmount, ref } from 'vue';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import CinemaScene from '@/Components/three/CinemaScene.vue';
import UnitOrbit from '@/Components/three/UnitOrbit.vue';
import TiltCard from '@/Components/three/TiltCard.vue';
import Icon from '@/Components/Icon.vue';
import { fa, num } from '@/lib/fa';

const props = defineProps({ plans: Array });
const page = usePage();
const yearly = ref(false);
const faqOpen = ref(0);
const features = [
    { icon: 'layers', title: '۲۵ واحد استاندارد فیلم', text: 'از تهیه‌کنندگی تا پخش؛ هر واحد با زیرگروه‌ها، نقش‌ها، گزارش، تیکت، گالری، کانبان و گفتگوی اختصاصی.', color: '#ffb547' },
    { icon: 'stamp', title: 'زنجیره‌ی تأیید هوشمند', text: 'عضو ← سرپرست زیرگروه ← سرپرست واحد ← کارگردان یا مدیر تولید ← تهیه‌کننده؛ با رد، برگشت و مسیر فوری.', color: '#ff4f8b' },
    { icon: 'chat', title: 'پیام‌رسان امن صحنه', text: 'گروه همه‌ی عوامل، گروه واحدها، گروه‌های بین‌واحدی و پیام خصوصی؛ بدون نمایش شماره‌ی هیچ‌کس.', color: '#8b7bff' },
    { icon: 'clock', title: 'آفیش و حضور با GPS', text: 'ساعت حضور هر نفر، یادآوری چندمرحله‌ای پیامک و نوتیفیکیشن، نقشه‌ی زنده و ورود خودکار با ژئوفنس.', color: '#3fd5ff' },
    { icon: 'strip', title: 'استریپ‌بورد و کال‌شیت', text: 'بریک‌داون فیلمنامه، چیدن روزهای فیلمبرداری با کشیدن و رها کردن، کال‌شیت چاپی و گزارش روزانه‌ی تولید.', color: '#34d399' },
    { icon: 'gantt', title: 'گانت، اسکرام و کانبان', text: 'نمای کلی پروژه با مسیر بحرانی، اسپرینت‌های پیش‌تولید و برد کانبان برای هر واحد.', color: '#f59e0b' },
    { icon: 'wallet', title: 'بودجه و تنخواه', text: 'سرفصل‌های بودجه، درخواست هزینه با زنجیره‌ی تأیید و نمای لحظه‌ای مصرف برای تهیه‌کننده.', color: '#22c55e' },
    { icon: 'shield', title: 'حریم خصوصی و پشتیبان', text: 'داده‌ها روی سرور اختصاصی، خروجی کامل پروژه در پایان قرارداد و پشتیبان‌گیری برای خود شما.', color: '#ec4899' },
];
const demoUnits = [['کارگردانی', '#ef4444', 'pre'], ['فیلمنامه', '#a855f7', 'pre'], ['کستینگ', '#ec4899', 'pre'], ['لوکیشن', '#14b8a6', 'pre'], ['طراحی صحنه', '#f97316', 'pre'], ['مدیریت تولید', '#0ea5e9', 'production'], ['فیلمبرداری', '#3b82f6', 'production'], ['نور', '#eab308', 'production'], ['صدا', '#06b6d4', 'production'], ['گریم', '#f472b6', 'production'], ['لباس', '#d946ef', 'production'], ['بازیگران', '#fb7185', 'production'], ['تدوین', '#8b5cf6', 'post'], ['رنگ', '#f43f5e', 'post'], ['جلوه‌های بصری', '#22d3ee', 'post'], ['موسیقی', '#a3e635', 'post'], ['صداگذاری', '#2dd4bf', 'post'], ['پخش', '#fbbf24', 'post']]
    .map(([title, color, s], i) => ({ id: i, title, color, stages: [s], open_tickets: (i * 7) % 9, week_reports: (i * 5) % 6 }));
const faqs = [
    ['اطلاعات ما کجا نگهداری می‌شود؟', 'روی سرور اختصاصی خود سینه‌پروگرام. فایل‌ها خصوصی‌اند و فقط اعضای مجاز هر واحد به آن‌ها دسترسی دارند.'],
    ['بعد از تمام شدن قرارداد چه می‌شود؟', 'تا پایان قرارداد همه‌چیز نگهداری می‌شود. در پایان، خروجی کامل پروژه (داده‌ها و همه‌ی فایل‌ها) به شما تحویل داده می‌شود و در طول قرارداد هم هر وقت بخواهید پشتیبان می‌گیرید.'],
    ['ردیابی موقعیت عوامل چطور کار می‌کند؟', 'فقط با رضایت خود فرد و فقط در بازه‌ی زمانی آفیش (مثلاً از دو ساعت قبل تا سه ساعت بعد). بیرون از این بازه هیچ موقعیتی ثبت نمی‌شود.'],
    ['آیا عوامل شماره‌ی همدیگر را می‌بینند؟', 'خیر. هر کس فقط نام، تصویر، نقش و واحد دیگران را می‌بیند و ارتباط از پیام‌رسان داخلی است.'],
    ['اپ موبایل دارد؟', 'بله؛ اپ اندروید و iOS برای دیدن آفیش، تأیید حضور، پیام‌ها و گزارش‌گیری سریع از سر صحنه.'],
];
const price = (p) => (yearly.value ? p.price_yearly : p.price_monthly);
let ctx;
onMounted(() => {
    gsap.registerPlugin(ScrollTrigger);
    ctx = gsap.context(() => {
        gsap.from('.hero-line', { y: 60, opacity: 0, duration: 1.1, stagger: 0.12, ease: 'power4.out' });
        gsap.from('.hero-cta', { y: 20, opacity: 0, duration: 0.8, delay: 0.6 });
        gsap.utils.toArray('.reveal').forEach((el) => gsap.from(el, { y: 50, opacity: 0, duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 85%' } }));
    });
});
onBeforeUnmount(() => ctx?.revert());
</script>

<template>
    <Head title="مدیریت هوشمند تولید فیلم و سریال" />
    <div class="grain overflow-x-hidden">
        <!-- Nav -->
        <header class="fixed inset-x-0 top-0 z-40 border-b border-white/5 bg-ink-950/60 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center gap-6 px-5 py-4">
                <Link href="/" class="flex items-center gap-2.5"><img src="/favicon.svg" class="size-8 animate-[spin_14s_linear_infinite]" alt="" /><span class="text-xl font-black">سینه‌<span class="text-gradient">پروگرام</span></span></Link>
                <nav class="hidden flex-1 gap-6 text-sm text-ink-300 md:flex"><a href="#features" class="hover:text-gold-300">امکانات</a><a href="#units" class="hover:text-gold-300">واحدها</a><a href="#pricing" class="hover:text-gold-300">قیمت‌ها</a><a href="#faq" class="hover:text-gold-300">سؤالات</a></nav>
                <div class="mr-auto flex gap-2">
                    <Link v-if="page.props.auth.user" :href="route('dashboard')" class="btn-primary">ورود به پنل</Link>
                    <template v-else><Link :href="route('login')" class="btn-ghost">ورود</Link><Link :href="route('login')" class="btn-primary hidden sm:inline-flex">شروع رایگان</Link></template>
                </div>
            </div>
        </header>

        <!-- Hero -->
        <section class="relative flex min-h-screen items-center">
            <CinemaScene variant="hero" />
            <div class="absolute inset-0 bg-gradient-to-l from-ink-950 via-ink-950/60 to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-ink-950 to-transparent"></div>
            <div class="relative mx-auto w-full max-w-7xl px-5 pt-24">
                <div class="max-w-2xl">
                    <p class="hero-line chip mb-6 !border-gold-400/30 !bg-gold-400/10 !text-gold-200"><Icon name="sparkles" :size="14" />سامانه‌ی یکپارچه‌ی تولید فیلم و سریال</p>
                    <h1 class="text-5xl leading-[1.15] font-black sm:text-7xl"><span class="hero-line block">از فیلمنامه تا اکران،</span><span class="hero-line text-gradient block animate-shine">همه‌ی عوامل در یک قاب.</span></h1>
                    <p class="hero-line mt-6 text-lg leading-9 text-ink-300">تهیه‌کننده همه‌ی واحدها را یکجا می‌بیند، هر واحد فضای کار خودش را دارد، تأییدها در مسیر درست می‌چرخند و آفیش هر نفر تا رسیدن به صحنه دنبال می‌شود.</p>
                    <div class="hero-cta mt-10 flex flex-wrap gap-3">
                        <Link :href="route('login')" class="btn-primary !px-7 !py-4 text-base">۱۴ روز رایگان امتحان کنید<Icon name="arrow" :size="18" /></Link>
                        <a href="#features" class="btn-ghost !px-7 !py-4 text-base"><Icon name="play" :size="16" />امکانات را ببینید</a>
                    </div>
                </div>
            </div>
            <a href="#stats" class="absolute bottom-8 left-1/2 -translate-x-1/2 animate-bounce text-ink-400"><Icon name="chevron" class="-rotate-90" /></a>
        </section>

        <!-- Stats band -->
        <section id="stats" class="relative mx-auto max-w-7xl px-5 py-10">
            <div class="reveal glass grid grid-cols-2 gap-6 p-8 text-center md:grid-cols-4">
                <div v-for="s in [['۲۵', 'واحد استاندارد فیلم'], ['۵', 'سطح زنجیره‌ی تأیید'], ['۴', 'کانال یادآوری آفیش'], ['۰', 'شماره‌ی تلفن نمایش‌داده‌شده']]" :key="s[1]">
                    <p class="text-gradient text-5xl font-black">{{ s[0] }}</p><p class="mt-2 text-sm text-ink-400">{{ s[1] }}</p>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section id="features" class="mx-auto max-w-7xl px-5 py-24">
            <div class="reveal mx-auto mb-16 max-w-2xl text-center">
                <h2 class="text-4xl font-black sm:text-5xl">هر چیزی که یک <span class="text-gradient">پروداکشن</span> لازم دارد</h2>
                <p class="mt-4 text-ink-400">پیش‌تولید با اسکرام، تولید با استریپ‌بورد و کال‌شیت، و کانبان برای هر واحد؛ همه در یک سامانه.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <TiltCard v-for="f in features" :key="f.title" class="reveal rounded-3xl">
                    <div class="glass group relative h-full overflow-hidden p-6">
                        <div class="absolute -top-16 -left-16 size-40 rounded-full opacity-20 blur-3xl transition duration-500 group-hover:opacity-50" :style="{ background: f.color }"></div>
                        <div class="relative grid size-12 place-items-center rounded-2xl" :style="{ background: f.color + '22', color: f.color, transform: 'translateZ(30px)' }"><Icon :name="f.icon" :size="24" /></div>
                        <h3 class="relative mt-5 text-lg font-bold" style="transform: translateZ(20px)">{{ f.title }}</h3>
                        <p class="relative mt-2 text-sm leading-7 text-ink-400">{{ f.text }}</p>
                    </div>
                </TiltCard>
            </div>
        </section>

        <!-- Units orbit -->
        <section id="units" class="relative py-24">
            <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 lg:grid-cols-2">
                <div class="reveal">
                    <h2 class="text-4xl font-black sm:text-5xl">نمای تهیه‌کننده: <span class="text-gradient">همه‌ی واحدها، یک منظومه</span></h2>
                    <p class="mt-5 leading-8 text-ink-300">هر واحد یک سیاره است که دور پروژه می‌چرخد؛ هرچه فعال‌تر، درخشان‌تر. روی هر کدام بزنید تا گزارش‌ها، تیکت‌ها، گالری و گفتگوی آن واحد باز شود. کارگردان واحدهای خلاقه را می‌بیند، مدیر تولید همه‌ی واحدها را، و هر عضو فقط واحد خودش را.</p>
                    <ul class="mt-6 space-y-3 text-sm text-ink-300">
                        <li v-for="t in ['سطح دسترسی پروژه‌محور برای ۱۰ نقش فیلم', 'زیرگروه‌ها و نقش‌های سه‌سطحی قابل تنظیم', 'پیوند گزارش و تیکت به لوکیشن، سکانس، بازیگر و روز فیلمبرداری']" :key="t" class="flex items-center gap-2"><span class="grid size-5 place-items-center rounded-full bg-emerald-400/15 text-emerald-300"><Icon name="check" :size="12" /></span>{{ t }}</li>
                    </ul>
                </div>
                <div class="reveal glass h-[520px] overflow-hidden"><UnitOrbit :units="demoUnits" /></div>
            </div>
        </section>

        <!-- Flow -->
        <section class="mx-auto max-w-7xl px-5 py-24">
            <div class="reveal grid gap-5 md:grid-cols-3">
                <div v-for="(s, i) in [['پیش‌تولید', 'اسپرینت‌ها، بریک‌داون فیلمنامه، کستینگ، بانک لوکیشن با پین GPS و نظر کارگردان روی هر عکس.', 'from-violet-400/30'], ['تولید', 'استریپ‌بورد، کال‌شیت، آفیش فردی با یادآوری و نقشه‌ی زنده، گزارش روزانه‌ی تولید و تنخواه.', 'from-gold-400/30'], ['پس‌تولید', 'نسخه‌های تدوین با نظر روی تایم‌کد، شات‌های VFX، جدول موسیقی، تیتراژ خودکار و تحویلی‌ها.', 'from-rose-400/30']]" :key="s[0]"
                    class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-b to-transparent p-8" :class="s[2]">
                    <p class="text-7xl font-black text-white/10">{{ fa(i + 1) }}</p><h3 class="-mt-6 text-2xl font-black">{{ s[0] }}</h3><p class="mt-3 text-sm leading-7 text-ink-300">{{ s[1] }}</p>
                </div>
            </div>
        </section>

        <!-- Pricing -->
        <section id="pricing" class="mx-auto max-w-7xl px-5 py-24">
            <div class="reveal mb-12 text-center">
                <h2 class="text-4xl font-black sm:text-5xl">پلن <span class="text-gradient">مناسب پروژه‌تان</span></h2>
                <div class="mt-6 inline-flex rounded-2xl border border-white/10 bg-white/5 p-1 text-sm">
                    <button @click="yearly = false" class="rounded-xl px-5 py-2" :class="!yearly ? 'bg-gold-400 text-ink-950' : 'text-ink-300'">ماهانه</button>
                    <button @click="yearly = true" class="rounded-xl px-5 py-2" :class="yearly ? 'bg-gold-400 text-ink-950' : 'text-ink-300'">سالانه <span class="text-[10px]">(۲ ماه هدیه)</span></button>
                </div>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                <TiltCard v-for="p in plans" :key="p.id" class="reveal rounded-3xl">
                    <div class="relative h-full rounded-3xl border p-8" :class="p.is_highlighted ? 'border-gold-400/50 bg-gradient-to-b from-gold-400/10 to-ink-900 shadow-[0_30px_80px_-30px_rgba(255,181,71,.45)]' : 'glass'">
                        <span v-if="p.is_highlighted" class="absolute -top-3 right-8 rounded-full bg-gold-400 px-3 py-1 text-xs font-bold text-ink-950">پیشنهاد ما</span>
                        <h3 class="text-2xl font-black">{{ p.title }}</h3><p class="mt-1 text-sm text-ink-400">{{ p.tagline }}</p>
                        <p class="mt-6"><span class="text-4xl font-black">{{ num(price(p)) }}</span><span class="text-sm text-ink-400"> تومان / {{ yearly ? 'سال' : 'ماه' }}</span></p>
                        <ul class="mt-6 space-y-3 text-sm">
                            <li v-for="f in p.features" :key="f" class="flex items-center gap-2"><Icon name="check" :size="16" class="text-emerald-300" />{{ f }}</li>
                        </ul>
                        <Link :href="route('login')" class="mt-8 w-full" :class="p.is_highlighted ? 'btn-primary' : 'btn-ghost'">{{ fa(p.trial_days) }} روز رایگان</Link>
                    </div>
                </TiltCard>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="mx-auto max-w-3xl px-5 py-24">
            <h2 class="reveal mb-10 text-center text-4xl font-black">سؤالات رایج</h2>
            <div class="space-y-3">
                <div v-for="(f, i) in faqs" :key="i" class="reveal glass overflow-hidden">
                    <button class="flex w-full items-center justify-between p-5 text-start font-bold" @click="faqOpen = faqOpen === i ? -1 : i">{{ f[0] }}<Icon name="plus" :class="faqOpen === i ? 'rotate-45' : ''" class="transition" /></button>
                    <p v-show="faqOpen === i" class="px-5 pb-5 text-sm leading-8 text-ink-300">{{ f[1] }}</p>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-7xl px-5 pb-24">
            <div class="reveal relative overflow-hidden rounded-[2.5rem] border border-white/10 p-12 text-center sm:p-20">
                <div class="absolute inset-0 bg-gradient-to-br from-gold-400/20 via-rose-400/10 to-violet-400/20"></div>
                <h2 class="relative text-4xl font-black sm:text-5xl">پروژه‌ی بعدی‌تان را <span class="text-gradient">امروز</span> شروع کنید</h2>
                <p class="relative mt-4 text-ink-300">ساخت پروژه کمتر از یک دقیقه طول می‌کشد؛ همه‌ی واحدها و نقش‌ها آماده‌اند.</p>
                <Link :href="route('login')" class="btn-primary relative mt-8 !px-8 !py-4 text-base">ساخت فضای کاری رایگان</Link>
            </div>
        </section>

        <footer class="border-t border-white/5 py-10 text-center text-sm text-ink-500">© {{ new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric' }).format(new Date()) }} سینه‌پروگرام · cineprogram.ir</footer>
    </div>
</template>
