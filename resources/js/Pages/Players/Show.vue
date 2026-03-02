<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import HubFcLogo from '@/Components/HubFcLogo.vue';
import InlineToast from '@/Components/InlineToast.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';
import { computed } from 'vue';

const defaultAvatar = '/img/default-player-avatar.svg';

const getPlayerAvatar = (player) => player?.profile_image_url || defaultAvatar;

const onAvatarError = (event) => {
    if (event?.target) {
        event.target.src = defaultAvatar;
    }
};

const props = defineProps({
    player: {
        type: Object,
        required: true,
    },
    careerStats: {
        type: Object,
        required: true,
    },
    matches: {
        type: Array,
        default: () => [],
    },
    trainingStats: {
        type: Object,
        default: () => ({}),
    },
    suspensionSummary: {
        type: Object,
        default: () => ({}),
    },
    skillWheel: {
        type: Object,
        default: () => ({}),
    },
    isSuspended: {
        type: Boolean,
        default: false,
    },
    canManagePlayers: {
        type: Boolean,
        default: false,
    },
    availablePositions: {
        type: Array,
        default: () => [],
    },
    availableFeet: {
        type: Array,
        default: () => [],
    },
});

const profileForm = useForm({
    name: props.player.name || '',
    position: props.player.position || '',
    playable_positions: Array.isArray(props.player.playable_positions) ? [...props.player.playable_positions] : [],
    jersey_number: props.player.jersey_number || '',
    date_of_birth: props.player.date_of_birth || '',
    height: props.player.height || '',
    foot: props.player.foot || '',
});

const suspensionForm = useForm({
    note: '',
});

const {
    visible: toastVisible,
    type: toastType,
    message: toastMessage,
    showToast,
    hideToast,
} = useInlineToast();

const selectedPlayable = computed(() => new Set(profileForm.playable_positions || []));

const wheelOrder = ['PAC', 'SHO', 'PAS', 'DRI', 'DEF', 'PHY'];
const wheelCenter = 120;
const wheelRadius = 86;

const radarPoints = computed(() => wheelOrder.map((key, index) => {
    const angle = ((Math.PI * 2) / wheelOrder.length) * index - (Math.PI / 2);
    const rawValue = Number(props.skillWheel?.[key] ?? 0);
    const value = Math.max(1, Math.min(100, rawValue));
    const scaledRadius = (value / 100) * wheelRadius;

    return {
        key,
        value,
        x: wheelCenter + (Math.cos(angle) * scaledRadius),
        y: wheelCenter + (Math.sin(angle) * scaledRadius),
        axisX: wheelCenter + (Math.cos(angle) * (wheelRadius + 18)),
        axisY: wheelCenter + (Math.sin(angle) * (wheelRadius + 18)),
    };
}));

const radarPolygon = computed(() => radarPoints.value.map((point) => `${point.x},${point.y}`).join(' '));

const togglePlayablePosition = (position) => {
    const current = new Set(profileForm.playable_positions || []);

    if (current.has(position)) {
        current.delete(position);
    } else {
        current.add(position);
    }

    profileForm.playable_positions = Array.from(current);
};

const saveProfile = () => {
    profileForm.put(route('players.update', props.player.id), {
        preserveScroll: true,
        onError: () => {
            showToast('error', 'Update failed. Check the highlighted fields and try again.');
        },
    });
};

const clearSuspension = () => {
    if (!props.canManagePlayers || !props.isSuspended) {
        return;
    }

    suspensionForm.post(route('players.suspension.clear', props.player.id), {
        preserveScroll: true,
        onSuccess: () => {
            showToast('success', 'Suspension cleared. Player is now eligible.');
            suspensionForm.note = '';
        },
        onError: () => {
            showToast('error', 'Could not clear suspension.');
        },
    });
};
</script>

<template>
    <Head :title="player.name" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <HubFcLogo class-name="h-8 w-8" />
                <h2 class="text-xl font-semibold leading-tight text-emerald-900">{{ player.name }}</h2>
            </div>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="toastVisible" :type="toastType" :message="toastMessage" @close="hideToast" />

                <div class="grid gap-6 md:grid-cols-3">
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-5 shadow-sm md:col-span-1">
                        <h3 class="mb-3 text-lg font-semibold text-emerald-900">Profile</h3>
                        <div class="mb-4 flex justify-center">
                            <div class="relative">
                                <img
                                    :src="getPlayerAvatar(player)"
                                    :alt="player.name"
                                    class="h-20 w-20 rounded-full border-4 border-emerald-200 object-cover"
                                    @error="onAvatarError"
                                >
                                <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ player.jersey_number || '-' }}</span>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm text-emerald-800">
                            <p>
                                <span class="font-medium">Status:</span>
                                <span v-if="isSuspended" class="ml-2 rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">Suspended</span>
                                <span v-else class="ml-2 rounded-full border border-emerald-300 bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Eligible</span>
                            </p>
                            <p><span class="font-medium">Active Suspensions:</span> {{ suspensionSummary.active_suspensions ?? 0 }}</p>
                            <p><span class="font-medium">Clearances Used:</span> {{ suspensionSummary.clearances_count ?? 0 }}</p>
                            <p><span class="font-medium">Role:</span> {{ player.role }}</p>
                            <p><span class="font-medium">Position:</span> {{ player.position || '-' }}</p>
                            <p><span class="font-medium">Jersey:</span> {{ player.jersey_number || '-' }}</p>
                            <p><span class="font-medium">DOB:</span> {{ player.date_of_birth || '-' }}</p>
                            <p><span class="font-medium">Height:</span> {{ player.height ? `${player.height} cm` : '-' }}</p>
                            <p><span class="font-medium">Foot:</span> {{ player.foot || '-' }}</p>
                        </div>
                    </div>

                    <div v-if="canManagePlayers" class="rounded-lg border border-emerald-300 bg-gradient-to-br from-emerald-900 to-emerald-700 p-5 text-emerald-50 shadow-sm md:col-span-2">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-lg font-semibold">Game Profile Studio</h3>
                            <span class="rounded-full border border-emerald-200/30 bg-white/10 px-2 py-1 text-[10px] font-semibold uppercase tracking-wider">Coach Edit</span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Full Name</label>
                                <input v-model="profileForm.name" type="text" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                <InputError class="mt-1" :message="profileForm.errors.name" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Jersey Number</label>
                                <input v-model="profileForm.jersey_number" type="number" min="1" max="99" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                <InputError class="mt-1" :message="profileForm.errors.jersey_number" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Primary Position</label>
                                <select v-model="profileForm.position" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                    <option value="">Select</option>
                                    <option v-for="position in availablePositions" :key="position" :value="position">{{ position }}</option>
                                </select>
                                <InputError class="mt-1" :message="profileForm.errors.position" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Preferred Foot</label>
                                <select v-model="profileForm.foot" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                    <option value="">Select</option>
                                    <option v-for="foot in availableFeet" :key="foot" :value="foot">{{ foot }}</option>
                                </select>
                                <InputError class="mt-1" :message="profileForm.errors.foot" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Height (cm)</label>
                                <input v-model="profileForm.height" type="number" min="90" max="230" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                <InputError class="mt-1" :message="profileForm.errors.height" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Date of Birth</label>
                                <input v-model="profileForm.date_of_birth" type="date" class="mt-1 w-full rounded-md border border-emerald-300/40 bg-white/90 px-3 py-2 text-sm text-emerald-900 focus:border-emerald-300 focus:ring-emerald-200">
                                <InputError class="mt-1" :message="profileForm.errors.date_of_birth" />
                            </div>
                        </div>

                        <div class="mt-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Playable Positions</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button
                                    v-for="position in availablePositions"
                                    :key="`playable-${position}`"
                                    type="button"
                                    class="rounded-full border px-3 py-1 text-xs font-semibold transition"
                                    :class="selectedPlayable.has(position) ? 'border-emerald-200 bg-white text-emerald-800' : 'border-emerald-300/40 bg-white/5 text-emerald-100 hover:bg-white/10'"
                                    @click="togglePlayablePosition(position)"
                                >
                                    {{ position }}
                                </button>
                            </div>
                            <InputError class="mt-2" :message="profileForm.errors.playable_positions || profileForm.errors['playable_positions.*']" />
                        </div>

                        <div class="mt-5 flex justify-end">
                            <PrimaryButton :disabled="profileForm.processing" @click="saveProfile">
                                Save Game Profile
                            </PrimaryButton>
                        </div>

                        <div v-if="canManagePlayers && isSuspended" class="mt-4 rounded-lg border border-red-300 bg-red-50 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-red-700">Suspension Clearance</p>
                            <p class="mt-1 text-xs text-red-700">Use once a ban has been served to restore eligibility.</p>
                            <input
                                v-model="suspensionForm.note"
                                type="text"
                                placeholder="Optional note"
                                class="mt-2 w-full rounded-md border-red-200 bg-white text-sm text-red-900 shadow-sm focus:border-red-300 focus:ring-red-200"
                            >
                            <InputError class="mt-2" :message="suspensionForm.errors.suspension || suspensionForm.errors.note" />
                            <div class="mt-3 flex justify-end">
                                <button
                                    type="button"
                                    class="rounded-md border border-red-300 bg-white px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100"
                                    :disabled="suspensionForm.processing"
                                    @click="clearSuspension"
                                >
                                    Clear One Suspension
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm md:col-span-2">
                        <h3 class="mb-3 text-lg font-semibold text-emerald-900">Career Stats</h3>
                        <div class="grid gap-3 sm:grid-cols-4">
                            <div class="rounded-md bg-emerald-50 p-3">
                                <p class="text-xs uppercase text-emerald-600">Matches</p>
                                <p class="text-xl font-bold text-emerald-900">{{ careerStats.appearances }}</p>
                            </div>
                            <div class="rounded-md bg-emerald-50 p-3">
                                <p class="text-xs uppercase text-emerald-600">Goals</p>
                                <p class="text-xl font-bold text-emerald-900">{{ careerStats.total_goals }}</p>
                            </div>
                            <div class="rounded-md bg-emerald-50 p-3">
                                <p class="text-xs uppercase text-emerald-600">Assists</p>
                                <p class="text-xl font-bold text-emerald-900">{{ careerStats.total_assists }}</p>
                            </div>
                            <div class="rounded-md bg-emerald-50 p-3">
                                <p class="text-xs uppercase text-emerald-600">Clean Sheets</p>
                                <p class="text-xl font-bold text-emerald-900">{{ careerStats.clean_sheets }}</p>
                            </div>
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-4">
                            <div class="rounded-md bg-red-50 p-3">
                                <p class="text-xs uppercase text-red-600">Yellow Cards</p>
                                <p class="text-xl font-bold text-red-800">{{ careerStats.total_yellow_cards ?? 0 }}</p>
                            </div>
                            <div class="rounded-md bg-red-50 p-3">
                                <p class="text-xs uppercase text-red-600">Red Cards</p>
                                <p class="text-xl font-bold text-red-800">{{ careerStats.total_red_cards ?? 0 }}</p>
                            </div>
                            <div class="rounded-md bg-emerald-50 p-3">
                                <p class="text-xs uppercase text-emerald-600">Training Attended</p>
                                <p class="text-xl font-bold text-emerald-900">{{ trainingStats.attended_count ?? 0 }}</p>
                            </div>
                            <div class="rounded-md bg-amber-50 p-3">
                                <p class="text-xs uppercase text-amber-700">Training Missed</p>
                                <p class="text-xl font-bold text-amber-800">{{ trainingStats.missed_count ?? 0 }}</p>
                            </div>
                            <div class="rounded-md bg-cyan-50 p-3">
                                <p class="text-xs uppercase text-cyan-700">Overall Form</p>
                                <p class="text-xl font-bold text-cyan-800">{{ trainingStats.overall_form ?? 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm md:col-span-3">
                        <h3 class="mb-3 text-lg font-semibold text-emerald-900">Skill Wheel</h3>
                        <p class="mb-4 text-sm text-emerald-700">FIFA-style profile using PAC, SHO, PAS, DRI, DEF, PHY blended from match output and coach training ratings.</p>

                        <div class="flex flex-col items-center gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <svg viewBox="0 0 240 240" class="h-64 w-64">
                                <circle cx="120" cy="120" r="18" class="fill-emerald-50 stroke-emerald-100" />
                                <circle cx="120" cy="120" r="34" class="fill-none stroke-emerald-100" />
                                <circle cx="120" cy="120" r="52" class="fill-none stroke-emerald-100" />
                                <circle cx="120" cy="120" r="70" class="fill-none stroke-emerald-100" />
                                <circle cx="120" cy="120" r="86" class="fill-none stroke-emerald-100" />

                                <line
                                    v-for="point in radarPoints"
                                    :key="`axis-${point.key}`"
                                    :x1="wheelCenter"
                                    :y1="wheelCenter"
                                    :x2="point.axisX"
                                    :y2="point.axisY"
                                    class="stroke-emerald-200"
                                />

                                <polygon :points="radarPolygon" class="fill-emerald-400/35 stroke-emerald-700" stroke-width="2" />

                                <text
                                    v-for="point in radarPoints"
                                    :key="`label-${point.key}`"
                                    :x="point.axisX"
                                    :y="point.axisY"
                                    class="fill-emerald-900 text-[10px] font-bold"
                                    text-anchor="middle"
                                    dominant-baseline="middle"
                                >
                                    {{ point.key }}
                                </text>
                            </svg>

                            <div class="grid w-full gap-2 sm:grid-cols-2 lg:w-[26rem] lg:grid-cols-3">
                                <div v-for="point in radarPoints" :key="`value-${point.key}`" class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ point.key }}</p>
                                    <p class="text-xl font-bold text-emerald-900">{{ point.value }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-lg font-semibold text-emerald-900">Match History</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-emerald-100">
                            <thead class="bg-emerald-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Opponent</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Goals</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Assists</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Minutes</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Starter</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-emerald-50">
                                <tr v-for="match in matches" :key="match.id">
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ new Date(match.match_date).toLocaleDateString() }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ match.opponent }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ match.pivot.goals }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ match.pivot.assists }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ match.pivot.minutes_played }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ match.pivot.is_starter ? 'Yes' : 'No' }}</td>
                                </tr>
                                <tr v-if="matches.length === 0">
                                    <td colspan="6" class="px-4 py-4 text-center text-sm text-emerald-700">No appearances yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
