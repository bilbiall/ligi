<script setup>
import { ref, watch } from 'vue';
import HubFcLogo from '@/Components/HubFcLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useThemeMode } from '@/Composables/useThemeMode';

const showingNavigationDropdown = ref(false);
const page = usePage();
const userRole = page.props.auth.user.role;
const { isDarkMode, toggleThemeMode } = useThemeMode();

const mobileNavigation = [
    { label: 'Dashboard', href: 'dashboard', active: 'dashboard', icon: 'dashboard' },
    { label: 'Players', href: 'players.index', active: 'players.*' },
    { label: 'Team', href: 'team.index', active: 'team.*' },
    { label: 'Matches', href: 'matches.index', active: 'matches.*' },
    { label: 'Training', href: 'training.index', active: 'training.*' },
];

const mobileExtraNavigation = [
    { label: 'Blogs', href: 'blogs.index', active: 'blogs.*' },
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Events', href: 'events.index', active: 'events.*' }]
        : []),
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Users', href: 'users.index', active: 'users.*' }]
        : []),
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Analytics', href: 'analytics.index', active: 'analytics.*' }]
        : []),
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Predictions', href: 'predictions.index', active: 'predictions.*' }]
        : []),
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Gallery', href: 'gallery.index', active: 'gallery.*' }]
        : []),
    ...(userRole === 'coach' || userRole === 'admin'
        ? [{ label: 'Settings', href: 'settings.index', active: 'settings.*' }]
        : []),
];

const iconPathByLabel = {
    Dashboard: 'M3 12L12 3L21 12V21H3V12ZM9 21V14H15V21',
    Players: 'M16 11C17.66 11 19 9.66 19 8C19 6.34 17.66 5 16 5C14.34 5 13 6.34 13 8C13 9.66 14.34 11 16 11ZM8 11C9.66 11 11 9.66 11 8C11 6.34 9.66 5 8 5C6.34 5 5 6.34 5 8C5 9.66 6.34 11 8 11ZM8 13C5.67 13 1 14.17 1 16.5V19H15V16.5C15 14.17 10.33 13 8 13ZM16 13C15.71 13 15.38 13.02 15.03 13.05C16.19 13.89 17 15.03 17 16.5V19H23V16.5C23 14.17 18.33 13 16 13Z',
    Team: 'M12 2L3 6V12C3 17.55 6.84 22.74 12 24C17.16 22.74 21 17.55 21 12V6L12 2ZM12 11.5C10.62 11.5 9.5 10.38 9.5 9C9.5 7.62 10.62 6.5 12 6.5C13.38 6.5 14.5 7.62 14.5 9C14.5 10.38 13.38 11.5 12 11.5ZM12 19.5C9.92 19.5 8.09 18.43 7 16.8C7.02 15.14 10.33 14.25 12 14.25C13.66 14.25 16.98 15.14 17 16.8C15.91 18.43 14.08 19.5 12 19.5Z',
    Matches: 'M12 2L2 8L5.5 20H18.5L22 8L12 2ZM8.7 9.2L12 7.2L15.3 9.2L14.2 13H9.8L8.7 9.2ZM8.8 15H15.2L14.7 17H9.3L8.8 15Z',
    Training: 'M4 6H20M7 3V9M17 3V9M6 12H10M14 12H18M6 16H10M14 16H18M5 21H19C20.1 21 21 20.1 21 19V7C21 5.9 20.1 5 19 5H5C3.9 5 3 5.9 3 7V19C3 20.1 3.9 21 5 21Z',
    Events: 'M8 7V3M16 7V3M4 11H20M5 5H19C20.1 5 21 5.9 21 7V19C21 20.1 20.1 21 19 21H5C3.9 21 3 20.1 3 19V7C3 5.9 3.9 5 5 5Z',
    Users: 'M16 11C17.66 11 19 9.66 19 8C19 6.34 17.66 5 16 5C14.34 5 13 6.34 13 8C13 9.66 14.34 11 16 11ZM8 11C9.66 11 11 9.66 11 8C11 6.34 9.66 5 8 5C6.34 5 5 6.34 5 8C5 9.66 6.34 11 8 11ZM8 13C5.67 13 1 14.17 1 16.5V19H15V16.5C15 14.17 10.33 13 8 13ZM16 13C15.71 13 15.38 13.02 15.03 13.05C16.19 13.89 17 15.03 17 16.5V19H23V16.5C23 14.17 18.33 13 16 13Z',
    Analytics: 'M3 3V21H21M7 16L11 12L14 15L19 9',
    Predictions: 'M4 19L9 13L13 16L20 8M20 8H15M20 8V13',
    Gallery: 'M4 19H20M5 16L9 11L13 14L18 8L20 10V5H15',
};

const iconPathFor = (label) => iconPathByLabel[label] || iconPathByLabel.Dashboard;

const mobileActivePulseKey = ref(0);

watch(() => page.url, () => {
    mobileActivePulseKey.value += 1;
    showingNavigationDropdown.value = false;
});
</script>

<template>
    <div>
        <div class="min-h-screen" :class="isDarkMode ? 'bg-[#070b08] text-emerald-100' : 'bg-gray-100 text-gray-900'">
            <nav
                class="sticky top-0 z-50 border-b backdrop-blur"
                :class="isDarkMode ? 'border-emerald-900/70 bg-[#0b120f]/97' : 'border-gray-100 bg-white/95'"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')" class="flex items-center gap-2">
                                    <HubFcLogo class-name="h-8 w-8" />
                                    <div class="leading-tight">
                                        <p class="font-script text-sm tracking-wide font-bold" :class="isDarkMode ? 'text-yellow-300 drop-shadow-[0_0_8px_rgba(250,204,21,0.45)]' : 'text-amber-600'">HUBFC</p>
                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700">LearningHub</p>
                                    </div>
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('blogs.index')"
                                    :active="route().current('blogs.*')"
                                >
                                    Blogs
                                </NavLink>
                                <NavLink
                                    :href="route('players.index')"
                                    :active="route().current('players.*')"
                                >
                                    Players
                                </NavLink>
                                <NavLink
                                    :href="route('team.index')"
                                    :active="route().current('team.*')"
                                >
                                    Team
                                </NavLink>
                                <NavLink
                                    :href="route('matches.index')"
                                    :active="route().current('matches.*')"
                                >
                                    Matches
                                </NavLink>
                                <NavLink
                                    :href="route('training.index')"
                                    :active="route().current('training.*')"
                                >
                                    Training
                                </NavLink>
                                <NavLink
                                    v-if="userRole === 'coach' || userRole === 'admin'"
                                    :href="route('events.index')"
                                    :active="route().current('events.*')"
                                >
                                    Events
                                </NavLink>
                                <NavLink
                                    v-if="userRole === 'coach' || userRole === 'admin'"
                                    :href="route('users.index')"
                                    :active="route().current('users.*')"
                                >
                                    Users
                                </NavLink>
                                <NavLink
                                    v-if="userRole === 'coach' || userRole === 'admin'"
                                    :href="route('analytics.index')"
                                    :active="route().current('analytics.*')"
                                >
                                    Analytics
                                </NavLink>
                                <NavLink
                                    v-if="userRole === 'coach' || userRole === 'admin'"
                                    :href="route('predictions.index')"
                                    :active="route().current('predictions.*')"
                                >
                                    Predictions
                                </NavLink>
                                <NavLink
                                    v-if="userRole === 'coach' || userRole === 'admin'"
                                    :href="route('gallery.index')"
                                    :active="route().current('gallery.*')"
                                >
                                    Gallery
                                </NavLink>
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <button
                                type="button"
                                class="theme-toggle-glow me-3 inline-flex h-9 w-9 items-center justify-center text-amber-500 transition hover:text-amber-400"
                                @click="toggleThemeMode"
                            >
                                <svg v-if="!isDarkMode" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                                </svg>
                                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
                                </svg>
                            </button>

                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent px-3 py-2 text-sm font-medium leading-4 transition duration-150 ease-in-out focus:outline-none"
                                                :class="isDarkMode ? 'bg-[#111714] text-emerald-200 hover:text-emerald-100' : 'bg-white text-gray-500 hover:text-gray-700'"
                                            >
                                                {{ $page.props.auth.user.name }}
                                                <span class="ms-2 rounded-full px-2 py-0.5 text-xs font-semibold" :class="isDarkMode ? 'bg-emerald-900 text-[#f4d35e]' : 'bg-indigo-100 text-indigo-700'">
                                                    {{ $page.props.auth.user.role }}
                                                </span>

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <div class="-me-1 flex items-center sm:hidden">
                            <button
                                type="button"
                                class="theme-toggle-glow me-2 inline-flex h-10 w-10 items-center justify-center text-amber-500 transition hover:text-amber-400 focus:outline-none"
                                @click="toggleThemeMode"
                            >
                                <svg v-if="!isDarkMode" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                                </svg>
                                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                class="group inline-flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 transition duration-200 hover:bg-emerald-100 focus:outline-none"
                                aria-label="Toggle extra menu"
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                            >
                                <span class="relative block h-4 w-5">
                                    <span
                                        class="absolute left-0 h-0.5 w-5 rounded-full bg-current transition-all duration-200"
                                        :class="showingNavigationDropdown ? 'top-1.5 rotate-45' : 'top-0'"
                                    />
                                    <span
                                        class="absolute left-0 top-1.5 h-0.5 w-5 rounded-full bg-current transition-all duration-200"
                                        :class="showingNavigationDropdown ? 'opacity-0' : 'opacity-100'"
                                    />
                                    <span
                                        class="absolute left-0 h-0.5 w-5 rounded-full bg-current transition-all duration-200"
                                        :class="showingNavigationDropdown ? 'top-1.5 -rotate-45' : 'top-3'"
                                    />
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </nav>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <button
                    v-if="showingNavigationDropdown"
                    class="fixed inset-0 z-40 bg-emerald-950/25 backdrop-blur-[1px] sm:hidden"
                    aria-label="Close extra menu overlay"
                    @click="showingNavigationDropdown = false"
                />
            </Transition>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-3 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="translate-y-2 opacity-0"
            >
                <div
                    v-if="showingNavigationDropdown"
                    class="fixed right-3 top-[4.3rem] z-50 w-60 rounded-2xl border p-3 shadow-2xl ring-1 backdrop-blur-xl sm:hidden"
                    :class="isDarkMode ? 'border-emerald-900/80 bg-[#111714]/95 ring-emerald-900/50' : 'border-emerald-200 bg-white/95 ring-black/5'"
                >
                    <p class="mb-2 px-1 text-[11px] font-semibold uppercase tracking-wide" :class="isDarkMode ? 'text-emerald-300' : 'text-emerald-700'">More</p>

                    <div class="space-y-1.5">
                        <Link
                            v-for="item in mobileExtraNavigation"
                            :key="`extra-${item.href}`"
                            :href="route(item.href)"
                            class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold transition"
                            :class="route().current(item.active)
                                ? 'text-amber-500 drop-shadow-[0_0_6px_rgba(245,158,11,0.45)]'
                                : 'text-emerald-800 hover:text-emerald-700'"
                            @click="showingNavigationDropdown = false"
                        >
                            <span>{{ item.label }}</span>
                            <span class="text-xs opacity-70">→</span>
                        </Link>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <Link
                            :href="route('profile.edit')"
                            class="rounded-xl border px-3 py-2 text-center text-sm font-semibold transition"
                            :class="isDarkMode ? 'border-emerald-800 bg-[#0d0f0e] text-emerald-200 hover:bg-emerald-900/30' : 'border-emerald-200 bg-white text-emerald-800 hover:bg-emerald-50'"
                            @click="showingNavigationDropdown = false"
                        >
                            Profile
                        </Link>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-xl border px-3 py-2 text-center text-sm font-semibold transition"
                            :class="isDarkMode ? 'border-red-900/60 bg-red-900/20 text-red-300 hover:bg-red-900/35' : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100'"
                            @click="showingNavigationDropdown = false"
                        >
                            Log Out
                        </Link>
                    </div>
                </div>
            </Transition>

            <!-- Page Heading -->
            <header
                class="shadow"
                :class="isDarkMode ? 'bg-[#0d0f0e]' : 'bg-white'"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-2 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="pb-20 sm:pb-0">
                <slot />
            </main>

            <footer class="border-t px-4 py-4 text-center text-xs sm:px-6 lg:px-8" :class="isDarkMode ? 'border-emerald-900/60 bg-[#0d0f0e] text-emerald-300' : 'border-emerald-200 bg-white text-emerald-700'">
                © {{ new Date().getFullYear() }} HubFC · LearningHub Academy
            </footer>

            <div class="fixed inset-x-0 bottom-0 z-40 border-t backdrop-blur-md sm:hidden" :class="isDarkMode ? 'border-emerald-900/70 bg-[#0d0f0e]/95' : 'border-emerald-200 bg-white/95'">
                <div class="mx-auto grid max-w-md grid-cols-5 gap-1 px-2 py-2">
                    <Link
                        v-for="item in mobileNavigation"
                        :key="`mobile-tab-${item.href}`"
                        :href="route(item.href)"
                        class="group flex flex-col items-center justify-center rounded-xl px-2 py-1.5 transition"
                        :class="route().current(item.active)
                            ? 'text-amber-300 mobile-active-gold-pulse'
                            : 'text-emerald-500 hover:text-emerald-700'"
                    >
                        <span
                            :key="`mobile-icon-${item.href}-${route().current(item.active) ? mobileActivePulseKey : 0}`"
                            class="flex h-6 w-6 items-center justify-center"
                            :class="route().current(item.active) ? 'drop-shadow-[0_0_8px_rgba(245,158,11,0.6)] mobile-active-gold-pulse' : ''"
                        >
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" aria-hidden="true">
                                <path
                                    :d="iconPathFor(item.label)"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </span>
                        <span class="mt-0.5 text-[11px] font-semibold">{{ item.label }}</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes mobileGoldPulse {
    0% {
        transform: scale(0.98);
        opacity: 0.86;
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.12);
    }

    50% {
        transform: scale(1.02);
        opacity: 1;
        box-shadow: 0 0 10px rgba(245, 158, 11, 0.3);
    }

    100% {
        transform: scale(1);
        opacity: 1;
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.12);
    }
}

.mobile-active-gold-pulse {
    animation: mobileGoldPulse 2.6s ease-in-out infinite;
}
</style>
