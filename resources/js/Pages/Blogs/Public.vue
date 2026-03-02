<script setup>
import HubFcLogo from '@/Components/HubFcLogo.vue';
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    blogs: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const mobileMenuOpen = ref(false);

const getBlogCardClass = (index) => {
    const patterns = [
        'md:col-span-2 xl:col-span-2',
        'md:col-span-1 xl:col-span-1',
        'md:col-span-1 xl:col-span-1',
        'md:col-span-2 xl:col-span-1',
        'md:col-span-1 xl:col-span-2',
        'md:col-span-1 xl:col-span-1',
    ];

    return patterns[index % patterns.length];
};

const getInitials = (name) => {
    if (!name) return '?';
    return name.split(' ')
        .map((word) => word[0])
        .join('')
        .toUpperCase()
        .substring(0, 2);
};

const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};

const heroStyle = computed(() => {
    const heroImage = props.blogs[0]?.cover_image;
    if (!heroImage) {
        return {};
    }

    return {
        backgroundImage: `url('${heroImage}')`,
        backgroundSize: 'cover',
        backgroundPosition: 'center',
    };
});
</script>

<template>
    <Head title="Blogs" />

    <div class="min-h-screen bg-gradient-to-br from-green-50 via-white to-blue-50 dark-blog-page">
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
                    <Link :href="route('blog.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.55)]">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900">Team</Link>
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
                    <Link :href="route('blog.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.45)]" @click="mobileMenuOpen = false">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Gallery</Link>
                </div>
            </div>
        </header>

        <section class="relative overflow-hidden bg-gradient-to-r from-green-600 to-blue-600 py-16 text-white dark-blog-hero" :style="heroStyle">
            <div class="absolute inset-0 bg-emerald-950/55"></div>
            <div class="relative mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                <h1 class="text-4xl font-black md:text-5xl">LearningHub Football Magazine</h1>
                <p class="mt-3 text-base opacity-90 md:text-xl">Stories, insights, and updates from our football community.</p>
            </div>
        </section>

        <main class="mx-auto max-w-7xl px-5 py-12 sm:px-8 lg:px-10">
            <div class="grid auto-rows-auto grid-cols-1 gap-8 md:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="(blog, index) in blogs"
                    :key="blog.id"
                    :href="route('blog.public.show', blog.id)"
                    :class="getBlogCardClass(index)"
                    class="group relative overflow-hidden rounded-xl shadow-lg transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl"
                >
                    <div class="relative overflow-hidden">
                        <img
                            :src="blog.cover_image"
                            :alt="blog.title"
                            class="h-64 w-full object-cover transition-transform duration-700 group-hover:scale-110"
                        />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>

                        <div class="absolute right-4 top-4 rounded-full bg-white/90 px-3 py-1 text-sm font-semibold text-gray-800 backdrop-blur-sm">
                            {{ blog.read_time }} min read
                        </div>
                    </div>

                    <div class="bg-white p-6 dark-blog-card">
                        <h2 class="mb-3 text-2xl font-bold text-gray-900 transition-colors group-hover:text-green-600">
                            {{ blog.title }}
                        </h2>
                        <p class="mb-4 line-clamp-3 text-gray-600 dark-blog-excerpt">
                            {{ blog.excerpt }}
                        </p>

                        <div class="mb-3 flex items-center gap-2 text-xs">
                            <span class="rounded-full bg-amber-100 px-2 py-1 font-bold text-amber-700 dark-blog-chip">↑ {{ blog.votes_count || 0 }}</span>
                            <span class="rounded-full bg-emerald-100 px-2 py-1 font-bold text-emerald-700 dark-blog-chip">💬 {{ blog.comments_count || 0 }}</span>
                        </div>

                        <div class="flex items-center justify-between border-t border-gray-100 pt-4">
                            <div class="flex items-center space-x-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-green-400 to-blue-500 font-bold text-white">
                                    {{ getInitials(blog.author) }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">{{ blog.author }}</p>
                                    <p class="text-xs text-gray-500">{{ formatDate(blog.created_at) }}</p>
                                </div>
                            </div>

                            <div class="text-green-600 transition-transform group-hover:translate-x-2">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </Link>
            </div>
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
.line-clamp-3 {
    display: -webkit-box;
    line-clamp: 3;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

:global(html.theme-dark) .dark-blog-page {
    background: linear-gradient(135deg, #050805 0%, #0a120c 45%, #101a12 100%) !important;
}

:global(html.theme-dark) .dark-blog-hero {
    background: linear-gradient(90deg, #14532d 0%, #1f2937 100%) !important;
}

:global(html.theme-dark) .dark-blog-card {
    background-color: #0f0f0f !important;
    border-top: 1px solid #1f5135;
}

:global(html.theme-dark) .dark-blog-card h2 {
    color: #f4d35e !important;
}

:global(html.theme-dark) .dark-blog-excerpt,
:global(html.theme-dark) .dark-blog-card p,
:global(html.theme-dark) .dark-blog-card .text-gray-500,
:global(html.theme-dark) .dark-blog-card .text-gray-600,
:global(html.theme-dark) .dark-blog-card .text-gray-900 {
    color: #bbf7d0 !important;
}

:global(html.theme-dark) .dark-blog-chip {
    background-color: #123524 !important;
    color: #f4d35e !important;
    border: 1px solid #1f5135;
}
</style>
