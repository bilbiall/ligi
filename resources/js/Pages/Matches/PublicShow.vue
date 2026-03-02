<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    match: { type: Object, required: true },
    startingLineup: { type: Array, default: () => [] },
    substitutes: { type: Array, default: () => [] },
    eventTimeline: { type: Array, default: () => [] },
    matchScore: { type: Object, default: () => ({ our: 0, opponent: 0 }) },
});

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

const eventIconClass = (type) => {
    if (type === 'goal' || type === 'penalty') {
        return 'timeline-icon-goal';
    }

    if (type === 'red_card') {
        return 'timeline-icon-red';
    }

    return '';
};

const eventCardClass = (event) => {
    return event.team_side === 'our'
        ? 'timeline-event timeline-our border-emerald-200 bg-emerald-50'
        : 'timeline-event timeline-opponent border-slate-200 bg-slate-50';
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
</script>

<template>
    <Head :title="`HubFC vs ${match.opponent} - LearningHub Academy`">
        <meta name="description" :content="`Match report for HubFC vs ${match.opponent}, including scoreline, formation, lineup and highlights from LearningHub Academy.`" />
        <meta property="og:title" :content="`HubFC vs ${match.opponent}`" />
        <meta property="og:description" content="Official HubFC match details from LearningHub Academy." />
    </Head>

    <div class="min-h-screen bg-emerald-50 py-10 text-emerald-950">
        <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-2xl font-black text-emerald-900">Match Details</h1>
                <div class="flex gap-2">
                    <Link :href="route('matches.public.index')" class="rounded-md border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Back to Matches</Link>
                    <Link :href="route('welcome')" class="rounded-md border border-emerald-200 bg-white px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Home</Link>
                </div>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ new Date(match.match_date).toLocaleString() }}</p>
                        <h2 class="mt-1 text-2xl font-black text-emerald-900">HubFC vs {{ match.opponent }}</h2>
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

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-gray-900">Starting Lineup</h3>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li v-for="player in startingLineup" :key="`starter-${player.id}`" class="rounded-lg border border-emerald-200 p-2">
                            #{{ player.jersey_number ?? '-' }} {{ player.name }} · G {{ player.pivot.goals }} · A {{ player.pivot.assists }}
                        </li>
                        <li v-if="startingLineup.length === 0" class="text-sm text-gray-500">No starters recorded.</li>
                    </ul>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-gray-900">Substitutes</h3>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li v-for="player in substitutes" :key="`sub-${player.id}`" class="rounded-lg border border-emerald-200 p-2">
                            #{{ player.jersey_number ?? '-' }} {{ player.name }} · G {{ player.pivot.goals }} · A {{ player.pivot.assists }}
                        </li>
                        <li v-if="substitutes.length === 0" class="text-sm text-gray-500">No substitutes recorded.</li>
                    </ul>
                </div>
            </div>

            <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-lg font-bold text-emerald-900">Highlights Timeline</h3>
                <div class="space-y-2" v-if="eventTimeline.length > 0">
                    <article v-for="event in eventTimeline" :key="`event-${event.id}`" class="rounded-lg border p-3" :class="[eventCardClass(event), eventPulseClass(event)]">
                        <p class="text-sm font-semibold text-emerald-800">
                            <span class="timeline-icon" :class="eventIconClass(event.event_type)">{{ eventIcon(event.event_type) }}</span>
                            {{ event.event_type.replace('_', ' ') }} · {{ event.minute }}'
                        </p>
                        <p class="text-xs text-emerald-700">{{ event.team_side === 'our' ? (event.player_name || 'HubFC Player') : (event.player_name || 'Opponent') }}</p>
                        <p v-if="event.details" class="text-xs text-emerald-600">{{ event.details }}</p>
                    </article>
                </div>
                <p v-else class="text-sm text-emerald-700">No highlights added yet.</p>
            </section>
        </div>
    </div>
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
        box-shadow: 0 0 0 rgba(239, 68, 68, 0.18);
    }

    50% {
        box-shadow: 0 0 12px rgba(239, 68, 68, 0.4);
    }

    100% {
        box-shadow: 0 0 0 rgba(239, 68, 68, 0.18);
    }
}

@keyframes ourGoalPulse {
    0% {
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.16);
    }

    50% {
        box-shadow: 0 0 10px rgba(245, 158, 11, 0.36);
    }

    100% {
        box-shadow: 0 0 0 rgba(245, 158, 11, 0.16);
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

:global(html.theme-dark) .timeline-opponent {
    background: linear-gradient(135deg, #1a1010, #2a1212) !important;
    border-color: rgba(239, 68, 68, 0.5) !important;
    color: #fecaca !important;
    box-shadow: 0 0 14px rgba(239, 68, 68, 0.25);
}
</style>
