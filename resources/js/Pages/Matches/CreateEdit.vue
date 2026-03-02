<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    match: {
        type: Object,
        default: null,
    },
    availableCategories: {
        type: Array,
        default: () => [],
    },
    availableFormations: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    opponent: props.match?.opponent ?? '',
    match_date: props.match?.match_date ? new Date(props.match.match_date).toISOString().slice(0, 16) : '',
    location: props.match?.location ?? '',
    category: props.match?.category ?? 'friendly',
    formation: props.match?.formation ?? '',
    notes: props.match?.notes ?? '',
});

const submit = () => {
    if (props.match) {
        form.put(route('matches.update', props.match.id));
        return;
    }

    form.post(route('matches.store'));
};
</script>

<template>
    <Head :title="match ? 'Edit Match' : 'Create Match'" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ match ? 'Edit Match' : 'Create Match' }}</h2>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                    <div>
                        <InputLabel for="opponent" value="Opponent" />
                        <TextInput id="opponent" v-model="form.opponent" type="text" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="form.errors.opponent" />
                    </div>

                    <div>
                        <InputLabel for="match_date" value="Match Date" />
                        <TextInput id="match_date" v-model="form.match_date" type="datetime-local" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="form.errors.match_date" />
                    </div>

                    <div>
                        <InputLabel for="location" value="Location" />
                        <TextInput id="location" v-model="form.location" type="text" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="form.errors.location" />
                    </div>

                    <div>
                        <InputLabel for="category" value="Category" />
                        <select id="category" v-model="form.category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option v-for="category in availableCategories" :key="category" :value="category">
                                {{ category === 'league' ? 'League' : 'Friendly' }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.category" />
                    </div>

                    <div>
                        <InputLabel for="formation" value="Formation Used" />
                        <select id="formation" v-model="form.formation" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select formation</option>
                            <option v-for="formation in availableFormations" :key="formation.id" :value="formation.id">
                                {{ formation.label }}
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.formation" />
                    </div>

                    <div>
                        <InputLabel for="notes" value="Notes" />
                        <textarea id="notes" v-model="form.notes" rows="4" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                        <InputError class="mt-1" :message="form.errors.notes" />
                    </div>

                    <div class="flex justify-end">
                        <PrimaryButton :disabled="form.processing" :class="{ 'opacity-25': form.processing }">
                            {{ match ? 'Update Match' : 'Create Match' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
