<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InlineToast from '@/Components/InlineToast.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';

const props = defineProps({
    training: {
        type: Object,
        required: true,
    },
    attendanceRows: {
        type: Array,
        default: () => [],
    },
    canManageTraining: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    rows: props.attendanceRows.map((row) => ({
        user_id: row.user_id,
        attended: Boolean(row.attended),
        pace: row.pace,
        shooting: row.shooting,
        passing: row.passing,
        dribbling: row.dribbling,
        defending: row.defending,
        physicality: row.physicality,
        coach_note: row.coach_note || '',
    })),
});

const {
    visible: toastVisible,
    type: toastType,
    message: toastMessage,
    showToast,
    hideToast,
} = useInlineToast();

const clearRatingsIfMissed = (index) => {
    if (form.rows[index].attended) {
        return;
    }

    form.rows[index].pace = null;
    form.rows[index].shooting = null;
    form.rows[index].passing = null;
    form.rows[index].dribbling = null;
    form.rows[index].defending = null;
    form.rows[index].physicality = null;
};

const saveAttendance = () => {
    form.put(route('training.attendance.update', props.training.id), {
        onSuccess: () => showToast('success', 'Training attendance and ratings saved.'),
        onError: () => showToast('error', 'Could not save attendance. Check the input values.'),
    });
};
</script>

<template>
    <Head :title="training.title" />

    <AuthenticatedLayout>
        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="toastVisible" :type="toastType" :message="toastMessage" @close="hideToast" />

                <div class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-white px-4 py-3 shadow-sm">
                    <div>
                        <h2 class="text-lg font-semibold leading-tight text-emerald-900">{{ training.title }}</h2>
                        <p class="text-xs text-emerald-700">{{ new Date(training.scheduled_at).toLocaleString() }} · {{ training.location || 'No location' }}</p>
                    </div>
                    <Link :href="route('training.index')" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Back to Training</Link>
                </div>

                <section class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-emerald-900">Attendance & Ratings</h3>
                    <p class="mb-4 text-sm text-emerald-700">Coach can mark attendance, rate FIFA-style attributes (1-100) for players who attended, and track missed sessions.</p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-emerald-100">
                            <thead class="bg-emerald-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Player</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Attended</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">PAC</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">SHO</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">PAS</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">DRI</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">DEF</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">PHY</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Coach Note</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-emerald-50">
                                <tr v-for="(row, index) in form.rows" :key="`training-row-${row.user_id}`">
                                    <td class="px-3 py-2 text-sm text-emerald-900">
                                        <p class="font-semibold">#{{ attendanceRows[index].jersey_number || '-' }} {{ attendanceRows[index].name }}</p>
                                        <p class="text-xs text-emerald-700">{{ attendanceRows[index].position || '-' }}</p>
                                    </td>
                                    <td class="px-3 py-2 text-sm">
                                        <input
                                            type="checkbox"
                                            v-model="form.rows[index].attended"
                                            class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                            :disabled="!canManageTraining"
                                            @change="clearRatingsIfMissed(index)"
                                        >
                                    </td>
                                    <td v-for="field in ['pace', 'shooting', 'passing', 'dribbling', 'defending', 'physicality']" :key="`score-${field}-${row.user_id}`" class="px-3 py-2 text-sm">
                                        <input
                                            type="number"
                                            min="1"
                                            max="100"
                                            v-model.number="form.rows[index][field]"
                                            class="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                            :disabled="!canManageTraining || !form.rows[index].attended"
                                        >
                                    </td>
                                    <td class="px-3 py-2 text-sm">
                                        <input
                                            type="text"
                                            v-model="form.rows[index].coach_note"
                                            class="w-44 rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                            :disabled="!canManageTraining"
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="canManageTraining" class="mt-4 flex justify-end">
                        <PrimaryButton :disabled="form.processing" @click="saveAttendance">Save Attendance & Ratings</PrimaryButton>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
