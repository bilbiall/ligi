<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    matches: {
        type: Array,
        default: () => [],
    },
    sort: {
        type: String,
        default: 'asc',
    },
});

const categoryBadgeClass = (category) => {
    return category === 'league'
        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
        : 'border-emerald-200 bg-emerald-50 text-emerald-700';
};

const categoryLabel = (category) => category === 'league' ? 'League' : 'Friendly';
</script>

<template>
    <Head title="Matches" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-2">
                <div class="flex gap-2">
                    <Link
                        :href="route('matches.index', { sort: sort === 'asc' ? 'desc' : 'asc' })"
                        class="rounded-md border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                    >
                        {{ sort === 'asc' ? 'Oldest First' : 'Newest First' }}
                    </Link>
                    <Link
                        v-if="$page.props.auth.user.role === 'coach'"
                        :href="route('matches.create')"
                        class="rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-500"
                    >
                        Add Match
                    </Link>
                </div>
            </div>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                <div
                    v-for="match in matches"
                    :key="`match-card-${match.id}`"
                    class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ new Date(match.match_date).toLocaleString() }}</p>
                            <h3 class="mt-1 text-lg font-black text-emerald-900">HubFC vs {{ match.opponent }}</h3>
                            <p class="text-sm text-emerald-700">{{ match.location }}</p>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="rounded-full border px-2 py-1 text-[11px] font-semibold" :class="categoryBadgeClass(match.category)">
                                {{ categoryLabel(match.category) }}
                            </span>
                            <Link
                                :href="route('matches.show', match.id)"
                                class="rounded-md border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                            >
                                Details
                            </Link>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                        <div class="text-center">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-600">Score</p>
                            <p class="text-3xl font-black text-emerald-900">{{ match.our_score ?? 0 }}<span class="mx-2 text-emerald-400">:</span>{{ match.opponent_score ?? 0 }}</p>
                            <p class="mt-1 text-[11px] font-semibold text-amber-700">Formation: {{ match.formation || '4-3-3' }}</p>
                        </div>
                    </div>
                </div>

                <div v-if="matches.length === 0" class="rounded-xl border border-emerald-200 bg-white p-6 text-center text-sm text-emerald-700 lg:col-span-2">
                    No matches scheduled.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
