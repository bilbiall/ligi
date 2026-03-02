<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const defaultAvatar = '/img/default-player-avatar.svg';

const getPlayerAvatar = (player) => player?.profile_image_url || defaultAvatar;

const teamChartMode = ref('goals');
const teamChartModeStorageKey = 'dashboard.teamChartMode';
const playerChartMode = ref('goals');
const playerChartModeStorageKey = 'dashboard.playerChartMode';
const selectedPlayerId = ref(null);
const selectedPlayerStorageKey = 'dashboard.selectedPlayerId';

const props = defineProps({
    upcomingMatches: {
        type: Array,
        default: () => [],
    },
    recentResults: {
        type: Array,
        default: () => [],
    },
    teamSummary: {
        type: Object,
        default: () => ({}),
    },
    formSeries: {
        type: Array,
        default: () => [],
    },
    maxGoalsInForm: {
        type: Number,
        default: 1,
    },
    playerTrends: {
        type: Array,
        default: () => [],
    },
    maxPlayerTrendValue: {
        type: Number,
        default: 1,
    },
    topPlayers: {
        type: Array,
        default: () => [],
    },
    teammateStats: {
        type: Array,
        default: () => [],
    },
    myPlayerSummary: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const isPlayer = computed(() => page.props.auth.user.role === 'player');

const goalsBarHeight = (value) => {
    const max = props.maxGoalsInForm || 1;
    return Math.max(10, Math.round((value / max) * 100));
};

const cardsBarHeight = (value) => {
    return Math.max(10, Math.round((value / 6) * 100));
};

const teamWinsBarHeight = (value) => {
    return Math.max(10, Math.round((value / 3) * 100));
};

const selectedPlayer = computed(() => {
    if (!props.playerTrends.length) {
        return null;
    }

    const byId = props.playerTrends.find((player) => Number(player.id) === Number(selectedPlayerId.value));
    return byId || props.playerTrends[0];
});

const playerValueMax = computed(() => {
    if (playerChartMode.value === 'minutes') {
        return 130;
    }

    return props.maxPlayerTrendValue || 1;
});

const playerBarHeight = (value) => {
    const max = playerValueMax.value || 1;
    return Math.max(10, Math.round((Number(value || 0) / max) * 100));
};

onMounted(() => {
    const storedTeamMode = window.sessionStorage.getItem(teamChartModeStorageKey);
    if (storedTeamMode === 'goals' || storedTeamMode === 'wins') {
        teamChartMode.value = storedTeamMode;
    }

    const storedPlayerMode = window.sessionStorage.getItem(playerChartModeStorageKey);
    if (storedPlayerMode === 'goals' || storedPlayerMode === 'minutes') {
        playerChartMode.value = storedPlayerMode;
    }

    const storedPlayerId = window.sessionStorage.getItem(selectedPlayerStorageKey);
    if (storedPlayerId) {
        selectedPlayerId.value = Number(storedPlayerId);
    }

    if (!selectedPlayerId.value && props.playerTrends.length > 0) {
        selectedPlayerId.value = props.playerTrends[0].id;
    }
});

watch(teamChartMode, (mode) => {
    window.sessionStorage.setItem(teamChartModeStorageKey, mode);
});

watch(playerChartMode, (mode) => {
    window.sessionStorage.setItem(playerChartModeStorageKey, mode);
});

watch(selectedPlayerId, (playerId) => {
    if (playerId) {
        window.sessionStorage.setItem(selectedPlayerStorageKey, String(playerId));
    }
});

watch(() => props.playerTrends, () => {
    if (!props.playerTrends.length) {
        return;
    }

    if (isPlayer.value) {
        const ownTrend = props.playerTrends.find((player) => Number(player.id) === Number(page.props.auth.user.id));
        if (ownTrend) {
            selectedPlayerId.value = ownTrend.id;
            return;
        }
    }

    if (!selectedPlayerId.value) {
        selectedPlayerId.value = props.playerTrends[0].id;
    }
}, { immediate: true });
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Matches Played</p>
                        <p class="mt-1 text-2xl font-black text-emerald-900">{{ teamSummary.played ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Goals Scored</p>
                        <p class="mt-1 text-2xl font-black text-emerald-900">{{ teamSummary.goals_for ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Assists</p>
                        <p class="mt-1 text-2xl font-black text-emerald-900">{{ teamSummary.assists ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Yellow Cards</p>
                        <p class="mt-1 text-2xl font-black text-amber-700">{{ teamSummary.yellow_cards ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Avg Goals / Match</p>
                        <p class="mt-1 text-2xl font-black text-emerald-900">{{ teamSummary.avg_goals ?? 0 }}</p>
                    </div>
                </section>

                <section v-if="isPlayer && myPlayerSummary" class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-emerald-900">My Performance Snapshot</h3>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Read-only personal stats</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Appearances</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.appearances }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Goals</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.goals }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Assists</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.assists }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Minutes</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.minutes }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Position</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.position || '-' }}</p>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-[11px] font-semibold uppercase text-emerald-700">Clean Sheets</p>
                            <p class="mt-1 text-xl font-black text-emerald-900">{{ myPlayerSummary.clean_sheets ?? 0 }}</p>
                        </div>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-emerald-900">Recent Team Activity (Last 5)</h3>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide transition"
                                    :class="teamChartMode === 'goals' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                                    @click="teamChartMode = 'goals'"
                                >
                                    Goals
                                </button>
                                <button
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide transition"
                                    :class="teamChartMode === 'wins' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                                    @click="teamChartMode = 'wins'"
                                >
                                    Wins / Pts
                                </button>
                                <span class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Last {{ formSeries.length }} played</span>
                            </div>
                        </div>

                        <div v-if="formSeries.length > 0" class="-mx-2 overflow-x-auto px-2 pb-2 sm:mx-0 sm:px-0">
                            <div class="flex min-w-[520px] items-end gap-2 sm:min-w-[640px] sm:gap-3">
                                <div v-for="match in formSeries" :key="`form-${match.id}`" class="w-[72px] shrink-0 text-center sm:w-20">
                                    <div v-if="teamChartMode === 'goals'" class="mx-auto flex h-36 items-end justify-center gap-1">
                                        <div class="w-4 rounded-t bg-emerald-500/90" :style="{ height: `${goalsBarHeight(match.goals_for)}%` }" :title="`Goals For: ${match.goals_for}`" />
                                        <div class="w-4 rounded-t bg-cyan-500/90" :style="{ height: `${goalsBarHeight(match.assists)}%` }" :title="`Assists: ${match.assists}`" />
                                    </div>
                                    <div v-else class="mx-auto flex h-36 items-end justify-center">
                                        <div class="w-4 rounded-t bg-emerald-500/90" :style="{ height: `${teamWinsBarHeight(match.win_flag)}%` }" :title="`Win: ${match.win_flag ? 'Yes' : 'No'}`" />
                                        <div class="w-4 rounded-t bg-indigo-500/90" :style="{ height: `${teamWinsBarHeight(match.points)}%` }" :title="`Points: ${match.points}`" />
                                    </div>
                                    <p class="mt-2 text-[10px] font-semibold text-emerald-700">{{ match.label }}</p>
                                    <p class="truncate text-[10px] text-emerald-600">vs {{ match.opponent }}</p>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center gap-3 text-[10px] font-semibold text-emerald-700">
                                <template v-if="teamChartMode === 'goals'">
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500" />GF</span>
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-cyan-500" />A</span>
                                </template>
                                <template v-else>
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500" />Win (1/0)</span>
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-indigo-500" />Points (3/1)</span>
                                </template>
                            </div>
                            <p class="mt-2 text-[11px] text-emerald-700 sm:hidden">Swipe left/right to view all matches.</p>
                        </div>
                        <p v-else class="text-sm text-emerald-700">No completed matches yet to chart.</p>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <h3 class="text-lg font-bold text-emerald-900">Player Last 5 Games</h3>
                            <div class="flex items-center gap-2">
                                <select
                                    v-model="selectedPlayerId"
                                    class="rounded-md border-gray-300 text-xs font-semibold text-emerald-800 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option v-for="player in playerTrends" :key="`player-trend-${player.id}`" :value="player.id">
                                        #{{ player.jersey_number || '-' }} {{ player.name }}
                                    </option>
                                </select>
                                <button
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide transition"
                                    :class="playerChartMode === 'goals' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                                    @click="playerChartMode = 'goals'"
                                >
                                    G/A
                                </button>
                                <button
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide transition"
                                    :class="playerChartMode === 'minutes' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200'"
                                    @click="playerChartMode = 'minutes'"
                                >
                                    Minutes
                                </button>
                            </div>
                        </div>

                        <div v-if="selectedPlayer && selectedPlayer.matches.length > 0" class="-mx-2 overflow-x-auto px-2 pb-2 sm:mx-0 sm:px-0">
                            <div class="mb-3 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                <div class="relative">
                                    <img :src="getPlayerAvatar(selectedPlayer)" :alt="selectedPlayer.name" class="h-10 w-10 rounded-full border-2 border-emerald-200 object-cover">
                                    <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1 py-0 text-[9px] font-bold text-white">{{ selectedPlayer.jersey_number || '-' }}</span>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-emerald-900">{{ selectedPlayer.name }}</p>
                                    <p class="text-xs text-emerald-700">{{ selectedPlayer.position || 'POS' }} · Last {{ selectedPlayer.matches.length }} games</p>
                                </div>
                            </div>

                            <div class="flex min-w-[480px] items-end gap-2 sm:min-w-[560px] sm:gap-3">
                                <div v-for="game in selectedPlayer.matches" :key="`player-game-${selectedPlayer.id}-${game.match_id}`" class="w-[72px] shrink-0 text-center sm:w-20">
                                    <div v-if="playerChartMode === 'goals'" class="mx-auto flex h-36 items-end justify-center gap-1">
                                        <div class="w-4 rounded-t bg-emerald-500/90" :style="{ height: `${playerBarHeight(game.goals)}%` }" :title="`Goals: ${game.goals}`" />
                                        <div class="w-4 rounded-t bg-cyan-500/90" :style="{ height: `${playerBarHeight(game.assists)}%` }" :title="`Assists: ${game.assists}`" />
                                    </div>
                                    <div v-else class="mx-auto flex h-36 items-end justify-center">
                                        <div class="w-6 rounded-t bg-indigo-500/90" :style="{ height: `${playerBarHeight(game.minutes)}%` }" :title="`Minutes: ${game.minutes}`" />
                                    </div>
                                    <p class="mt-2 text-[10px] font-semibold text-emerald-700">{{ game.label }}</p>
                                    <p class="truncate text-[10px] text-emerald-600">vs {{ game.opponent }}</p>
                                    <p class="mt-1 text-[10px] font-semibold" :class="game.red_cards > 0 || game.yellow_cards >= 2 ? 'text-red-700' : 'text-emerald-700'">
                                        YC {{ game.yellow_cards }} · RC {{ game.red_cards }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center gap-3 text-[10px] font-semibold text-emerald-700">
                                <template v-if="playerChartMode === 'goals'">
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500" />Goals</span>
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-cyan-500" />Assists</span>
                                </template>
                                <template v-else>
                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-indigo-500" />Minutes</span>
                                </template>
                            </div>
                            <p class="mt-2 text-[11px] text-emerald-700 sm:hidden">Swipe left/right to view all games.</p>
                        </div>
                        <p v-else class="text-sm text-emerald-700">No player game stats yet.</p>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-3">
                    <div class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm lg:col-span-2">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-emerald-900">Top Performing Players</h3>
                            <Link
                                :href="route('players.index')"
                                class="text-sm font-medium text-emerald-700 hover:text-emerald-600"
                            >
                                Full players list
                            </Link>
                        </div>

                        <div class="space-y-2">
                            <div
                                v-for="player in topPlayers"
                                :key="`top-player-${player.id}`"
                                class="flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50/50 p-3"
                            >
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <img :src="getPlayerAvatar(player)" :alt="player.name" class="h-10 w-10 rounded-full border-2 border-emerald-200 object-cover">
                                        <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1 py-0 text-[9px] font-bold text-white">{{ player.jersey_number || '-' }}</span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-emerald-900">{{ player.name }}</p>
                                        <p class="text-xs text-emerald-700">{{ player.position || 'POS' }} · Apps {{ player.appearances }}</p>
                                    </div>
                                </div>
                                <div class="text-right text-xs font-semibold text-emerald-800">
                                    <p>G {{ player.goals }} · A {{ player.assists }} · CS {{ player.clean_sheets ?? 0 }}</p>
                                    <p class="text-emerald-600">Impact {{ player.impact_score }}</p>
                                </div>
                            </div>
                            <p
                                v-if="topPlayers.length === 0"
                                class="text-sm text-emerald-700"
                            >
                                Player performance data will appear after match stats are recorded.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-bold text-emerald-900">Upcoming Matches</h3>
                        <div class="space-y-2">
                            <div
                                v-for="match in upcomingMatches"
                                :key="`upcoming-${match.id}`"
                                class="rounded-lg border border-emerald-200 p-3"
                            >
                                <p class="font-semibold text-emerald-900">vs {{ match.opponent }}</p>
                                <p class="text-xs text-emerald-700">{{ match.location }} · {{ new Date(match.match_date).toLocaleString() }}</p>
                            </div>
                            <p v-if="upcomingMatches.length === 0" class="text-sm text-emerald-700">No upcoming matches scheduled.</p>
                        </div>

                        <Link
                            v-if="$page.props.auth.user.role === 'coach'"
                            :href="route('matches.create')"
                            class="block rounded-lg bg-emerald-600 p-3 text-center text-sm font-semibold text-white shadow-sm hover:bg-emerald-500"
                        >
                            Add Match
                        </Link>
                        <Link
                            :href="route('players.index')"
                            class="block rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center text-sm font-semibold text-emerald-900 hover:bg-emerald-100"
                        >
                            View Players
                        </Link>
                    </div>
                </section>

                <section class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-lg font-bold text-emerald-900">Recent Match Stats</h3>
                    <div class="grid gap-3 md:grid-cols-3">
                        <div
                            v-for="match in recentResults"
                            :key="`recent-${match.id}`"
                            class="rounded-lg border border-emerald-200 p-3"
                        >
                            <div class="mb-1 flex items-center justify-between">
                                <p class="font-semibold text-emerald-900">vs {{ match.opponent }}</p>
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Tracked</span>
                            </div>
                            <p class="text-sm text-emerald-700">G {{ match.team_goals ?? 0 }} · A {{ match.team_assists ?? 0 }}</p>
                            <p class="text-xs text-emerald-600">YC {{ match.team_yellow_cards ?? 0 }} · RC {{ match.team_red_cards ?? 0 }}</p>
                            <p class="text-xs text-emerald-600">{{ new Date(match.match_date).toLocaleString() }}</p>
                        </div>
                        <p
                            v-if="recentResults.length === 0"
                            class="text-sm text-emerald-700"
                        >
                            No recent results available.
                        </p>
                    </div>
                </section>

                <section class="rounded-xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-emerald-900">Teammate Stats</h3>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">View-only squad performance</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Player</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Pos</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Apps</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Goals</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Assists</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Clean Sheets</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Minutes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="player in teammateStats" :key="`teammate-${player.id}`">
                                    <td class="px-3 py-2 text-sm text-gray-700">#{{ player.jersey_number ?? '-' }} {{ player.name }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.position || '-' }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.appearances }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.goals }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.assists }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.clean_sheets ?? 0 }}</td>
                                    <td class="px-3 py-2 text-sm text-gray-700">{{ player.minutes }}</td>
                                </tr>
                                <tr v-if="teammateStats.length === 0">
                                    <td colspan="7" class="px-3 py-4 text-center text-sm text-gray-500">No teammate stats available yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
