<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useThemeMode } from '@/Composables/useThemeMode';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    match: {
        type: Object,
        required: true,
    },
    startingLineup: {
        type: Array,
        default: () => [],
    },
    substitutes: {
        type: Array,
        default: () => [],
    },
    availablePlayers: {
        type: Array,
        default: () => [],
    },
    eventTimeline: {
        type: Array,
        default: () => [],
    },
    matchScore: {
        type: Object,
        default: () => ({ our: 0, opponent: 0 }),
    },
    canEditStats: {
        type: Boolean,
        default: false,
    },
    canEditMatch: {
        type: Boolean,
        default: false,
    },
    availableEventTypes: {
        type: Array,
        default: () => [],
    },
});

const showStatsModal = ref(false);
const showEventsModal = ref(false);
const { isDarkMode } = useThemeMode();

const categoryBadgeClass = computed(() => {
    return props.match.category === 'league'
        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
        : 'border-emerald-200 bg-emerald-50 text-emerald-700';
});

const categoryLabel = computed(() => props.match.category === 'league' ? 'League' : 'Friendly');

const eventIcon = (type) => {
    const icons = {
        goal: '⚽',
        penalty: '🥅',
        foul: '🛑',
        yellow_card: '🟨',
        red_card: '🟥',
    };

    return icons[type] || '•';
};

const eventTypeLabel = (type) => {
    const labels = {
        goal: 'Goal',
        penalty: 'Penalty',
        foul: 'Foul',
        yellow_card: 'Yellow Card',
        red_card: 'Red Card',
    };

    return labels[type] || type;
};

const eventChipClass = (event) => {
    if (isDarkMode.value) {
        return event.team_side === 'our'
            ? 'timeline-event timeline-our border-emerald-700/70 bg-emerald-950/70 text-emerald-100'
            : 'timeline-event timeline-opponent border-red-500/45 bg-[#1b1111] text-red-100';
    }

    if (event.team_side === 'our') {
        return 'timeline-event timeline-our border-emerald-200 bg-emerald-50 text-emerald-700';
    }

    return 'timeline-event timeline-opponent border-slate-200 bg-slate-50 text-slate-700';
};

const eventPulseClass = (event) => {
    if (event.event_type !== 'goal' && event.event_type !== 'penalty') {
        if (event.team_side === 'opponent' && event.event_type === 'foul') {
            return 'timeline-opponent-foul-pulse';
        }

        return '';
    }

    return event.team_side === 'our' ? 'timeline-our-goal-pulse' : 'timeline-opponent-goal-pulse';
};

const eventIconClass = (type) => {
    if (type === 'goal' || type === 'penalty') {
        return 'timeline-icon-goal';
    }

    if (type === 'red_card') {
        return 'timeline-icon-red';
    }

    return '';
};

const teamPillClass = (event) => {
    if (isDarkMode.value) {
        return event.team_side === 'our'
            ? 'timeline-pill timeline-pill-our-dark'
            : 'timeline-pill timeline-pill-opponent-dark';
    }

    return event.team_side === 'our'
        ? 'timeline-pill timeline-pill-our'
        : 'timeline-pill timeline-pill-opponent';
};

const groupedTimeline = computed(() => {
    const firstHalf = props.eventTimeline.filter((event) => Number(event.minute || 0) <= 45);
    const secondHalf = props.eventTimeline.filter((event) => Number(event.minute || 0) > 45);

    return [
        { title: '1st Half', events: firstHalf },
        { title: '2nd Half', events: secondHalf },
    ];
});

const seedRows = () => {
    const current = [...props.startingLineup, ...props.substitutes];

    if (current.length > 0) {
        return current.map((player) => ({
            user_id: player.id,
            goals: player.pivot.goals,
            assists: player.pivot.assists,
            yellow_cards: player.pivot.yellow_cards ?? 0,
            red_card_direct: Boolean((player.pivot.red_cards ?? 0) > 0 && (player.pivot.yellow_cards ?? 0) < 2),
            minutes_played: player.pivot.minutes_played,
            clean_sheet: Boolean(player.pivot.clean_sheet),
            is_starter: Boolean(player.pivot.is_starter),
        }));
    }

    return props.availablePlayers.map((player) => ({
        user_id: player.id,
        goals: 0,
        assists: 0,
        yellow_cards: 0,
        red_card_direct: false,
        minutes_played: 0,
        clean_sheet: false,
        is_starter: false,
    }));
};

const seedEvents = () => {
    return props.eventTimeline.map((event) => ({
        team_side: event.team_side,
        event_type: event.event_type,
        minute: event.minute,
        user_id: event.user_id,
        player_name: event.player_name || '',
        details: event.details || '',
    }));
};

const hasRedCard = (row) => Boolean(row?.red_card_direct) || Number(row?.yellow_cards ?? 0) >= 2;

const statsForm = useForm({
    stats: seedRows(),
});

const eventsForm = useForm({
    events: seedEvents(),
});

const playerName = (playerId) => {
    const player = props.availablePlayers.find((p) => p.id === playerId);
    if (!player) {
        return 'Unknown Player';
    }

    return `#${player.jersey_number ?? '-'} ${player.name} (${player.position ?? '-'})`;
};

const addEventRow = () => {
    eventsForm.events.push({
        team_side: 'our',
        event_type: 'goal',
        minute: 0,
        user_id: null,
        player_name: '',
        details: '',
    });
};

const removeEventRow = (index) => {
    eventsForm.events.splice(index, 1);
};

const submitStats = () => {
    statsForm.put(route('matches.stats.update', props.match.id), {
        onSuccess: () => {
            showStatsModal.value = false;
        },
    });
};

const submitEvents = () => {
    eventsForm.put(route('matches.events.update', props.match.id), {
        onSuccess: () => {
            showEventsModal.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Match vs ${match.opponent}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <Link
                        v-if="canEditMatch"
                        :href="route('matches.edit', match.id)"
                        class="rounded-md border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                    >
                        Edit Match
                    </Link>
                    <button
                        v-if="canEditStats"
                        type="button"
                        class="rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-500"
                        @click="showStatsModal = true"
                    >
                        Edit Stats
                    </button>
                    <button
                        v-if="canEditMatch"
                        type="button"
                        class="rounded-md px-3 py-2 text-xs font-semibold text-white"
                        :class="isDarkMode
                            ? 'bg-amber-600 hover:bg-amber-500 shadow-[0_0_14px_rgba(245,158,11,0.35)]'
                            : 'bg-emerald-700 hover:bg-emerald-600'"
                        @click="showEventsModal = true"
                    >
                        Edit Highlights
                    </button>
                </div>
            </div>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ new Date(match.match_date).toLocaleString() }}</p>
                            <h3 class="mt-1 text-2xl font-black text-emerald-900">HubFC vs {{ match.opponent }}</h3>
                            <p class="text-sm text-emerald-700">{{ match.location }}</p>
                        </div>
                        <span class="rounded-full border px-2 py-1 text-[11px] font-semibold" :class="categoryBadgeClass">{{ categoryLabel }}</span>
                    </div>

                    <div class="mt-4 flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <div class="text-center">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-600">Final Score</p>
                            <p class="text-4xl font-black text-emerald-900">{{ matchScore.our ?? 0 }}<span class="mx-2 text-emerald-400">:</span>{{ matchScore.opponent ?? 0 }}</p>
                            <p class="mt-1 text-xs font-semibold text-amber-700">Formation Used: {{ match.formation || '4-3-3' }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-emerald-900">Match Highlights</h3>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Significant events timeline</p>
                    </div>

                    <div v-if="eventTimeline.length > 0" class="space-y-4">
                        <div v-for="section in groupedTimeline" :key="`timeline-${section.title}`" class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">{{ section.title }}</p>
                            <div
                                v-for="event in section.events"
                                :key="`event-${event.id}`"
                                class="flex items-center justify-between rounded-lg border px-3 py-2"
                                :class="[eventChipClass(event), eventPulseClass(event)]"
                            >
                                <div>
                                    <p class="text-sm font-semibold">
                                        <span class="timeline-icon" :class="eventIconClass(event.event_type)">{{ eventIcon(event.event_type) }}</span>
                                        {{ eventTypeLabel(event.event_type) }} · {{ event.minute }}'
                                    </p>
                                    <p class="text-xs">
                                        {{ event.team_side === 'our' ? (playerName(event.user_id) || 'Our player') : (event.player_name || 'Opponent player') }}
                                    </p>
                                    <p v-if="event.details" class="text-xs opacity-90">{{ event.details }}</p>
                                </div>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase" :class="teamPillClass(event)">{{ event.team_side === 'our' ? 'HubFC' : 'Opponent' }}</span>
                            </div>
                            <p v-if="section.events.length === 0" class="text-xs text-emerald-600">No events in this half.</p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-emerald-700">No highlights added yet.</p>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-lg font-semibold text-gray-900">Starting Lineup</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Player</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">G</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">A</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">YC</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">RC</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Min</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="player in startingLineup" :key="player.id">
                                        <td class="px-3 py-2 text-sm text-gray-700">#{{ player.jersey_number }} {{ player.name }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.goals }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.assists }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.yellow_cards ?? 0 }}</td>
                                        <td class="px-3 py-2 text-sm font-semibold" :class="(player.pivot.red_cards ?? 0) > 0 || (player.pivot.yellow_cards ?? 0) >= 2 ? 'text-red-600' : 'text-gray-700'">
                                            {{ (player.pivot.red_cards ?? 0) > 0 || (player.pivot.yellow_cards ?? 0) >= 2 ? 'Yes' : 'No' }}
                                        </td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.minutes_played }}</td>
                                    </tr>
                                    <tr v-if="startingLineup.length === 0">
                                        <td colspan="6" class="px-3 py-4 text-center text-sm text-gray-500">No starters recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-lg font-semibold text-gray-900">Substitutes</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Player</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">G</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">A</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">YC</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">RC</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Min</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="player in substitutes" :key="player.id">
                                        <td class="px-3 py-2 text-sm text-gray-700">#{{ player.jersey_number }} {{ player.name }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.goals }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.assists }}</td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.yellow_cards ?? 0 }}</td>
                                        <td class="px-3 py-2 text-sm font-semibold" :class="(player.pivot.red_cards ?? 0) > 0 || (player.pivot.yellow_cards ?? 0) >= 2 ? 'text-red-600' : 'text-gray-700'">
                                            {{ (player.pivot.red_cards ?? 0) > 0 || (player.pivot.yellow_cards ?? 0) >= 2 ? 'Yes' : 'No' }}
                                        </td>
                                        <td class="px-3 py-2 text-sm text-gray-700">{{ player.pivot.minutes_played }}</td>
                                    </tr>
                                    <tr v-if="substitutes.length === 0">
                                        <td colspan="6" class="px-3 py-4 text-center text-sm text-gray-500">No substitutes recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="showStatsModal" @close="showStatsModal = false" max-width="4xl">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900">Update Match Stats</h3>
                <p class="mt-1 text-sm text-gray-500">Edit goals, assists, cards, minutes and lineup status for each player.</p>

                <div class="mt-4 max-h-[60vh] overflow-y-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Player</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Starter</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Goals</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Assists</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Yellow</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Direct Red</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Red Status</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Minutes</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Clean Sheet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(row, index) in statsForm.stats" :key="row.user_id">
                                <td class="px-3 py-2 text-sm text-gray-700">{{ playerName(row.user_id) }}</td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="checkbox" v-model="statsForm.stats[index].is_starter" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="number" min="0" v-model.number="statsForm.stats[index].goals" class="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="number" min="0" v-model.number="statsForm.stats[index].assists" class="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="number" min="0" max="2" v-model.number="statsForm.stats[index].yellow_cards" class="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="checkbox" v-model="statsForm.stats[index].red_card_direct" class="rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500" />
                                </td>
                                <td class="px-3 py-2 text-sm font-semibold" :class="hasRedCard(row) ? 'text-red-600' : 'text-gray-700'">
                                    {{ hasRedCard(row) ? 'Red' : 'No red' }}
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="number" min="0" max="130" v-model.number="statsForm.stats[index].minutes_played" class="w-24 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                </td>
                                <td class="px-3 py-2 text-sm">
                                    <input type="checkbox" v-model="statsForm.stats[index].clean_sheet" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="showStatsModal = false">Cancel</SecondaryButton>
                    <PrimaryButton @click="submitStats" :disabled="statsForm.processing">Save Stats</PrimaryButton>
                </div>
            </div>
        </Modal>

        <Modal :show="showEventsModal" @close="showEventsModal = false" max-width="5xl">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900">Update Match Highlights</h3>
                <p class="mt-1 text-sm text-gray-500">Track major events for both teams: goals, penalties, fouls and cards.</p>

                <div class="mt-4 max-h-[60vh] overflow-y-auto space-y-2">
                    <div
                        v-for="(event, index) in eventsForm.events"
                        :key="`event-row-${index}`"
                        class="grid gap-2 rounded-lg border border-emerald-200 p-3 md:grid-cols-12"
                    >
                        <div class="md:col-span-2">
                            <label class="text-xs font-semibold text-gray-600">Team</label>
                            <select v-model="eventsForm.events[index].team_side" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="our">HubFC</option>
                                <option value="opponent">Opponent</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-xs font-semibold text-gray-600">Event</label>
                            <select v-model="eventsForm.events[index].event_type" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option v-for="type in availableEventTypes" :key="`event-type-${type}`" :value="type">{{ eventTypeLabel(type) }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-1">
                            <label class="text-xs font-semibold text-gray-600">Min</label>
                            <input type="number" min="0" max="130" v-model.number="eventsForm.events[index].minute" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                        <div class="md:col-span-3" v-if="eventsForm.events[index].team_side === 'our'">
                            <label class="text-xs font-semibold text-gray-600">Our Player</label>
                            <select v-model="eventsForm.events[index].user_id" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option :value="null">Select player</option>
                                <option v-for="player in availablePlayers" :key="`event-player-${player.id}`" :value="player.id">#{{ player.jersey_number || '-' }} {{ player.name }}</option>
                            </select>
                        </div>
                        <div class="md:col-span-3" v-else>
                            <label class="text-xs font-semibold text-gray-600">Opponent Player</label>
                            <input type="text" v-model="eventsForm.events[index].player_name" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Opponent player" />
                        </div>
                        <div class="md:col-span-3">
                            <label class="text-xs font-semibold text-gray-600">Details</label>
                            <input type="text" v-model="eventsForm.events[index].details" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional details" />
                        </div>
                        <div class="md:col-span-1 flex items-end justify-end">
                            <button type="button" class="rounded-md border border-red-200 bg-red-50 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-100" @click="removeEventRow(index)">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="button" class="rounded-md border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100" @click="addEventRow">
                        Add Event
                    </button>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="showEventsModal = false">Cancel</SecondaryButton>
                    <PrimaryButton @click="submitEvents" :disabled="eventsForm.processing">Save Highlights</PrimaryButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes goalIconPulse {
    0% {
        transform: scale(1);
        text-shadow: 0 0 0 rgba(245, 158, 11, 0);
    }

    50% {
        transform: scale(1.08);
        text-shadow: 0 0 9px rgba(245, 158, 11, 0.7);
    }

    100% {
        transform: scale(1);
        text-shadow: 0 0 0 rgba(245, 158, 11, 0);
    }
}

@keyframes opponentGoalPulse {
    0% {
        box-shadow: 0 0 0 rgba(239, 68, 68, 0.2);
    }

    50% {
        box-shadow: 0 0 15px rgba(239, 68, 68, 0.45);
    }

    100% {
        box-shadow: 0 0 0 rgba(239, 68, 68, 0.2);
    }
}

@keyframes ourGoalPulse {
    0% {
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.18);
    }

    50% {
        box-shadow: 0 0 14px rgba(245, 158, 11, 0.42);
    }

    100% {
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.18);
    }
}

@keyframes opponentFoulPulse {
    0% {
        box-shadow: 0 0 0 rgba(248, 113, 113, 0.1);
    }

    50% {
        box-shadow: 0 0 8px rgba(248, 113, 113, 0.2);
    }

    100% {
        box-shadow: 0 0 0 rgba(248, 113, 113, 0.1);
    }
}

@keyframes redCardFlicker {
    0%, 100% {
        opacity: 1;
        filter: drop-shadow(0 0 0 rgba(239, 68, 68, 0));
    }

    45% {
        opacity: 0.8;
        filter: drop-shadow(0 0 5px rgba(239, 68, 68, 0.6));
    }

    55% {
        opacity: 1;
        filter: drop-shadow(0 0 8px rgba(239, 68, 68, 0.75));
    }
}

.timeline-icon {
    display: inline-flex;
    margin-right: 0.3rem;
}

.timeline-icon-goal {
    animation: goalIconPulse 1.4s ease-in-out infinite;
}

.timeline-icon-red {
    animation: redCardFlicker 2.3s ease-in-out infinite;
}

.timeline-opponent-goal-pulse {
    animation: opponentGoalPulse 1.7s ease-in-out infinite;
}

.timeline-our-goal-pulse {
    animation: ourGoalPulse 1.7s ease-in-out infinite;
}

.timeline-opponent-foul-pulse {
    animation: opponentFoulPulse 2.2s ease-in-out infinite;
}

.timeline-pill {
    background: rgba(255, 255, 255, 0.72);
}

.timeline-pill-opponent {
    color: #475569;
}

.timeline-pill-our-dark {
    background: rgba(6, 78, 59, 0.45);
    color: #a7f3d0;
    border: 1px solid rgba(52, 211, 153, 0.35);
}

.timeline-pill-opponent-dark {
    background: rgba(127, 29, 29, 0.45);
    color: #fecaca;
    border: 1px solid rgba(248, 113, 113, 0.35);
}

:global(html.theme-dark) .timeline-opponent {
    background: linear-gradient(135deg, #1a1010, #2a1212) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
    color: #fecaca !important;
    box-shadow: 0 0 14px rgba(239, 68, 68, 0.25);
}

:global(html.theme-dark) .timeline-pill-opponent {
    background: rgba(127, 29, 29, 0.5);
    color: #fca5a5;
    border: 1px solid rgba(248, 113, 113, 0.35);
}

:global(html.theme-dark) .timeline-pill-our {
    background: rgba(6, 78, 59, 0.45);
    color: #a7f3d0;
    border: 1px solid rgba(52, 211, 153, 0.35);
}
</style>
