<script setup>
import HubFcLogo from '@/Components/HubFcLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const defaultAvatar = '/img/default-player-avatar.svg';

const props = defineProps({
    starters: { type: Array, default: () => [] },
    bench: { type: Array, default: () => [] },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const mobileMenuOpen = ref(false);

const getAvatar = (player) => player?.profile_image_url || defaultAvatar;
const formatPlayer = (name) => {
    if (!name) return 'Player';
    const bits = String(name).trim().split(/\s+/);
    return bits.length > 1 ? `${bits[0]} ${bits[1].charAt(0).toUpperCase()}.` : bits[0];
};
const designationLabel = (player) => {
    if (player?.leadership_role === 'captain') return 'C';
    if (player?.leadership_role === 'vice_captain') return 'VC';
    return null;
};
const designationClass = (player) => {
    if (player?.leadership_role === 'captain') return 'bg-amber-100 text-amber-700 border border-amber-300';
    if (player?.leadership_role === 'vice_captain') return 'bg-sky-100 text-sky-700 border border-sky-300';
    return '';
};
</script>

<template>
    <Head title="HubFC Team View - LearningHub Academy">
        <meta name="description" content="Explore HubFC squad lineup, starting XI and substitutes from LearningHub Academy's school football team." />
        <meta property="og:title" content="HubFC Team - LearningHub Academy" />
        <meta property="og:description" content="Official player lineup and team structure for LearningHub Academy's HubFC." />
    </Head>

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
                    <Link :href="route('events.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Blogs</Link>
                    <Link :href="route('team.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.55)]">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Gallery</Link>
                </nav>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="isAuthenticated"
                        :href="route('dashboard')"
                        class="rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:bg-emerald-50"
                    >
                        Dashboard
                    </Link>
                    <Link
                        v-else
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
                    <Link :href="route('events.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Events</Link>
                    <Link :href="route('blog.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Blogs</Link>
                    <Link :href="route('team.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.45)]" @click="mobileMenuOpen = false">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Gallery</Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-6 px-5 py-8 sm:px-8 lg:px-10">
            <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-black text-emerald-900">Starting XI</h2>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Coach Setup View</span>
                </div>

                <div
                    class="relative mx-auto h-[62vh] min-h-[500px] w-full max-w-3xl overflow-hidden rounded-2xl border-4 border-emerald-300 bg-center bg-cover bg-no-repeat"
                    style="background-image: url('/img/football-half-pitch.svg');"
                >

                    <div
                        v-for="player in starters"
                        :key="`starter-${player.id}`"
                        class="absolute -translate-x-1/2 -translate-y-1/2"
                        :style="{ left: `${player.pitch_x}%`, top: `${player.pitch_y}%` }"
                    >
                        <div class="flex w-28 flex-col items-center text-center">
                            <div class="relative">
                                <img :src="getAvatar(player)" :alt="player.name" class="h-12 w-12 rounded-full border-2 border-white object-cover shadow" />
                                <span v-if="designationLabel(player)" class="absolute -left-2 -top-2 rounded-full px-1.5 py-0.5 text-[9px] font-black" :class="designationClass(player)">{{ designationLabel(player) }}</span>
                            </div>
                            <p class="mt-1 line-clamp-1 rounded border border-emerald-700/60 bg-emerald-950/85 px-1.5 py-0.5 text-[11px] font-black text-emerald-100">#{{ player.jersey_number || '-' }} {{ formatPlayer(player.name) }}</p>
                            <span class="rounded-full border border-amber-300/45 bg-black/75 px-2 py-0.5 text-[10px] font-bold text-amber-300">{{ player.position || 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                <p v-if="starters.length === 0" class="mt-3 text-sm text-emerald-700">No starters available.</p>
            </section>

            <section class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-lg font-bold text-emerald-900">Substitutes</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="player in bench" :key="`bench-${player.id}`" class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-white p-3">
                        <img :src="getAvatar(player)" :alt="player.name" class="h-10 w-10 rounded-full border border-emerald-200 object-cover" />
                        <div>
                            <p class="text-sm font-semibold text-emerald-900">
                                #{{ player.jersey_number || '-' }} {{ player.name }}
                                <span v-if="designationLabel(player)" class="ms-1 rounded-full px-1.5 py-0.5 text-[9px] font-black" :class="designationClass(player)">{{ designationLabel(player) }}</span>
                            </p>
                            <p class="text-xs text-emerald-700">{{ player.position || 'N/A' }}</p>
                            <p class="text-[11px] text-emerald-600">G {{ player.total_goals ?? 0 }} · A {{ player.total_assists ?? 0 }}</p>
                        </div>
                    </article>
                </div>
                <p v-if="bench.length === 0" class="text-sm text-emerald-700">No substitutes set.</p>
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

<style scoped>
.line-clamp-1 {
    display: -webkit-box;
    line-clamp: 1;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
