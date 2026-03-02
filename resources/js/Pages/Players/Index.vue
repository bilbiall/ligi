<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import InlineToast from '@/Components/InlineToast.vue';
import useInlineToast from '@/Composables/useInlineToast';

const defaultAvatar = '/img/default-player-avatar.svg';

const getPlayerAvatar = (player) => player?.profile_image_url || defaultAvatar;

const onAvatarError = (event) => {
    if (event?.target) {
        event.target.src = defaultAvatar;
    }
};

const {
    visible: toastVisible,
    type: toastType,
    message: toastMessage,
    hideToast,
} = useInlineToast();

defineProps({
    players: {
        type: Array,
        default: () => [],
    },
    canManagePlayers: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head title="Players" />

    <AuthenticatedLayout>
        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="toastVisible" :type="toastType" :message="toastMessage" @close="hideToast" />

                <div class="overflow-hidden rounded-lg border border-emerald-200 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-emerald-100">
                        <thead class="bg-emerald-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Player</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Position</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Goals</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Assists</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Apps</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Status</th>
                                <th v-if="canManagePlayers" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-emerald-700">Edit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-emerald-50 bg-white">
                            <tr
                                v-for="player in players"
                                :key="player.id"
                                class="hover:bg-emerald-50"
                            >
                                <td class="px-4 py-3">
                                    <Link :href="route('players.show', player.id)" class="flex items-center gap-3 hover:opacity-90">
                                        <div class="relative">
                                            <img
                                                :src="getPlayerAvatar(player)"
                                                :alt="player.name"
                                                class="h-10 w-10 rounded-full border-2 border-emerald-200 object-cover"
                                                @error="onAvatarError"
                                            >
                                            <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1 py-0 text-[9px] font-bold text-white">{{ player.jersey_number || '-' }}</span>
                                        </div>
                                        <span class="text-sm font-semibold text-emerald-900">{{ player.name }}</span>
                                    </Link>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <span class="rounded bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">{{ player.position || '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-emerald-800">{{ player.total_goals ?? 0 }}</td>
                                <td class="px-4 py-3 text-sm text-emerald-800">{{ player.total_assists ?? 0 }}</td>
                                <td class="px-4 py-3 text-sm text-emerald-800">{{ player.appearances ?? 0 }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <span
                                        v-if="player.is_suspended"
                                        class="rounded-full border border-red-300 bg-red-50 px-2 py-1 text-xs font-semibold text-red-700"
                                    >
                                        Suspended · RC {{ player.total_red_cards ?? 0 }}
                                    </span>
                                    <span
                                        v-else
                                        class="rounded-full border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700"
                                    >
                                        Eligible
                                    </span>
                                </td>
                                <td v-if="canManagePlayers" class="px-4 py-3 text-right">
                                    <Link :href="route('players.show', player.id)" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                        Edit Profile
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="players.length === 0">
                                <td :colspan="canManagePlayers ? 7 : 6" class="px-4 py-6 text-center text-sm text-emerald-700">No players found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
