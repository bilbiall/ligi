<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InlineToast from '@/Components/InlineToast.vue';
import { Head, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';
import { computed, ref } from 'vue';

const props = defineProps({
    teamSettings: { type: Object, default: () => ({ jerseyColor: '#3b82f6', goalkeeperJerseyColor: '#eab308' }) },
    homepageSlides: { type: Array, default: () => [] },
    teamJoinRequests: { type: Array, default: () => [] },
});

const {
    visible: savedToastVisible,
    type: savedToastType,
    message: savedToastMessage,
    showToast,
    hideToast,
} = useInlineToast({ duration: 2200 });

const settingsForm = useForm({
    jerseyColor: props.teamSettings.jerseyColor,
    goalkeeperJerseyColor: props.teamSettings.goalkeeperJerseyColor,
});

const newSlideForm = useForm({
    title: '',
    subtitle: '',
    primaryCtaLabel: 'Join Team',
    primaryCtaUrl: '#join-team',
    secondaryCtaLabel: 'Recent Matches',
    secondaryCtaUrl: '#upcoming-events',
    image: null,
});

const reorderForm = useForm({
    order: [],
});

const slideOrder = ref(props.homepageSlides.map((slide) => slide.id));
const draggingSlideId = ref(null);

const orderedSlides = computed(() => {
    const byId = new Map(props.homepageSlides.map((slide) => [slide.id, slide]));

    return slideOrder.value
        .map((id) => byId.get(id))
        .filter(Boolean);
});

const editingSlideId = ref(null);
const editingForms = ref(
    props.homepageSlides.reduce((carry, slide) => {
        carry[slide.id] = useForm({
            title: slide.title || '',
            subtitle: slide.subtitle || '',
            primaryCtaLabel: slide.primaryCtaLabel || 'Join Team',
            primaryCtaUrl: slide.primaryCtaUrl || '#join-team',
            secondaryCtaLabel: slide.secondaryCtaLabel || 'Recent Matches',
            secondaryCtaUrl: slide.secondaryCtaUrl || '#upcoming-events',
            image: null,
        });

        return carry;
    }, {}),
);

const saveSettings = () => {
    settingsForm.put(route('settings.update'), {
        onSuccess: () => showToast('Team settings saved.', 'success'),
        onError: () => showToast('Could not save settings. Check errors and retry.', 'error'),
    });
};

const onNewSlideImage = (event) => {
    newSlideForm.image = event.target.files?.[0] || null;
};

const createSlide = () => {
    newSlideForm.post(route('settings.homepage.slides.store'), {
        forceFormData: true,
        onSuccess: () => {
            showToast('Homepage slide added.', 'success');
            newSlideForm.reset();
            newSlideForm.primaryCtaLabel = 'Join Team';
            newSlideForm.primaryCtaUrl = '#join-team';
            newSlideForm.secondaryCtaLabel = 'Recent Matches';
            newSlideForm.secondaryCtaUrl = '#upcoming-events';
        },
        onError: () => showToast('Could not add slide. Check form inputs.', 'error'),
    });
};

const toggleEditSlide = (slideId) => {
    editingSlideId.value = editingSlideId.value === slideId ? null : slideId;
};

const onEditSlideImage = (slideId, event) => {
    editingForms.value[slideId].image = event.target.files?.[0] || null;
};

const updateSlide = (slideId) => {
    const form = editingForms.value[slideId];

    form.post(route('settings.homepage.slides.update', slideId), {
        forceFormData: true,
        onSuccess: () => {
            showToast('Slide updated.', 'success');
            editingSlideId.value = null;
        },
        onError: () => showToast('Could not update slide.', 'error'),
    });
};

const deleteSlide = (slideId) => {
    if (!confirm('Delete this slide?')) {
        return;
    }

    const form = useForm({});
    form.delete(route('settings.homepage.slides.destroy', slideId), {
        onSuccess: () => showToast('Slide deleted.', 'success'),
        onError: () => showToast('Could not delete slide.', 'error'),
    });
};

const onSlideDragStart = (slideId) => {
    draggingSlideId.value = slideId;
};

const onSlideDrop = (targetSlideId) => {
    const fromId = draggingSlideId.value;
    if (!fromId || fromId === targetSlideId) {
        draggingSlideId.value = null;
        return;
    }

    const order = [...slideOrder.value];
    const fromIndex = order.indexOf(fromId);
    const targetIndex = order.indexOf(targetSlideId);

    if (fromIndex === -1 || targetIndex === -1) {
        draggingSlideId.value = null;
        return;
    }

    order.splice(fromIndex, 1);
    order.splice(targetIndex, 0, fromId);
    slideOrder.value = order;
    draggingSlideId.value = null;
};

const moveSlide = (slideId, direction) => {
    const order = [...slideOrder.value];
    const index = order.indexOf(slideId);
    if (index === -1) {
        return;
    }

    const targetIndex = direction === 'up' ? index - 1 : index + 1;
    if (targetIndex < 0 || targetIndex >= order.length) {
        return;
    }

    order.splice(index, 1);
    order.splice(targetIndex, 0, slideId);
    slideOrder.value = order;
};

const saveSlideOrder = () => {
    reorderForm.order = [...slideOrder.value];
    reorderForm.put(route('settings.homepage.slides.reorder'), {
        onSuccess: () => showToast('Slide order saved.', 'success'),
        onError: () => showToast('Could not save slide order.', 'error'),
    });
};

const setJoinRequestStatus = (requestId, status) => {
    const form = useForm({ status });

    form.put(route('settings.join-requests.update', requestId), {
        onSuccess: () => showToast('Join request updated.', 'success'),
        onError: () => showToast('Could not update request.', 'error'),
    });
};

const deleteJoinRequest = (requestId) => {
    if (!confirm('Delete this join request?')) {
        return;
    }

    const form = useForm({});
    form.delete(route('settings.join-requests.destroy', requestId), {
        onSuccess: () => showToast('Join request deleted.', 'success'),
        onError: () => showToast('Could not delete request.', 'error'),
    });
};
</script>

<template>
    <Head title="Settings" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <InlineToast :visible="savedToastVisible" :type="savedToastType" :message="savedToastMessage" @close="hideToast" />

                <section class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="mb-6 text-2xl font-bold text-emerald-900">Team Settings</h2>

                    <div class="max-w-2xl space-y-6">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-emerald-700">Team Jersey Color</label>
                            <div class="flex items-center gap-4">
                                <input v-model="settingsForm.jerseyColor" type="color" class="h-12 w-24 cursor-pointer rounded-md border-2 border-emerald-300">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-12 rounded-lg border border-emerald-200 shadow-sm" :style="{ backgroundColor: settingsForm.jerseyColor }" />
                                    <span class="font-mono text-sm text-emerald-700">{{ settingsForm.jerseyColor }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-emerald-700">Goalkeeper Jersey Color</label>
                            <div class="flex items-center gap-4">
                                <input v-model="settingsForm.goalkeeperJerseyColor" type="color" class="h-12 w-24 cursor-pointer rounded-md border-2 border-emerald-300">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-12 rounded-lg border border-emerald-200 shadow-sm" :style="{ backgroundColor: settingsForm.goalkeeperJerseyColor }" />
                                    <span class="font-mono text-sm text-emerald-700">{{ settingsForm.goalkeeperJerseyColor }}</span>
                                </div>
                            </div>
                        </div>

                        <InputError class="mt-3" :message="settingsForm.errors.jerseyColor || settingsForm.errors.goalkeeperJerseyColor" />

                        <div class="flex justify-end gap-2 pt-4">
                            <SecondaryButton @click="settingsForm.reset()">Reset</SecondaryButton>
                            <PrimaryButton :disabled="settingsForm.processing" @click="saveSettings">
                                {{ settingsForm.processing ? 'Saving...' : 'Save Settings' }}
                            </PrimaryButton>
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="mb-4 text-2xl font-bold text-emerald-900">Homepage Slider</h2>
                    <p class="mb-6 text-sm text-emerald-700">Manage landing carousel slides from here. Images are uploaded to <strong>public/img/slider</strong>.</p>

                    <div v-if="homepageSlides.length > 1" class="mb-4 flex items-center justify-between rounded-xl border border-emerald-100 bg-emerald-50 p-3">
                        <p class="text-xs font-semibold text-emerald-700">Drag slides to reorder, then save.</p>
                        <PrimaryButton :disabled="reorderForm.processing" @click="saveSlideOrder">
                            {{ reorderForm.processing ? 'Saving order...' : 'Save Order' }}
                        </PrimaryButton>
                    </div>

                    <div class="grid gap-4 rounded-xl border border-emerald-100 bg-emerald-50 p-4 lg:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Title</label>
                            <input v-model="newSlideForm.title" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                            <InputError class="mt-1" :message="newSlideForm.errors.title" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Subtitle</label>
                            <input v-model="newSlideForm.subtitle" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Primary CTA Label</label>
                            <input v-model="newSlideForm.primaryCtaLabel" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Primary CTA URL</label>
                            <input v-model="newSlideForm.primaryCtaUrl" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Secondary CTA Label</label>
                            <input v-model="newSlideForm.secondaryCtaLabel" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Secondary CTA URL</label>
                            <input v-model="newSlideForm.secondaryCtaUrl" type="text" class="w-full rounded-md border-emerald-200 text-sm">
                        </div>
                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-emerald-700">Slide image</label>
                            <input type="file" accept="image/*" class="block w-full text-sm" @change="onNewSlideImage">
                            <InputError class="mt-1" :message="newSlideForm.errors.image" />
                        </div>
                        <div class="lg:col-span-2 flex justify-end">
                            <PrimaryButton :disabled="newSlideForm.processing" @click="createSlide">{{ newSlideForm.processing ? 'Uploading...' : 'Add Slide' }}</PrimaryButton>
                        </div>
                    </div>

                    <div class="mt-6 space-y-4">
                        <article
                            v-for="slide in orderedSlides"
                            :key="slide.id"
                            class="rounded-xl border border-emerald-100 p-4"
                            :class="draggingSlideId === slide.id ? 'opacity-60' : ''"
                            draggable="true"
                            @dragstart="onSlideDragStart(slide.id)"
                            @dragover.prevent
                            @drop.prevent="onSlideDrop(slide.id)"
                            @dragend="draggingSlideId = null"
                        >
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start">
                                <img :src="slide.src" :alt="slide.title" class="h-28 w-full rounded-lg object-cover lg:w-56">
                                <div class="flex-1">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-500">Drag Handle • Slide {{ slideOrder.indexOf(slide.id) + 1 }}</p>
                                    <p class="text-lg font-bold text-emerald-900">{{ slide.title }}</p>
                                    <p class="text-sm text-emerald-700">{{ slide.subtitle }}</p>
                                    <p class="mt-2 text-xs font-semibold text-emerald-600">{{ slide.primaryCtaLabel }} → {{ slide.primaryCtaUrl }}</p>
                                    <p class="text-xs font-semibold text-emerald-600">{{ slide.secondaryCtaLabel }} → {{ slide.secondaryCtaUrl }}</p>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-2 text-xs font-bold text-emerald-700" title="Move up" @click="moveSlide(slide.id, 'up')">↑</button>
                                    <button type="button" class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-2 text-xs font-bold text-emerald-700" title="Move down" @click="moveSlide(slide.id, 'down')">↓</button>
                                    <SecondaryButton @click="toggleEditSlide(slide.id)">{{ editingSlideId === slide.id ? 'Close' : 'Edit' }}</SecondaryButton>
                                    <button type="button" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700" @click="deleteSlide(slide.id)">Delete</button>
                                </div>
                            </div>

                            <div v-if="editingSlideId === slide.id" class="mt-4 grid gap-3 border-t border-emerald-100 pt-4 lg:grid-cols-2">
                                <input v-model="editingForms[slide.id].title" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Title">
                                <input v-model="editingForms[slide.id].subtitle" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Subtitle">
                                <input v-model="editingForms[slide.id].primaryCtaLabel" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Primary CTA Label">
                                <input v-model="editingForms[slide.id].primaryCtaUrl" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Primary CTA URL">
                                <input v-model="editingForms[slide.id].secondaryCtaLabel" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Secondary CTA Label">
                                <input v-model="editingForms[slide.id].secondaryCtaUrl" type="text" class="rounded-md border-emerald-200 text-sm" placeholder="Secondary CTA URL">
                                <div class="lg:col-span-2">
                                    <input type="file" accept="image/*" class="block w-full text-sm" @change="onEditSlideImage(slide.id, $event)">
                                </div>
                                <div class="lg:col-span-2 flex justify-end">
                                    <PrimaryButton :disabled="editingForms[slide.id].processing" @click="updateSlide(slide.id)">
                                        {{ editingForms[slide.id].processing ? 'Saving...' : 'Save Slide' }}
                                    </PrimaryButton>
                                </div>
                            </div>
                        </article>

                        <p v-if="homepageSlides.length === 0" class="rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">No homepage slides yet.</p>
                    </div>
                </section>

                <section class="rounded-xl border border-emerald-200 bg-white p-6 shadow-sm sm:p-8">
                    <h2 class="mb-4 text-2xl font-bold text-emerald-900">Join Team Requests</h2>
                    <p class="mb-6 text-sm text-emerald-700">Requests submitted from the public landing page are listed here for coach/admin review.</p>

                    <div class="space-y-3">
                        <article v-for="request in teamJoinRequests" :key="request.id" class="rounded-xl border border-emerald-100 p-4">
                            <div class="flex flex-col gap-2 lg:flex-row lg:items-start lg:justify-between">
                                <div>
                                    <p class="text-base font-bold text-emerald-900">{{ request.name }} <span class="text-xs font-semibold text-emerald-600">({{ request.email }})</span></p>
                                    <p class="text-sm text-emerald-700">Phone: {{ request.phone || 'N/A' }} · Age: {{ request.age || 'N/A' }} · Position: {{ request.preferred_position || 'N/A' }}</p>
                                    <p class="text-sm text-emerald-700">Experience: {{ request.experience || 'N/A' }}</p>
                                    <p class="mt-2 text-sm text-emerald-800">{{ request.message || 'No message added.' }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-bold" :class="request.status === 'approved' ? 'bg-emerald-100 text-emerald-700' : request.status === 'rejected' ? 'bg-red-100 text-red-700' : request.status === 'contacted' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-700'">
                                    {{ request.status }}
                                </span>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" class="rounded-md border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700" @click="setJoinRequestStatus(request.id, 'contacted')">Mark Contacted</button>
                                <button type="button" class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700" @click="setJoinRequestStatus(request.id, 'approved')">Approve</button>
                                <button type="button" class="rounded-md border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700" @click="setJoinRequestStatus(request.id, 'rejected')">Reject</button>
                                <button type="button" class="rounded-md border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700" @click="setJoinRequestStatus(request.id, 'pending')">Back to Pending</button>
                                <button type="button" class="rounded-md border border-red-300 bg-white px-3 py-1 text-xs font-semibold text-red-700" @click="deleteJoinRequest(request.id)">Delete</button>
                            </div>
                        </article>

                        <p v-if="teamJoinRequests.length === 0" class="rounded-md bg-emerald-50 p-4 text-sm text-emerald-700">No join requests yet.</p>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
