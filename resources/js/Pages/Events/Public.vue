<script setup>
import HubFcLogo from '@/Components/HubFcLogo.vue';
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    events: {
        type: Array,
        default: () => [],
    },
    canLogin: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const filter = ref('all');
const query = ref('');
const mobileMenuOpen = ref(false);

const filteredEvents = computed(() => {
    const normalizedQuery = query.value.trim().toLowerCase();

    return (props.events || []).filter((event) => {
        const passesType = filter.value === 'all' || event.type === filter.value;
        if (!passesType) {
            return false;
        }

        if (!normalizedQuery) {
            return true;
        }

        return [event.name, event.location, event.description, event.date]
            .filter(Boolean)
            .some((value) => String(value).toLowerCase().includes(normalizedQuery));
    });
});

const formatDate = (dateString) => {
    if (!dateString) return 'TBD';
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return dateString;
    return date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
};
</script>

<template>
    <Head title="Events" />

    <div class="min-h-screen bg-gradient-to-br from-emerald-50 via-white to-cyan-50">
        <header class="sticky top-0 z-40 border-b border-emerald-100 bg-white/90 backdrop-blur">
            <div class="mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-3 sm:px-8 lg:px-10">
                <Link :href="route('welcome')" class="flex items-center gap-2">
                    <HubFcLogo class-name="h-9 w-9" />
                    <div class="leading-tight">
                        <p class="font-script text-sm tracking-wide text-amber-600">HUBFC</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-600">LearningHub Academy</p>
                    </div>
                </Link>

                <nav class="hidden items-center gap-2 lg:flex">
                    <Link :href="route('events.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.55)]">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Gallery</Link>
                </nav>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="canLogin && isAuthenticated"
                        :href="route('dashboard')"
                        class="rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:bg-emerald-50"
                    >
                        Dashboard
                    </Link>
                    <Link
                        v-else-if="canLogin"
                        :href="route('login')"
                        class="rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:bg-emerald-50"
                    >
                        Log in
                    </Link>

                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-md border border-emerald-200 p-2 text-emerald-700 lg:hidden"
                        @click="mobileMenuOpen = !mobileMenuOpen"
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

            <div v-if="mobileMenuOpen" class="border-t border-emerald-100 bg-white/90 px-5 py-3 lg:hidden">
                <div class="grid gap-2">
                    <Link :href="route('events.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.45)]" @click="mobileMenuOpen = false">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Gallery</Link>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-5 py-10 sm:px-8 lg:px-10">
            <section class="rounded-3xl border border-emerald-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-wrap items-center gap-3">
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="filter === 'all' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="filter = 'all'">All</button>
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="filter === 'club' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="filter = 'club'">Club Events</button>
                    <button type="button" class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition" :class="filter === 'match' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'" @click="filter = 'match'">Matches</button>
                    <input v-model="query" type="text" placeholder="Search events..." class="ms-auto w-full rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 placeholder:text-emerald-600 sm:w-72" />
                </div>

                <div v-if="filteredEvents.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <article
                        v-for="event in filteredEvents"
                        :key="event.id"
                        class="relative overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-950 via-emerald-900 to-black p-5 text-white shadow-lg"
                    >
                        <div class="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-amber-400/20 blur-xl"></div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-white/15 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-100">{{ event.type === 'match' ? 'Match' : 'Club Event' }}</span>
                            <span class="text-[11px] font-semibold text-amber-200">{{ formatDate(event.date) }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-black text-white">{{ event.name }}</h2>
                        <p class="mt-1 text-sm font-semibold text-emerald-100">{{ event.time || 'TBD' }}</p>
                        <p class="mt-1 text-sm text-emerald-100">📍 {{ event.location || 'TBD' }}</p>
                        <p class="mt-3 text-sm text-emerald-50">{{ event.description }}</p>
                    </article>
                </div>

                <div v-else class="rounded-2xl bg-emerald-50 p-6 text-center text-sm font-semibold text-emerald-700">
                    No events matched your current filter.
                </div>
            </section>
        </main>

        <footer class="border-t border-emerald-100 bg-white/90">
            <div class="mx-auto flex w-full max-w-7xl flex-col items-center gap-4 px-5 py-8 sm:px-8 lg:px-10">
                <div class="flex items-center gap-2">
                    <HubFcLogo class-name="h-8 w-8" />
                    <span class="font-display text-base font-bold text-amber-600">HubFC</span>
                </div>
                <p class="text-xs text-emerald-700">© {{ new Date().getFullYear() }} HubFC. All rights reserved.</p>
            </div>
        </footer>
    </div>
</template>
