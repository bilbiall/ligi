<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    formationPresets: {
        type: Array,
        default: () => [],
    },
    formationStats: {
        type: Array,
        default: () => [],
    },
    recentMatches: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Tactical Laboratory" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-black text-amber-600">Tactical Laboratory</h2>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-lg font-black text-emerald-900">Formation Intelligence</h3>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Performance Engine</span>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <article
                            v-for="stat in formationStats"
                            :key="`formation-${stat.formation}`"
                            class="rounded-xl border border-emerald-200 bg-gradient-to-br from-emerald-950 via-emerald-900 to-black p-4 text-emerald-100 shadow-lg"
                        >
                            <h4 class="text-xl font-black text-amber-300">{{ stat.formation }}</h4>
                            <p class="mt-1 text-xs uppercase tracking-wide text-emerald-200">{{ stat.rating }}</p>
                            <p class="mt-2 text-sm">Matches: <span class="font-bold">{{ stat.matches }}</span></p>
                            <p class="text-sm">Goals For: <span class="font-bold">{{ stat.goals_for }}</span></p>
                            <p class="text-sm">Goals Against: <span class="font-bold">{{ stat.goals_against }}</span></p>
                            <p class="text-sm">Fouls (Our): <span class="font-bold">{{ stat.fouls_by_us }}</span></p>
                            <p class="mt-2 text-sm font-black text-amber-200">Tactical Score: {{ stat.score }}</p>
                        </article>
                    </div>

                    <p v-if="formationStats.length === 0" class="text-sm text-emerald-700">No formation analytics yet. Add match formations and highlights to activate this lab.</p>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-black text-emerald-900">Recent Formation Usage</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-emerald-100 text-left text-xs uppercase tracking-wide text-emerald-700">
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2">Opponent</th>
                                    <th class="px-3 py-2">Category</th>
                                    <th class="px-3 py-2">Formation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="match in recentMatches" :key="`recent-${match.id}`" class="border-b border-emerald-100">
                                    <td class="px-3 py-2 text-emerald-700">{{ new Date(match.match_date).toLocaleString() }}</td>
                                    <td class="px-3 py-2 text-emerald-900 font-semibold">{{ match.opponent }}</td>
                                    <td class="px-3 py-2 text-emerald-700 uppercase">{{ match.category }}</td>
                                    <td class="px-3 py-2"><span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-bold text-emerald-700">{{ match.formation || 'N/A' }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-2 text-lg font-black text-emerald-900">Available Presets</h3>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="preset in formationPresets" :key="`preset-${preset.id}`" class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                            {{ preset.label }} <span class="opacity-70">({{ preset.type }})</span>
                        </span>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
