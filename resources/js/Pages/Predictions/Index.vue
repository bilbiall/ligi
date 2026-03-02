<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    availableFormations: { type: Array, default: () => [] },
    availablePlayers: { type: Array, default: () => [] },
    selectedFormation: { type: String, default: '' },
    selectedPlayers: { type: Array, default: () => [] },
    prediction: {
        type: Object,
        default: () => ({ win: 0, draw: 0, loss: 0, confidence: 'Low', sample_matches: 0, data_note: '' }),
    },
    overallSummary: { type: Object, default: () => ({ matches: 0, win_rate: 0, draw_rate: 0, loss_rate: 0 }) },
    formationStats: { type: Array, default: () => [] },
    playerInsights: { type: Array, default: () => [] },
    sampleSummary: { type: Object, default: () => ({ matches: 0 }) },
});

const form = useForm({
    formation: props.selectedFormation || '',
    players: (props.selectedPlayers || []).map((id) => String(id)),
});

const submitFilters = () => {
    form.get(route('predictions.index'), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

const resetFilters = () => {
    form.formation = '';
    form.players = [];
    submitFilters();
};
</script>

<template>
    <Head title="Match Prediction Lab">
        <meta name="description" content="Predict HubFC match outcomes using formation trends and player impact analytics for LearningHub Academy." />
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-black text-amber-600">Prediction Lab</h2>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-black text-emerald-900">Win Likelihood Engine</h3>
                            <p class="text-xs text-emerald-700">Use historical games to estimate win, draw, and loss probabilities by formation and player combinations.</p>
                        </div>
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Confidence: {{ prediction.confidence }}</span>
                    </div>

                    <form class="grid gap-4 lg:grid-cols-3" @submit.prevent="submitFilters">
                        <label class="block text-sm">
                            <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Formation</span>
                            <select v-model="form.formation" class="mt-1 block w-full rounded-lg border-emerald-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Any formation</option>
                                <option v-for="formation in availableFormations" :key="`f-${formation.id}`" :value="formation.id">
                                    {{ formation.label }}
                                </option>
                            </select>
                        </label>

                        <label class="block text-sm lg:col-span-2">
                            <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Players (multi-select)</span>
                            <select v-model="form.players" multiple class="mt-1 block h-36 w-full rounded-lg border-emerald-200 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option v-for="player in availablePlayers" :key="`p-${player.id}`" :value="String(player.id)">
                                    #{{ player.jersey_number ?? '-' }} {{ player.name }}
                                </option>
                            </select>
                        </label>

                        <div class="flex items-end gap-2 lg:col-span-3">
                            <button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white hover:bg-emerald-500">
                                Run Prediction
                            </button>
                            <button type="button" class="rounded-md border border-emerald-200 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-wide text-emerald-700 hover:bg-emerald-50" @click="resetFilters">
                                Reset
                            </button>
                        </div>
                    </form>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <article class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Win</p>
                            <p class="text-3xl font-black text-emerald-900">{{ prediction.win }}%</p>
                        </article>
                        <article class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-center">
                            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Draw</p>
                            <p class="text-3xl font-black text-amber-800">{{ prediction.draw }}%</p>
                        </article>
                        <article class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-center">
                            <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Loss</p>
                            <p class="text-3xl font-black text-rose-800">{{ prediction.loss }}%</p>
                        </article>
                    </div>

                    <p class="mt-3 text-xs text-emerald-700">Sample matches used: {{ prediction.sample_matches }} · {{ prediction.data_note }}</p>
                </section>

                <section class="grid gap-6 lg:grid-cols-2">
                    <article class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-lg font-black text-emerald-900">Formation Performance</h3>
                        <div class="space-y-2" v-if="formationStats.length > 0">
                            <div v-for="formation in formationStats" :key="`formation-${formation.formation}`" class="flex items-center justify-between rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2">
                                <div>
                                    <p class="text-sm font-bold text-emerald-900">{{ formation.formation }}</p>
                                    <p class="text-xs text-emerald-700">W {{ formation.wins }} · D {{ formation.draws }} · L {{ formation.losses }} · {{ formation.matches }} matches</p>
                                </div>
                                <span class="rounded-full bg-white px-2 py-1 text-xs font-bold text-emerald-700">{{ formation.win_rate }}%</span>
                            </div>
                        </div>
                        <p v-else class="text-sm text-emerald-700">No formation data available yet.</p>
                    </article>

                    <article class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-lg font-black text-emerald-900">Player Win Uplift</h3>
                        <div class="space-y-2" v-if="playerInsights.length > 0">
                            <div v-for="player in playerInsights" :key="`player-${player.id}`" class="flex items-center justify-between rounded-lg border border-emerald-100 bg-white px-3 py-2">
                                <div>
                                    <p class="text-sm font-bold text-emerald-900">#{{ player.jersey_number ?? '-' }} {{ player.name }}</p>
                                    <p class="text-xs text-emerald-700">{{ player.matches }} matches · Win rate {{ player.win_rate }}%</p>
                                </div>
                                <span class="rounded-full px-2 py-1 text-xs font-bold" :class="player.uplift >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'">
                                    {{ player.uplift >= 0 ? '+' : '' }}{{ player.uplift }}%
                                </span>
                            </div>
                        </div>
                        <p v-else class="text-sm text-emerald-700">No player impact records yet.</p>
                    </article>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white p-5 text-xs text-emerald-700 shadow-sm">
                    Baseline history: {{ overallSummary.matches }} games · Win {{ overallSummary.win_rate }}% · Draw {{ overallSummary.draw_rate }}% · Loss {{ overallSummary.loss_rate }}%.
                    Current filter sample: {{ sampleSummary.matches }} matches.
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
