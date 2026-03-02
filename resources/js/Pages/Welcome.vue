<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import HubFcLogo from '@/Components/HubFcLogo.vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: false,
    },
    canRegister: {
        type: Boolean,
        default: false,
    },
    carouselImages: {
        type: Array,
        default: () => [],
    },
    currentEvents: {
        type: Array,
        default: () => [],
    },
    upcomingMatchSlides: {
        type: Array,
        default: () => [],
    },
    recentMatchSlides: {
        type: Array,
        default: () => [],
    },
    landingStats: {
        type: Array,
        default: () => [],
    },
    blogSlides: {
        type: Array,
        default: () => [],
    },
});

const activeSlide = ref(0);
const mobileMenuOpen = ref(false);
const isScrolled = ref(false);
const eventFilter = ref('all');
const viewportWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1440);
let heroInterval = null;
const page = usePage();

const hasImages = computed(() => props.carouselImages.length > 0);
const activeSlideData = computed(() => {
    if (!hasImages.value) {
        return null;
    }

    return props.carouselImages[activeSlide.value] || null;
});

const heroBackground = computed(() => {
    if (!hasImages.value) {
        return '';
    }

    return `url('${props.carouselImages[activeSlide.value].src}')`;
});

const nextSlide = () => {
    if (!hasImages.value) {
        return;
    }

    activeSlide.value = (activeSlide.value + 1) % props.carouselImages.length;
};

const goToSlide = (index) => {
    activeSlide.value = index;
};

const marqueeBlogs = computed(() => [...props.blogSlides, ...props.blogSlides]);
const matchFeed = computed(() => ([
    ...(props.recentMatchSlides || []).map((match) => ({
        ...match,
        kind: 'played',
        title: `HubFC ${match.our_score ?? 0} - ${match.opponent_score ?? 0} ${match.opponent}`,
        sub: 'Played',
    })),
    ...(props.upcomingMatchSlides || []).map((match) => ({
        ...match,
        kind: 'upcoming',
        title: `HubFC vs ${match.opponent}`,
        sub: `In ${match.days_to} day${match.days_to === 1 ? '' : 's'}`,
    })),
]));
const marqueeMatches = computed(() => [...matchFeed.value, ...matchFeed.value]);
const marqueeDuration = computed(() => {
    if (props.blogSlides.length <= 1) {
        return 0;
    }

    return Math.max(30, props.blogSlides.length * 8);
});
const matchMarqueeDuration = computed(() => {
    if (matchFeed.value.length <= 1) {
        return 0;
    }

    return Math.max(24, matchFeed.value.length * 5);
});

const eventItems = computed(() => {
    const events = (props.currentEvents || []).map((event) => ({
        type: 'club',
        name: event.name,
        date: event.date,
        time: event.time,
        location: event.location,
        description: event.description,
    }));

    const matches = (props.upcomingMatchSlides || []).map((match) => ({
        type: 'match',
        name: `HubFC vs ${match.opponent}`,
        date: match.date,
        time: match.time,
        location: match.location,
        description: `${match.category || 'Match'} · In ${match.days_to} day${match.days_to === 1 ? '' : 's'}`,
    }));

    return [...events, ...matches];
});

const filteredEventItems = computed(() => {
    if (eventFilter.value === 'all') {
        return eventItems.value;
    }

    return eventItems.value.filter((item) => item.type === eventFilter.value);
});

const maxLandingEvents = computed(() => (viewportWidth.value >= 1024 ? 6 : 4));
const visibleEventItems = computed(() => filteredEventItems.value.slice(0, maxLandingEvents.value));

const getInitials = (name) => {
    if (!name) {
        return '?';
    }

    return name
        .split(' ')
        .map((word) => word[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
};

const isAuthenticated = computed(() => Boolean(page.props.auth.user));

const navLinkClass = computed(() => (
    isScrolled.value
        ? 'text-emerald-700 hover:bg-emerald-100'
        : 'text-white/90 hover:bg-white/15'
));

const navRouteClass = computed(() => {
    return isScrolled.value
        ? 'text-emerald-700 hover:bg-emerald-100'
        : 'text-white/90 hover:bg-white/15';
});

const actionBtnClass = computed(() => {
    return isScrolled.value
        ? 'border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50'
        : 'border border-white/35 bg-white/15 text-white hover:bg-white/25';
});

const handleScroll = () => {
    isScrolled.value = window.scrollY > 24;
};

const handleResize = () => {
    viewportWidth.value = window.innerWidth;
};

const toggleMobileMenu = () => {
    mobileMenuOpen.value = !mobileMenuOpen.value;
};

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};

const normalizeHeroCtaUrl = (url) => {
    if (!url || url === '#join-team') {
        return route('events.public.index');
    }

    if (url === '#upcoming-events') {
        return '#match-feed';
    }

    return url;
};

onMounted(() => {
    handleScroll();
    handleResize();
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('resize', handleResize, { passive: true });

    if (props.carouselImages.length > 1) {
        heroInterval = setInterval(nextSlide, 5000);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('resize', handleResize);

    if (heroInterval) {
        clearInterval(heroInterval);
    }
});
</script>

<template>
    <Head title="HubFC - LearningHub Academy">
        <meta name="description" content="Welcome to HubFC, the official football team portal for LearningHub Academy. Parents can follow fixtures, results, training, and student-athlete development." />
        <meta name="keywords" content="HubFC, LearningHub Academy, school football, youth team, academy sports, parent portal" />
        <meta property="og:title" content="HubFC - LearningHub Academy Football Team" />
        <meta property="og:description" content="Official LearningHub Academy football team updates: matches, events, blogs and player progress." />
        <meta property="og:url" :content="route('welcome')" />
        <meta name="twitter:title" content="HubFC - LearningHub Academy" />
        <meta name="twitter:description" content="Track school team fixtures, events and player growth at LearningHub Academy." />
    </Head>

    <div class="min-h-screen bg-emerald-50 text-emerald-950">
        <div
            class="fixed inset-x-0 top-0 z-50 transition-all duration-300"
            :class="isScrolled ? 'border-b border-emerald-100 bg-white/95 shadow-sm backdrop-blur' : 'bg-transparent'"
        >
            <div class="mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-3 sm:px-8 lg:px-10">
                <a href="#" class="flex items-center gap-2" @click="closeMobileMenu">
                    <HubFcLogo class-name="h-9 w-9" />
                    <div class="leading-tight">
                        <p class="font-script text-sm tracking-wide" :class="isScrolled ? 'text-amber-600' : 'text-amber-300'">HUBFC</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider" :class="isScrolled ? 'text-emerald-600' : 'text-emerald-100'">LearningHub Academy</p>
                    </div>
                </a>

                <nav class="hidden items-center gap-2 lg:flex">
                    <Link :href="route('events.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide transition" :class="navLinkClass">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide transition" :class="navLinkClass">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide transition" :class="navRouteClass">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide transition" :class="navRouteClass">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide transition" :class="navRouteClass">Gallery</Link>
                </nav>

                <div class="hidden items-center gap-2 lg:flex" v-if="canLogin">
                    <Link
                        v-if="isAuthenticated"
                        :href="route('dashboard')"
                        class="rounded-full px-4 py-2 text-xs font-bold uppercase tracking-wide transition"
                        :class="actionBtnClass"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-full px-4 py-2 text-xs font-bold uppercase tracking-wide transition"
                            :class="actionBtnClass"
                        >
                            Log in
                        </Link>
                    </template>
                </div>

                <div class="flex items-center gap-2 lg:hidden">
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-md border p-2"
                        :class="isScrolled ? 'border-emerald-200 text-emerald-700' : 'border-white/40 text-white'"
                        @click="toggleMobileMenu"
                    >
                        <svg v-if="!mobileMenuOpen" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-if="mobileMenuOpen" class="border-t border-emerald-100 bg-white/75 px-5 py-3 backdrop-blur-md lg:hidden">
                <div class="grid gap-2">
                    <Link :href="route('events.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="closeMobileMenu">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="closeMobileMenu">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="closeMobileMenu">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="closeMobileMenu">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100" @click="closeMobileMenu">Gallery</Link>

                    <template v-if="canLogin">
                        <Link
                            v-if="isAuthenticated"
                            :href="route('dashboard')"
                            class="rounded-md bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100"
                            @click="closeMobileMenu"
                        >
                            Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('login')"
                                class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100"
                                @click="closeMobileMenu"
                            >
                                Log in
                            </Link>
                        </template>
                    </template>
                </div>
            </div>
        </div>

        <header class="relative overflow-hidden">
            <div
                class="relative h-[74vh] min-h-[520px] bg-emerald-700 bg-cover bg-center transition-all duration-700"
                :style="heroBackground ? { backgroundImage: heroBackground } : {}"
            >
                <div class="absolute inset-0 bg-gradient-to-b from-emerald-900/70 via-emerald-800/60 to-emerald-900/85"></div>

                <div class="relative mx-auto flex h-full w-full max-w-7xl flex-col px-5 py-6 sm:px-8 lg:px-10">
                    <div class="mt-auto max-w-3xl pb-14">
                        <p class="inline-flex items-center rounded-full bg-emerald-200/90 px-4 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800">
                            For Kids 7-15
                        </p>
                        <h1 class="mt-4 text-4xl font-black leading-tight text-white sm:text-5xl lg:text-6xl">
                            {{ activeSlideData?.title || 'Play. Learn. Shine.' }}
                        </h1>
                        <p class="mt-3 text-base font-medium text-emerald-100 sm:text-lg">
                            {{ activeSlideData?.subtitle || 'Welcome to HubFC, the LearningHub Academy school team — where teamwork, skills, and confidence grow every week.' }}
                        </p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a
                                :href="normalizeHeroCtaUrl(activeSlideData?.primaryCtaUrl)"
                                class="rounded-full bg-white px-5 py-2.5 text-xs font-black uppercase tracking-wide text-emerald-800 transition hover:bg-emerald-100"
                            >
                                {{ activeSlideData?.primaryCtaLabel || 'Join Team' }}
                            </a>
                            <a
                                :href="normalizeHeroCtaUrl(activeSlideData?.secondaryCtaUrl || '#upcoming-events')"
                                class="rounded-full border border-white/60 bg-white/10 px-5 py-2.5 text-xs font-black uppercase tracking-wide text-white transition hover:bg-white/20"
                            >
                                {{ activeSlideData?.secondaryCtaLabel || 'Recent Matches' }}
                            </a>
                        </div>
                    </div>
                </div>

                <div
                    v-if="hasImages"
                    class="absolute bottom-6 left-1/2 z-20 flex -translate-x-1/2 items-center gap-2 rounded-full bg-white/80 px-4 py-2 shadow"
                >
                    <button
                        v-for="(slide, index) in carouselImages"
                        :key="slide.src"
                        type="button"
                        class="h-2.5 w-2.5 rounded-full transition"
                        :class="activeSlide === index ? 'bg-emerald-600' : 'bg-emerald-300'"
                        @click="goToSlide(index)"
                    />
                </div>

                <div
                    v-if="!hasImages"
                    class="absolute inset-0 flex items-center justify-center"
                >
                    <div class="rounded-2xl bg-white/90 px-6 py-4 text-center text-emerald-700 shadow-lg">
                        <p class="text-sm font-semibold">Add images to</p>
                        <p class="text-base font-black">public/img/slider</p>
                        <p class="mt-1 text-xs">Then this carousel will show them automatically.</p>
                    </div>
                </div>
            </div>
        </header>

        <section id="match-feed" class="mx-auto mt-6 w-full max-w-7xl px-5 sm:px-8 lg:px-10">
            <div v-if="matchFeed.length" class="overflow-hidden rounded-2xl border border-emerald-200 bg-white/90 p-3 shadow-sm ring-1 ring-emerald-100">
                <div
                    class="flex w-max gap-3"
                    :class="matchFeed.length > 1 ? 'match-marquee' : ''"
                    :style="matchFeed.length > 1 ? { animationDuration: `${matchMarqueeDuration}s` } : {}"
                >
                    <article
                        v-for="(match, index) in marqueeMatches"
                        :key="`mixed-${match.id}-${match.kind}-${index}`"
                        class="w-72 shrink-0 rounded-xl border border-emerald-200 bg-white p-3"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide" :class="match.kind === 'played' ? 'text-emerald-700' : 'text-amber-700'">{{ match.sub }}</p>
                            <p class="text-[10px] font-semibold text-emerald-700">{{ match.category || 'Match' }}</p>
                        </div>
                        <h4 class="mt-1 text-sm font-black text-emerald-900">{{ match.title }}</h4>
                        <p class="mt-1 text-[11px] font-semibold text-emerald-700">{{ match.date }} · {{ match.time }}</p>
                        <p class="mt-0.5 text-[11px] text-emerald-700">📍 {{ match.location }}</p>
                    </article>
                </div>
            </div>
        </section>

        <main class="mx-auto max-w-7xl space-y-10 px-5 py-10 sm:px-8 lg:px-10">
            <section id="events" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-emerald-100 sm:p-8">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-2xl font-black text-emerald-800">Events</h2>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Future Feed</span>
                </div>

                <div class="mb-5 flex flex-wrap gap-2">
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="eventFilter === 'all' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="eventFilter = 'all'">All</button>
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="eventFilter === 'club' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="eventFilter = 'club'">Club Events</button>
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="eventFilter === 'match' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="eventFilter = 'match'">Matches</button>
                </div>

                <div v-if="visibleEventItems.length" class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="(event, index) in visibleEventItems"
                        :key="`${event.name}-${event.date}-${index}`"
                        class="relative overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-950 via-emerald-900 to-black p-5 text-white shadow-lg"
                    >
                        <div class="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-amber-400/20 blur-xl"></div>
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-white/15 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-100">{{ event.type === 'match' ? 'Match' : 'Club Event' }}</span>
                            <span class="text-[11px] font-semibold text-amber-200">{{ event.date }}</span>
                        </div>
                        <h3 class="mt-3 text-lg font-black text-white">{{ event.name }}</h3>
                        <p class="mt-1 text-sm font-semibold text-emerald-100">{{ event.time }}</p>
                        <p class="mt-1 text-sm text-emerald-100">📍 {{ event.location }}</p>
                        <p class="mt-3 text-sm text-emerald-50">{{ event.description }}</p>
                    </article>
                </div>

                <div v-else class="rounded-2xl bg-emerald-50 p-5 text-center text-sm text-emerald-700">
                    No events in this filter right now.
                </div>
            </section>

            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-emerald-100 sm:p-8">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-2xl font-black text-emerald-800">Club Pulse</h2>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">Live snapshot</span>
                </div>

                <div class="grid gap-4 lg:grid-cols-12">
                    <div class="lg:col-span-5 rounded-2xl border border-emerald-100 bg-emerald-900 p-5 text-white">
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">HubFC Status Board</p>
                        <div class="mt-4 space-y-4">
                            <div v-for="(stat, index) in landingStats.slice(0, 2)" :key="`left-${stat.label}-${index}`" class="rounded-xl bg-white/10 p-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-100">{{ stat.label }}</p>
                                <p class="mt-1 text-3xl font-black">{{ stat.value }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7 grid gap-4 sm:grid-cols-2">
                        <article
                            v-for="(stat, index) in landingStats.slice(2)"
                            :key="`right-${stat.label}-${index}`"
                            class="relative overflow-hidden rounded-2xl border border-emerald-100 bg-white p-4"
                        >
                            <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r" :class="stat.accent"></div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ stat.label }}</p>
                            <p class="mt-2 text-4xl font-black text-emerald-900">{{ stat.value }}</p>
                            <div class="mt-3 h-2 rounded-full bg-emerald-100">
                                <div class="h-2 rounded-full bg-gradient-to-r" :class="stat.accent" :style="{ width: `${Math.min(100, Number(stat.value) || 0)}%` }"></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="blogs" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-emerald-100 sm:p-8">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-2xl font-black text-emerald-800">From Our Blog</h2>
                    <Link
                        :href="route('blog.public.index')"
                        class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700 transition hover:bg-emerald-200"
                    >
                        View all
                    </Link>
                </div>

                <div v-if="blogSlides.length" class="rounded-2xl bg-emerald-50 p-5">
                    <div class="overflow-hidden">
                        <div
                            class="flex w-max gap-4"
                            :class="blogSlides.length > 1 ? 'blog-marquee' : ''"
                            :style="blogSlides.length > 1 ? { animationDuration: `${marqueeDuration}s` } : {}"
                        >
                            <Link
                                v-for="(slide, index) in marqueeBlogs"
                                :key="`${slide.id}-${index}`"
                                :href="route('blog.public.show', slide.id)"
                                class="group relative w-72 shrink-0 overflow-hidden rounded-xl bg-white shadow-md transition-all duration-500 hover:-translate-y-1 hover:shadow-xl"
                            >
                                <div class="relative overflow-hidden">
                                    <img
                                        v-if="slide.cover_image"
                                        :src="slide.cover_image"
                                        :alt="slide.title"
                                        class="h-44 w-full object-cover transition-transform duration-700 group-hover:scale-105"
                                    >
                                    <div v-else class="flex h-44 w-full items-center justify-center bg-emerald-200 text-4xl">📝</div>
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                                    <div class="absolute right-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-gray-800 backdrop-blur-sm">
                                        {{ slide.read_time || 1 }} min read
                                    </div>
                                </div>
                                <div class="bg-white p-4">
                                    <h3 class="line-clamp-2 text-lg font-bold text-gray-900 transition-colors group-hover:text-green-600">{{ slide.title }}</h3>
                                    <p class="line-clamp-2 mt-2 text-sm text-gray-600">{{ slide.excerpt }}</p>

                                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-3">
                                        <div class="flex items-center space-x-3">
                                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-green-400 to-blue-500 text-xs font-bold text-white">
                                                {{ getInitials(slide.author || 'HubFC') }}
                                            </div>
                                            <div>
                                                <p class="text-xs font-semibold text-gray-900">{{ slide.author || 'HubFC' }}</p>
                                                <p class="text-xs text-gray-500">{{ slide.created_at }}</p>
                                            </div>
                                        </div>

                                        <div class="text-green-600 transition-transform group-hover:translate-x-2">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="rounded-2xl bg-emerald-50 p-5 text-center text-sm text-emerald-700">
                    Blog highlights will appear here when blog posts are connected.
                </div>
            </section>

        </main>

        <footer class="border-t border-emerald-100 bg-white/90">
            <div class="mx-auto flex w-full max-w-7xl flex-col items-center gap-4 px-5 py-8 sm:px-8 lg:px-10">
                <div class="flex items-center gap-2">
                    <HubFcLogo class-name="h-8 w-8" />
                    <span class="font-display text-base font-bold text-amber-600">HubFC</span>
                </div>

                <div class="space-y-2 text-center">
                    <h4 class="text-sm font-bold uppercase tracking-wide text-emerald-900">Follow Us</h4>
                    <div class="flex items-center justify-center gap-2">
                        <a href="#" aria-label="Instagram" class="rounded-full border border-emerald-200 bg-white p-2 text-emerald-700 transition hover:bg-emerald-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 4h-8a4 4 0 00-4 4v8a4 4 0 004 4h8a4 4 0 004-4v-8a4 4 0 00-4-4z"/>
                                <circle cx="12" cy="12" r="3" stroke-width="2"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.5 6.5h.01"/>
                            </svg>
                        </a>
                        <a href="#" aria-label="Facebook" class="rounded-full border border-emerald-200 bg-white p-2 text-emerald-700 transition hover:bg-emerald-100">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M13 22v-8h3l1-4h-4V8.5c0-1.16.39-2 2.2-2H17V3.1C16.61 3.05 15.56 3 14.3 3 11.67 3 10 4.55 10 7.4V10H7v4h3v8h3z" />
                            </svg>
                        </a>
                        <a href="#" aria-label="YouTube" class="rounded-full border border-emerald-200 bg-white p-2 text-emerald-700 transition hover:bg-emerald-100">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M23.5 6.2a3 3 0 00-2.1-2.1C19.6 3.5 12 3.5 12 3.5s-7.6 0-9.4.6A3 3 0 00.5 6.2 31.8 31.8 0 000 12a31.8 31.8 0 00.5 5.8 3 3 0 002.1 2.1c1.8.6 9.4.6 9.4.6s7.6 0 9.4-.6a3 3 0 002.1-2.1A31.8 31.8 0 0024 12a31.8 31.8 0 00-.5-5.8zM9.8 15.5v-7L16 12l-6.2 3.5z"/>
                            </svg>
                        </a>
                    </div>
                </div>
                <p class="text-xs text-emerald-700">© {{ new Date().getFullYear() }} HubFC. All rights reserved.</p>

            </div>
        </footer>
    </div>
</template>

<style scoped>
.blog-marquee {
    animation-name: blog-marquee-scroll;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
}

.match-marquee {
    animation-name: match-marquee-scroll;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
}

.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    line-clamp: 3;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@keyframes blog-marquee-scroll {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-50%);
    }
}

@keyframes match-marquee-scroll {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-50%);
    }
}

</style>
