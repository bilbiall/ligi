<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InlineToast from '@/Components/InlineToast.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';
import { ref } from 'vue';

const props = defineProps({
    events: { type: Array, default: () => [] },
});

const {
    visible: toastVisible,
    type: toastType,
    message: toastMessage,
    showToast,
    hideToast,
} = useInlineToast({ duration: 2200 });

const createForm = useForm({
    name: '',
    date: '',
    time: '',
    location: '',
    description: '',
});

const editingEventId = ref(null);
const editingForms = ref(
    props.events.reduce((carry, event) => {
        carry[event.id] = useForm({
            name: event.name,
            date: event.date,
            time: event.time,
            location: event.location,
            description: event.description,
        });

        return carry;
    }, {}),
);

const createEvent = () => {
    createForm.post(route('events.store'), {
        onSuccess: () => {
            createForm.reset();
            showToast('Event added.', 'success');
        },
        onError: () => showToast('Could not add event.', 'error'),
    });
};

const toggleEdit = (eventId) => {
    editingEventId.value = editingEventId.value === eventId ? null : eventId;
};

const updateEvent = (eventId) => {
    editingForms.value[eventId].put(route('events.update', eventId), {
        onSuccess: () => {
            editingEventId.value = null;
            showToast('Event updated.', 'success');
        },
        onError: () => showToast('Could not update event.', 'error'),
    });
};

const deleteEvent = (eventId) => {
    if (!confirm('Delete this event?')) {
        return;
    }

    const form = useForm({});
    form.delete(route('events.destroy', eventId), {
        onSuccess: () => showToast('Event deleted.', 'success'),
        onError: () => showToast('Could not delete event.', 'error'),
    });
};
</script>

<template>
    <Head title="Events" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="toastVisible" :type="toastType" :message="toastMessage" @close="hideToast" />

                <section class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="mb-4 text-2xl font-bold text-emerald-900">Upcoming Events</h2>
                    <p class="mb-6 text-sm text-emerald-700">These events appear on the website front page.</p>

                    <div class="grid gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Event Name</label>
                            <input v-model="createForm.name" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                            <InputError class="mt-1" :message="createForm.errors.name" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Date</label>
                            <input v-model="createForm.date" type="date" class="w-full rounded-md border-emerald-200 text-sm">
                            <InputError class="mt-1" :message="createForm.errors.date" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Time</label>
                            <input v-model="createForm.time" type="text" placeholder="10:00 AM - 12:30 PM" class="w-full rounded-md border-emerald-200 text-sm">
                            <InputError class="mt-1" :message="createForm.errors.time" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Location</label>
                            <input v-model="createForm.location" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                            <InputError class="mt-1" :message="createForm.errors.location" />
                        </div>
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Description</label>
                            <textarea v-model="createForm.description" rows="3" class="w-full rounded-md border-emerald-200 text-sm"></textarea>
                            <InputError class="mt-1" :message="createForm.errors.description" />
                        </div>
                        <div class="md:col-span-2 flex justify-end">
                            <PrimaryButton :disabled="createForm.processing" @click="createEvent">{{ createForm.processing ? 'Saving...' : 'Add Event' }}</PrimaryButton>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3">
                        <article v-for="event in events" :key="event.id" class="rounded-xl border border-emerald-100 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-lg font-bold text-emerald-900">{{ event.name }}</p>
                                    <p class="text-sm font-semibold text-emerald-700">{{ event.date }} · {{ event.time }}</p>
                                    <p class="text-sm text-emerald-700">📍 {{ event.location }}</p>
                                    <p class="mt-2 text-sm text-emerald-900">{{ event.description }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <SecondaryButton @click="toggleEdit(event.id)">{{ editingEventId === event.id ? 'Close' : 'Edit' }}</SecondaryButton>
                                    <button type="button" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700" @click="deleteEvent(event.id)">Delete</button>
                                </div>
                            </div>

                            <div v-if="editingEventId === event.id" class="mt-4 grid gap-3 border-t border-emerald-100 pt-4 md:grid-cols-2">
                                <input v-model="editingForms[event.id].name" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Event name">
                                <input v-model="editingForms[event.id].date" type="date" class="rounded-md border-emerald-200 text-sm">
                                <input v-model="editingForms[event.id].time" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Time">
                                <input v-model="editingForms[event.id].location" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Location">
                                <textarea v-model="editingForms[event.id].description" rows="3" class="md:col-span-2 rounded-md border-emerald-200 text-sm" placeholder="Description"></textarea>
                                <div class="md:col-span-2 flex justify-end">
                                    <PrimaryButton :disabled="editingForms[event.id].processing" @click="updateEvent(event.id)">{{ editingForms[event.id].processing ? 'Saving...' : 'Save Event' }}</PrimaryButton>
                                </div>
                            </div>
                        </article>

                        <p v-if="events.length === 0" class="rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">No events yet.</p>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
