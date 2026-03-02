<script setup>
import HubFcLogo from '@/Components/HubFcLogo.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    categories: { type: Array, default: () => [] },
    selectedCategory: { type: String, default: null },
    images: { type: Array, default: () => [] },
    pagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, has_more: false }),
    },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth.user));
const mobileMenuOpen = ref(false);

const selectedCategory = ref(props.selectedCategory || null);
const galleryItems = ref([...(props.images || [])]);
const currentPage = ref(props.pagination?.current_page || 1);
const hasMore = ref(Boolean(props.pagination?.has_more));
const isLoading = ref(false);
const sentinelRef = ref(null);
let observer = null;

const activeNavClass = 'rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.55)]';
const inactiveNavClass = 'rounded-full px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700 transition hover:text-emerald-900';

const previewCardClass = (index) => {
    const palette = [
        'from-emerald-950 via-emerald-900 to-black',
        'from-cyan-950 via-slate-900 to-black',
        'from-indigo-950 via-slate-900 to-black',
        'from-violet-950 via-slate-900 to-black',
    ];

    return palette[index % palette.length];
};

const applyCategoryFilter = async (slug) => {
    selectedCategory.value = slug;
    currentPage.value = 1;
    hasMore.value = true;
    galleryItems.value = [];

    await fetchPage(1, true);

    const query = slug ? `?category=${encodeURIComponent(slug)}` : '';
    window.history.replaceState({}, '', `${route('gallery.public.index')}${query}`);
};

const fetchPage = async (targetPage, replace = false) => {
    if (isLoading.value) {
        return;
    }

    isLoading.value = true;

    try {
        const response = await window.axios.get(route('gallery.public.feed'), {
            params: {
                page: targetPage,
                category: selectedCategory.value || undefined,
            },
        });

        const payload = response.data || {};
        const incoming = payload.images || [];

        if (replace) {
            galleryItems.value = incoming;
        } else {
            galleryItems.value = [...galleryItems.value, ...incoming];
        }

        currentPage.value = payload.pagination?.current_page || targetPage;
        hasMore.value = Boolean(payload.pagination?.has_more);
    } finally {
        isLoading.value = false;
    }
};

const loadNext = async () => {
    if (!hasMore.value || isLoading.value) {
        return;
    }

    await fetchPage(currentPage.value + 1);
};

const setupObserver = () => {
    if (!sentinelRef.value) {
        return;
    }

    observer = new IntersectionObserver((entries) => {
        if (entries[0]?.isIntersecting) {
            loadNext();
        }
    }, { threshold: 0.2 });

    observer.observe(sentinelRef.value);
};

onMounted(() => {
    setupObserver();
});

watch(sentinelRef, () => {
    if (observer) {
        observer.disconnect();
        observer = null;
    }

    setupObserver();
});

onBeforeUnmount(() => {
    if (observer) {
        observer.disconnect();
        observer = null;
    }
});
</script>

<template>
    <Head title="HubFC Gallery - LearningHub Academy">
        <meta name="description" content="Explore LearningHub Academy HubFC gallery: training, matchday and school football moments in a futuristic visual feed." />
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
                    <Link :href="route('events.public.index')" :class="inactiveNavClass">Events</Link>
                    <Link :href="route('blog.public.index')" :class="inactiveNavClass">Blogs</Link>
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" :class="inactiveNavClass">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" :class="inactiveNavClass">Matches</Link>
                    <Link :href="route('gallery.public.index')" :class="activeNavClass">Gallery</Link>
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
                    <Link :href="isAuthenticated ? route('team.index') : route('team.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Team</Link>
                    <Link :href="isAuthenticated ? route('matches.index') : route('matches.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-emerald-800 hover:text-emerald-700" @click="mobileMenuOpen = false">Matches</Link>
                    <Link :href="route('gallery.public.index')" class="rounded-md px-3 py-2 text-sm font-semibold text-amber-600 drop-shadow-[0_0_6px_rgba(245,158,11,0.45)]" @click="mobileMenuOpen = false">Gallery</Link>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-5 py-10 sm:px-8 lg:px-10">
            <section class="mb-6 overflow-hidden rounded-3xl border border-emerald-200 bg-gradient-to-r from-emerald-950 via-cyan-950 to-black p-6 text-white shadow-xl">
                <h1 class="text-3xl font-black text-amber-300 sm:text-4xl">Infinity Gallery</h1>
                <p class="mt-2 text-sm text-emerald-100 sm:text-base">A futuristic showcase of LearningHub Academy football moments. Scroll to continuously load more.</p>
            </section>

            <section class="mb-6 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition"
                    :class="!selectedCategory ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                    @click="applyCategoryFilter(null)"
                >
                    All Categories
                </button>
                <button
                    v-for="category in categories"
                    :key="`cat-${category.id}`"
                    type="button"
                    class="rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide transition"
                    :class="selectedCategory === category.slug ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                    @click="applyCategoryFilter(category.slug)"
                >
                    {{ category.name }} ({{ category.images_count }})
                </button>
            </section>

            <section>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <article
                        v-for="(image, index) in galleryItems"
                        :key="`gallery-image-${image.id}`"
                        class="group overflow-hidden rounded-2xl border border-emerald-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-xl"
                    >
                        <div class="relative">
                            <img :src="image.image_url" :alt="image.title || 'Gallery image'" class="h-56 w-full object-cover" loading="lazy" />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-transparent opacity-85 transition group-hover:opacity-95"></div>
                            <div class="absolute bottom-0 left-0 right-0 p-3">
                                <p class="text-xs font-bold uppercase tracking-wide text-emerald-100">{{ image.category?.name || 'Gallery' }}</p>
                                <p class="line-clamp-1 text-sm font-semibold text-white">{{ image.title || `HubFC Image ${index + 1}` }}</p>
                            </div>
                        </div>
                        <div class="bg-gradient-to-r p-3 text-xs" :class="previewCardClass(index)">
                            <p class="line-clamp-2 text-emerald-100">{{ image.caption || 'LearningHub Academy football spirit in action.' }}</p>
                        </div>
                    </article>
                </div>

                <div v-if="galleryItems.length === 0 && !isLoading" class="rounded-xl border border-emerald-200 bg-white p-6 text-center text-sm text-emerald-700">
                    No images found in this category yet.
                </div>

                <div ref="sentinelRef" class="mt-8 flex items-center justify-center">
                    <div v-if="isLoading" class="rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700">
                        Loading more moments...
                    </div>
                    <div v-else-if="!hasMore && galleryItems.length > 0" class="rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-700">
                        End of gallery feed
                    </div>
                </div>
            </section>
        </main>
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

.line-clamp-2 {
    display: -webkit-box;
    line-clamp: 2;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
