<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InlineToast from '@/Components/InlineToast.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';

const props = defineProps({
    sessions: {
        type: Array,
        default: () => [],
    },
    canManageTraining: {
        type: Boolean,
        default: false,
    },
});

const createForm = useForm({
    title: '',
    scheduled_at: '',
    location: '',
    notes: '',
});

const {
    visible: toastVisible,
    type: toastType,
    message: toastMessage,
    showToast,
    hideToast,
} = useInlineToast();

const createSession = () => {
    if (!props.canManageTraining) {
        return;
    }

    createForm.post(route('training.store'), {
        onError: () => showToast('error', 'Could not schedule training. Check required fields.'),
    });
};
</script>

<template>
    <Head title="Training" />

    <AuthenticatedLayout>
        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="toastVisible" :type="toastType" :message="toastMessage" @close="hideToast" />

                <section v-if="canManageTraining" class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-emerald-900">Schedule Session</h3>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Title</label>
                            <input v-model="createForm.title" type="text" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <InputError class="mt-1" :message="createForm.errors.title" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Date & Time</label>
                            <input v-model="createForm.scheduled_at" type="datetime-local" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <InputError class="mt-1" :message="createForm.errors.scheduled_at" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Location</label>
                            <input v-model="createForm.location" type="text" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <InputError class="mt-1" :message="createForm.errors.location" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Notes</label>
                            <textarea v-model="createForm.notes" rows="2" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            <InputError class="mt-1" :message="createForm.errors.notes" />
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <PrimaryButton :disabled="createForm.processing" @click="createSession">Create Training Session</PrimaryButton>
                    </div>
                </section>

                <section class="rounded-lg border border-emerald-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-emerald-900">Sessions</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-emerald-100">
                            <thead class="bg-emerald-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Session</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold uppercase tracking-wide text-emerald-700">Attendance</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold uppercase tracking-wide text-emerald-700">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-emerald-50">
                                <tr v-for="session in sessions" :key="session.id">
                                    <td class="px-4 py-2 text-sm text-emerald-900">
                                        <p class="font-semibold">{{ session.title }}</p>
                                        <p class="text-xs text-emerald-700">{{ session.location || 'No location' }}</p>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ new Date(session.scheduled_at).toLocaleString() }}</td>
                                    <td class="px-4 py-2 text-sm text-emerald-800">{{ session.attended_count }} attended · {{ session.missed_count }} missed</td>
                                    <td class="px-4 py-2 text-right">
                                        <Link :href="route('training.show', session.id)" class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Open
                                        </Link>
                                    </td>
                                </tr>
                                <tr v-if="sessions.length === 0">
                                    <td colspan="4" class="px-4 py-4 text-center text-sm text-emerald-700">No training sessions yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
