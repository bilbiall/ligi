<script setup>
import { computed, h, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    blog: { type: Object, required: true },
});

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth.user));

const voteForm = useForm({});
const commentForm = useForm({ content: '' });
const visibleCommentsCount = ref(5);

const visibleComments = computed(() => (props.blog.comments || []).slice(0, visibleCommentsCount.value));
const remainingComments = computed(() => Math.max(0, (props.blog.comments || []).length - visibleCommentsCount.value));

const toggleVote = () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    voteForm.post(route('blog.vote.toggle', props.blog.id), { preserveScroll: true });
};

const submitComment = () => {
    if (!isAuthenticated.value) {
        router.visit(route('login'));
        return;
    }

    commentForm.post(route('blog.comments.store', props.blog.id), {
        preserveScroll: true,
        onSuccess: () => {
            commentForm.reset();
            visibleCommentsCount.value = Math.max(5, visibleCommentsCount.value + 1);
        },
    });
};

const loadMoreComments = () => {
    visibleCommentsCount.value += 5;
};

const getInitials = (name) => {
    if (!name) return '?';
    return name.split(' ').map((word) => word[0]).join('').toUpperCase().slice(0, 2);
};

const formatDate = (dateString) => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
};

const renderComponent = (component) => {
    if (!component || !component.type) {
        return null;
    }

    if (component.type === 'heading') {
        const level = component.level || 2;
        const classes = {
            1: 'mt-8 mb-4 text-4xl font-black text-emerald-100',
            2: 'mt-7 mb-3 text-3xl font-black text-emerald-100',
            3: 'mt-6 mb-3 text-2xl font-bold text-emerald-100',
            4: 'mt-5 mb-2 text-xl font-bold text-emerald-100',
        };
        return h(`h${level}`, { class: classes[level] || classes[2] }, component.content || '');
    }

    if (component.type === 'paragraph') {
        return h('p', { class: 'mb-4 leading-relaxed text-emerald-50/90' }, component.content || '');
    }

    if (component.type === 'image') {
        return h('figure', { class: 'my-6' }, [
            h('img', {
                src: component.url,
                alt: component.alt || '',
                class: 'w-full rounded-xl border border-emerald-700/50 shadow-lg',
            }),
            component.caption
                ? h('figcaption', { class: 'mt-2 text-sm text-emerald-200/80 italic' }, component.caption)
                : null,
        ]);
    }

    if (component.type === 'link') {
        return h(
            'a',
            {
                href: component.url,
                target: '_blank',
                rel: 'noopener noreferrer',
                class: 'inline-flex items-center gap-2 text-[#d4af37] underline decoration-2 underline-offset-4 hover:text-[#f4d35e]',
            },
            [component.text || component.url || 'Read more', h('span', '↗')],
        );
    }

    return null;
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-[#050805] via-[#0a120c] to-[#0f1a10] text-emerald-50">
        <div class="relative h-[55vh] overflow-hidden">
            <img v-if="blog.cover_image" :src="blog.cover_image" :alt="blog.title" class="h-full w-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/55 to-transparent"></div>

            <div class="absolute left-0 right-0 top-6 px-6">
                <div class="mx-auto max-w-5xl">
                    <Link :href="route('blog.public.index')" class="inline-flex items-center gap-2 rounded-full border border-emerald-400/40 bg-black/50 px-4 py-2 text-xs font-bold uppercase tracking-wide text-emerald-200 hover:bg-black/70">
                        ← Back to Blogs
                    </Link>
                </div>
            </div>

            <div class="absolute bottom-0 left-0 right-0 px-6 pb-10">
                <div class="mx-auto max-w-5xl">
                    <h1 class="text-4xl font-black leading-tight text-[#f4d35e] md:text-6xl">{{ blog.title }}</h1>
                    <p class="mt-4 text-lg text-emerald-100/90">{{ blog.excerpt }}</p>

                    <div class="mt-6 flex flex-wrap items-center gap-4 text-sm">
                        <div class="inline-flex items-center gap-2 rounded-full bg-emerald-900/50 px-3 py-1">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-700 text-xs font-bold">{{ getInitials(blog.author) }}</span>
                            <span class="font-semibold">{{ blog.author || 'HubFC' }}</span>
                        </div>
                        <span class="rounded-full bg-black/50 px-3 py-1">{{ formatDate(blog.created_at) }}</span>
                        <span class="rounded-full bg-black/50 px-3 py-1">{{ blog.read_time || 1 }} min read</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mx-auto grid max-w-5xl gap-6 px-6 py-10 lg:grid-cols-3">
            <article class="lg:col-span-2 rounded-2xl border border-emerald-700/40 bg-black/35 p-6 shadow-2xl">
                <div class="prose prose-invert max-w-none">
                    <component v-for="(component, index) in blog.components || []" :key="index" :is="renderComponent(component)" />
                </div>
            </article>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-emerald-700/40 bg-black/35 p-5">
                    <h3 class="text-lg font-black text-[#f4d35e]">Community Pulse</h3>
                    <button type="button" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border px-4 py-3 text-sm font-bold transition" :class="blog.has_voted ? 'border-[#d4af37] bg-[#d4af37]/20 text-[#f4d35e]' : 'border-emerald-500/40 bg-emerald-900/30 text-emerald-100 hover:bg-emerald-800/40'" @click="toggleVote">
                        <span class="text-xl leading-none">↑</span>
                        <span>{{ blog.has_voted ? 'Voted' : 'Vote Up' }}</span>
                        <span class="rounded-full bg-black/35 px-2 py-0.5 text-xs">{{ blog.votes_count || 0 }}</span>
                    </button>
                    <p class="mt-2 text-xs text-emerald-200/80">Votes from logged-in users only.</p>
                </section>

                <section class="rounded-2xl border border-emerald-700/40 bg-black/35 p-5">
                    <h3 class="text-lg font-black text-[#f4d35e]">Comments</h3>

                    <form v-if="isAuthenticated" class="mt-3" @submit.prevent="submitComment">
                        <textarea v-model="commentForm.content" rows="4" class="w-full rounded-xl border border-emerald-600/50 bg-black/40 text-sm text-emerald-50 placeholder:text-emerald-200/60" placeholder="Share your thoughts..."></textarea>
                        <p v-if="commentForm.errors.content" class="mt-1 text-xs font-semibold text-red-300">{{ commentForm.errors.content }}</p>
                        <button type="submit" class="mt-3 rounded-full bg-emerald-700 px-4 py-2 text-xs font-black uppercase tracking-wide text-white hover:bg-emerald-600" :disabled="commentForm.processing">
                            {{ commentForm.processing ? 'Posting...' : 'Post Comment' }}
                        </button>
                    </form>

                    <div v-else class="mt-3 rounded-xl border border-emerald-700/50 bg-black/25 p-3 text-sm text-emerald-100">
                        <p>Log in to add your comment.</p>
                        <Link :href="route('login')" class="mt-2 inline-flex rounded-full bg-emerald-700 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white hover:bg-emerald-600">
                            Log in
                        </Link>
                    </div>

                    <div class="mt-4 space-y-3">
                        <article v-for="comment in visibleComments" :key="comment.id" class="rounded-xl border border-emerald-700/40 bg-black/30 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-emerald-200">{{ comment.user?.name || 'Member' }}</p>
                                <p class="text-[11px] text-emerald-300/70">{{ formatDate(comment.created_at) }}</p>
                            </div>
                            <p class="mt-1 text-sm text-emerald-50/90">{{ comment.content }}</p>
                        </article>

                        <button
                            v-if="remainingComments > 0"
                            type="button"
                            class="w-full rounded-xl border border-emerald-600/50 bg-emerald-900/20 px-3 py-2 text-xs font-bold uppercase tracking-wide text-emerald-100 transition hover:bg-emerald-800/35"
                            @click="loadMoreComments"
                        >
                            Load more comments ({{ remainingComments }})
                        </button>

                        <p v-if="(blog.comments || []).length === 0" class="text-xs text-emerald-300/80">No comments yet.</p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
